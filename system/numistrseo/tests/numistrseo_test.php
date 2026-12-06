<?php
/**
 * plg_system_numistrseo — saf yardımcıların testi (Joomla'sız): php plugins/system/numistrseo/tests/numistrseo_test.php
 */
define('_JEXEC', 1);
require __DIR__ . '/../helper.php';

$ok = 0; $fail = 0;
function check($ad, $kosul) { global $ok, $fail; if ($kosul) { $ok++; echo "  ok   $ad\n"; } else { $fail++; echo "  FAIL $ad\n"; } }
$H = 'PlgNumistrSeoHelper';

// ------------------------------------------------------------------- eş seçimi ---
check('aday yok → null', $H::esSec(array(), 'Price 2528') === null);
check('tek aday → o', $H::esSec(array(array('id' => 27212, 'title' => 'Price 2410')), 'Price 2528')['id'] === 27212);
$c = array(array('id' => 17262, 'title' => 'Wakhssepddimi Tlos Konuk 2016 Figs. 8-10'), array('id' => 16599, 'title' => 'Wakhssepddimi Tlos Konuk 2016 Figs. 8-10'));
check('mükerrer EN kopyalar → en küçük kimlik (kararlı)', $H::esSec($c, 'Wakhssepddimi Tlos Konuk 2016 Figs. 8-10')['id'] === 16599);
$c2 = array(array('id' => 100, 'title' => 'Price 2528 (2)'), array('id' => 200, 'title' => 'Price 2528'));
check('başlığı birebir aynı olan önce (kimlik büyük olsa da)', $H::esSec($c2, 'Price 2528')['id'] === 200);
check('başlık boşluk farkı yok sayılır', $H::esSec($c2, ' Price 2528 ')['id'] === 200);

// ------------------------------------------------------- dil değiştirici ---
$tr = '<div class="uk-panel mod-languages">  <ul class="uk-subnav">  <li class="uk-active"> <a style="display: flex !important;" href="https://www.numistr.org/tr/anatolian-coins/aeolis-coins/3843-price-2528"> TR </a> </li>'
    . '  <li > <a style="display: flex !important;" href="/en/"> EN </a> </li>  </ul> </div>';
$sayfa = '<a href="/en/">EN anasayfa</a>' . $tr . $tr . '<ul><li><a href="/en/"> EN </a></li></ul>';
$out = $H::dilDegistirici($sayfa, array('EN' => 'https://www.numistr.org/en/anatolian-coins/aeolis-coins/27212-price-2410'));
check('her iki mod-languages bloğunda EN bağlantısı eşe gider', substr_count($out, 'href="https://www.numistr.org/en/anatolian-coins/aeolis-coins/27212-price-2410"') === 2);
check('etkin dil (TR) bağlantısı aynen', substr_count($out, 'href="https://www.numistr.org/tr/anatolian-coins/aeolis-coins/3843-price-2528"') === 2);
check('blok dışındaki /en/ bağlantıları dokunulmaz', substr_count($out, '<a href="/en/">EN anasayfa</a>') === 1 && substr_count($out, '<ul><li><a href="/en/"> EN </a></li></ul>') === 1);
check('başka bir şey değişmez (yalnız iki href)', strlen($out) - strlen($sayfa) === 2 * (strlen('https://www.numistr.org/en/anatolian-coins/aeolis-coins/27212-price-2410') - strlen('/en/')));
check('eşleme boşsa sayfa aynen', $H::dilDegistirici($sayfa, array()) === $sayfa);
check('mod-languages yoksa sayfa aynen', $H::dilDegistirici('<p>x</p>', array('EN' => 'y')) === '<p>x</p>');
$en = str_replace(array('<li class="uk-active">', '<li >'), array('<li class="tmp">', '<li class="uk-active">'), $tr);
$en = str_replace('<li class="tmp">', '<li >', $en);
$out2 = $H::dilDegistirici($en, array('TR' => 'https://www.numistr.org/tr/x/3843-price-2528'));
check('EN sayfada TR bağlantısı eşe gider, EN (etkin) aynen', strpos($out2, 'href="https://www.numistr.org/tr/x/3843-price-2528"> TR') !== false && strpos($out2, 'href="/en/"> EN') !== false);
$q = $H::dilDegistirici($tr, array('EN' => 'https://e.org/a?x=1&y=2'));
check('adres HTML için kaçışlı (&amp;)', strpos($q, 'href="https://e.org/a?x=1&amp;y=2"') !== false);

// ------------------------------------------------------- karşılıklılık (1.0.2) ---
$grup = array(array('id' => 6088, 'title' => 'Price 2056', 'language' => '*'),
              array('id' => 26268, 'title' => 'Price 2056', 'language' => 'en-GB'),
              array('id' => 26768, 'title' => 'Price 2056 (2)', 'language' => 'en-GB'));
$tr = $grup[0];
check('seçilen EN kopya (26268) karşılıklı', $H::karsilikliMi($grup, $tr, 26268) === true);
check('mükerrer EN kopya (26768) karşılıksız → hreflang yok', $H::karsilikliMi($grup, $tr, 26768) === false);
check('TR sayfasından: seçilen EN eşi TR\'yi geri gösterir', $H::karsilikliMi($grup, $grup[1], 6088) === true);
$iki = array(array('id' => 5000, 'title' => 'X', 'language' => '*'), array('id' => 5001, 'title' => 'X', 'language' => '*'),
             array('id' => 20000, 'title' => 'X', 'language' => 'en-GB'));
check('iki TR kopya: EN eşi en küçük TR\'yi seçer → 5001 karşılıksız', $H::karsilikliMi($iki, $iki[2], 5001) === false && $H::karsilikliMi($iki, $iki[2], 5000) === true);

// ------------------------------------------------------- 1.1.0: kök adres, tarayıcı dili ---
check('Türkçe tarayıcı (tr-TR,tr;q=0.9,en;q=0.8) → Türkçe', $H::tarayiciTurkce('tr-TR,tr;q=0.9,en-US;q=0.8,en;q=0.7') === true);
check('yalın "tr" → Türkçe', $H::tarayiciTurkce('tr') === true);
check('İngilizce, Almanca, Fransızca tarayıcı → Türkçe değil',
    $H::tarayiciTurkce('en-GB,en;q=0.9') === false && $H::tarayiciTurkce('de-DE,de;q=0.9,en;q=0.8') === false && $H::tarayiciTurkce('fr') === false);
check('ilk tercih İngilizce, Türkçe ikinci → Türkçe değil', $H::tarayiciTurkce('en-US,en;q=0.9,tr;q=0.8') === false);
check('q değerine göre en yüksek tercih: Türkçe 1.0, İngilizce 0.5 (sıra ters yazılmış) → Türkçe', $H::tarayiciTurkce('en;q=0.5, tr-TR;q=1.0') === true);
check('başlık yok / boş / yalnız * (arama motoru) → Türkçe değil',
    $H::tarayiciTurkce(null) === false && $H::tarayiciTurkce('') === false && $H::tarayiciTurkce('*') === false && $H::tarayiciTurkce(array('tr')) === false);
check('"tr" ile başlayan başka dil kodu (trv) Türkçe sayılmaz', $H::tarayiciTurkce('trv') === false);

// ------------------------------------------------------- 1.1.0: kendi dil hreflang satırı ---
$EN = 'https://www.numistr.org/en/ionia-settlements/32911-ephesus-arsinoe-ia';
$TR = 'https://www.numistr.org/tr/ionya-yerlesimleri/31302-ephesus-arsinoe-ia';
// canlıdaki durum: Joomla'nın kendi dil satırı canonical ile aynı adreste olduğu için ezilmiş
$links = array($TR => array('relation' => 'alternate', 'relType' => 'rel', 'attribs' => array('hreflang' => 'tr-TR')),
               $EN => array('relation' => 'canonical', 'relType' => 'rel', 'attribs' => array()));
check('EN sayfada kendi dil satırı eksik → canonical adresiyle en-GB etiketi',
    $H::kendiDilEtiketi($links, 'en-GB', 'https://baska.example/') === '<link href="' . $EN . '" rel="alternate" hreflang="en-GB">');
$tam = $links + array('https://x/en' => array('relation' => 'alternate', 'attribs' => array('hreflang' => 'en-GB')));
check('kendi dil satırı zaten varsa null', $H::kendiDilEtiketi($tam, 'en-GB', $EN) === null);
check('çevirisi olmayan sayfa (başka dilde hreflang yok) → null',
    $H::kendiDilEtiketi(array($EN => array('relation' => 'canonical', 'attribs' => array())), 'en-GB', $EN) === null && $H::kendiDilEtiketi(array(), 'en-GB', $EN) === null);
$canonicalsiz = array($TR => array('relation' => 'alternate', 'attribs' => array('hreflang' => 'tr-TR')));
check('canonical yoksa verilen adres kullanılır', $H::kendiDilEtiketi($canonicalsiz, 'en-GB', $EN) === '<link href="' . $EN . '" rel="alternate" hreflang="en-GB">');
$kacisli = array($TR => array('relation' => 'alternate', 'attribs' => array('hreflang' => 'tr-TR')),
                 'https://www.numistr.org/en/x?a=1&amp;b=2' => array('relation' => 'canonical', 'attribs' => array()));
check('kaçışlı canonical iki kez kaçırılmaz', $H::kendiDilEtiketi($kacisli, 'en-GB', '') === '<link href="https://www.numistr.org/en/x?a=1&amp;b=2" rel="alternate" hreflang="en-GB">');
check('bozuk dil etiketi → null (etikete ham metin girmez)', $H::kendiDilEtiketi($canonicalsiz, 'en-GB"><script>', $EN) === null);
check('TR sayfada kendi dil satırı tr-TR olur',
    $H::kendiDilEtiketi(array($EN => array('relation' => 'alternate', 'attribs' => array('hreflang' => 'en-GB')), $TR => array('relation' => 'canonical', 'attribs' => array())), 'tr-TR', '')
    === '<link href="' . $TR . '" rel="alternate" hreflang="tr-TR">');

// ------------------------------------------------- 1.2.0: bağlantı önizlemesi ---
$K = 'https://www.numistr.org';
check('sikke görseli adresi: küçük, filigransız', $H::sikkeGorselAdresi($K . '/', 118065) === $K . '/index.php?option=com_numistr&view=gorsel&format=raw&id=118065&wm=0');
$gj = function ($v) { return json_encode(array('image_intro' => $v, 'image_fulltext' => '')); };
check('giriş görseli: sitenin sikke görseli (tam adres)', $H::girisGorseli($gj($K . '/index.php?option=com_numistr&view=gorsel&format=raw&id=25334&wm=0')) === array('tur' => 'sikke', 'id' => 25334));
check('giriş görseli: sikke görseli (göreli, &amp;)', $H::girisGorseli($gj('index.php?option=com_numistr&amp;view=gorsel&amp;format=raw&amp;id=7&amp;wm=1')) === array('tur' => 'sikke', 'id' => 7));
check('giriş görseli: başka bileşen adresi → yok', $H::girisGorseli($gj($K . '/index.php?option=com_content&view=article&id=5')) === null);
check('giriş görseli: kimliksiz sikke adresi → yok', $H::girisGorseli($gj($K . '/index.php?option=com_numistr&view=gorsel&id=abc')) === null);
$d = $H::girisGorseli($gj('images/banners/troas_truva.jpg#joomlaImage://local-images/banners/troas_truva.jpg?width=1300&height=366'));
check('giriş görseli: dosya + ölçü', $d === array('tur' => 'dosya', 'yol' => 'images/banners/troas_truva.jpg', 'dosya' => 'images/banners/troas_truva.jpg', 'w' => 1300, 'h' => 366, 'mime' => 'image/jpeg'));
$d = $H::girisGorseli($gj('images/banners/Klikya_Seleukeia%20ad%20Kalykadnos(Silifke)_Kalykadnos(Göksü_Nehri).jpg#joomlaImage://local-images/x.jpg?width=1300&height=366'));
check('giriş görseli: kısmen kodlanmış + Türkçe harf → bir kez kodlanır',
    $d['yol'] === 'images/banners/Klikya_Seleukeia%20ad%20Kalykadnos%28Silifke%29_Kalykadnos%28G%C3%B6ks%C3%BC_Nehri%29.jpg'
    && $d['dosya'] === 'images/banners/Klikya_Seleukeia ad Kalykadnos(Silifke)_Kalykadnos(Göksü_Nehri).jpg');
$d = $H::girisGorseli($gj('/images/blog/kapak.PNG'));
check('giriş görseli: ölçüsüz dosya, büyük harf uzantı', $d['w'] === null && $d['h'] === null && $d['mime'] === 'image/png' && $d['yol'] === 'images/blog/kapak.PNG');
check('giriş görseli: sitenin tam adresli dosyası', $H::girisGorseli($gj('https://numistr.org/images/a.webp'))['yol'] === 'images/a.webp');
check('giriş görseli: dış adres → yok', $H::girisGorseli($gj('https://upload.wikimedia.org/x/y.jpg')) === null);
check('giriş görseli: images/ dışı → yok', $H::girisGorseli($gj('media/x.jpg')) === null && $H::girisGorseli($gj('images/../configuration.php.jpg')) === null);
check('giriş görseli: bilinmeyen uzantı → yok', $H::girisGorseli($gj('images/x.svg')) === null && $H::girisGorseli($gj('images/x.php')) === null);
check('giriş görseli: boş / bozuk → yok', $H::girisGorseli($gj('')) === null && $H::girisGorseli('') === null && $H::girisGorseli('{bozuk') === null && $H::girisGorseli('[]') === null);

$v = $H::onizlemeVerisi($K . '/images/a.jpg', ' Başlık ', 1300, 366, 'image/jpeg');
check('önizleme verisi: geniş görsel büyük kart', $v['card'] === 'summary_large_image' && $v['alt'] === 'Başlık' && $v['width'] === 1300 && $v['type'] === 'image/jpeg');
check('önizleme verisi: ölçüsüz (kare sikke) küçük kart', $H::onizlemeVerisi('x', 'y')['card'] === 'summary' && $H::onizlemeVerisi('x', 'y')['width'] === null);
check('önizleme verisi: küçük ya da kareye yakın görsel küçük kart', $H::onizlemeVerisi('x', 'y', 500, 250)['card'] === 'summary' && $H::onizlemeVerisi('x', 'y', 1200, 1000)['card'] === 'summary');

$kafa = "<html><head>\n        <meta property=\"og:type\" content=\"website\">\n        <meta property=\"og:image\" content=\"$K/images/og-image.png\">\n"
    . "        <meta property=\"og:image:type\" content=\"image/png\">\n        <meta property=\"og:image:width\" content=\"1200\">\n"
    . "        <meta property=\"og:image:height\" content=\"630\">\n        <meta property=\"og:image:alt\" content=\"NumisTR\">\n"
    . "        <meta name=\"twitter:card\" content=\"summary_large_image\">\n        <meta name=\"twitter:image\" content=\"$K/images/og-image.png\">\n</head>";
$govde = "<body><p>&lt;meta property=\"og:image\" content=\"x\"&gt;</p><meta property=\"og:image\" content=\"govdedeki\"></body></html>";
$sikke = $H::onizlemeVerisi($H::sikkeGorselAdresi($K, 118065), 'Price 2469');
$o = $H::onizleme($kafa . $govde, $sikke);
$adres = $K . '/index.php?option=com_numistr&amp;view=gorsel&amp;format=raw&amp;id=118065&amp;wm=0';
check('önizleme: og:image ve twitter:image sikkenin görseli (kaçışlı)', substr_count($o, 'property="og:image" content="' . $adres . '"') === 1 && substr_count($o, 'name="twitter:image" content="' . $adres . '"') === 1);
check('önizleme: bilinmeyen ölçü ve tür etiketleri kalkar', strpos($o, 'og:image:width') === false && strpos($o, 'og:image:height') === false && strpos($o, 'og:image:type') === false);
check('önizleme: alt metin sayfanın başlığı', strpos($o, 'property="og:image:alt" content="Price 2469"') !== false);
check('önizleme: kare görsel küçük kart', strpos($o, 'name="twitter:card" content="summary"') !== false);
check('önizleme: öteki etiketler ve gövde aynen', strpos($o, '<meta property="og:type" content="website">') !== false && substr($o, -strlen($govde)) === $govde);
check('önizleme: kalkan satırlar boş satır bırakmaz', strpos($o, "\n\n") === false && strpos($o, "\n        \n") === false);
$o2 = $H::onizleme($kafa . $govde, $H::onizlemeVerisi($K . '/images/banners/troas_truva.jpg', 'TROAS "Truva" & Ötesi', 1300, 366, 'image/jpeg'));
check('önizleme: dosya görseli ölçü ve türüyle', strpos($o2, 'property="og:image" content="' . $K . '/images/banners/troas_truva.jpg"') !== false
    && strpos($o2, 'og:image:type" content="image/jpeg"') !== false && strpos($o2, 'og:image:width" content="1300"') !== false && strpos($o2, 'og:image:height" content="366"') !== false);
check('önizleme: geniş görsel büyük kart, alt metin kaçışlı', strpos($o2, 'twitter:card" content="summary_large_image"') !== false
    && strpos($o2, 'og:image:alt" content="TROAS &quot;Truva&quot; &amp; Ötesi"') !== false);
check('önizleme: adresteki $ ve \\ bozulmaz', strpos($H::onizleme($kafa . $govde, $H::onizlemeVerisi($K . '/images/a$1\\2.jpg', 'x')), 'content="' . $K . '/images/a$1\\2.jpg"') !== false);
check('önizleme: görsel boşsa sayfa aynen', $H::onizleme($kafa . $govde, array('image' => '')) === $kafa . $govde);
$temasiz = "<html><head><title>x</title></head>" . $govde;
check('önizleme: tema bloğu yoksa sayfa aynen (gövdedeki etikete dokunulmaz)', $H::onizleme($temasiz, $sikke) === $temasiz);
check('önizleme: </head> yoksa sayfa aynen', $H::onizleme('<p>parça</p>', $sikke) === '<p>parça</p>');

echo "\n$ok passed, $fail failed\n";
exit($fail ? 1 : 0);
