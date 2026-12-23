<?php
/**
 * plg_system_numistrapp 1.4.0 — UTM'li açılış sayacı, Joomla'sız sınama:
 *   php plugins/system/numistrapp/tests/numistrapp_acilis_test.php
 */
namespace Joomla\CMS\Plugin {
    class CMSPlugin
    {
        public $params;
        protected $app;
    }

    class PluginHelper
    {
    }
}

namespace Joomla\CMS\Uri {
    class Uri
    {
    }
}

namespace {
    define('_JEXEC', 1);
    require __DIR__ . '/../numistrapp.php';

    $gecti = 0;
    $kaldi = 0;

    function check($ad, $kosul)
    {
        global $gecti, $kaldi;
        if ($kosul) {
            $gecti++;
            echo "  ok   $ad\n";
        } else {
            $kaldi++;
            echo "  FAIL $ad\n";
        }
    }

    $P = 'PlgSystemNumistrapp';

    // ---- uç eşleşmesi ----
    check('/tr/app/acilis → tr', $P::acilisEslesme('/tr/app/acilis') === 'tr');
    check('/en/app/acilis/ → en', $P::acilisEslesme('/en/app/acilis/') === 'en');
    check('/tr/app/say açılış ucu değil', $P::acilisEslesme('/tr/app/say') === null);
    check('/tr/acilis eşleşmez', $P::acilisEslesme('/tr/acilis') === null);
    check('/de/app/acilis eşleşmez', $P::acilisEslesme('/de/app/acilis') === null);
    check('/tr/app/acilis/x eşleşmez', $P::acilisEslesme('/tr/app/acilis/x') === null);
    check('mağaza sayacı ucu yerinde', $P::sayEslesme('/tr/app/say') === 'tr' && $P::sayEslesme('/tr/app/acilis') === null);
    check('uygulama sayfası eşleşmesi değişmedi', $P::eslesme('/tr/app') === 'tr' && $P::eslesme('/tr/app/acilis') === null);

    // ---- UTM değeri temizliği ----
    check('alt çizgi korunur: Paid_Social → paid_social', $P::utmParca('Paid_Social', 30) === 'paid_social');
    check('boşluklar kırpılır, küçük harf', $P::utmParca('  Instagram ', 30) === 'instagram');
    check('Türkçe harf ve boşluk', $P::utmParca('kış kampanyası 2026', 40) === 'kis-kampanyasi-2026');
    check('büyük Türkçe harfler', $P::utmParca('ÜNLÜ+ŞEHİR', 30) === 'unlu-sehir');
    check('etiket ve tırnak atılır', $P::utmParca('<script>alert("x")</script>', 40) === 'scriptalertx-script');
    check('nokta ve bölü tireye, yinelenen tire tek', $P::utmParca('a..b//c', 30) === 'a-b-c');
    check('baştaki ve sondaki tire / alt çizgi atılır', $P::utmParca('__-x_y-__', 30) === 'x_y');
    check('uzunluk sınırı', $P::utmParca(str_repeat('a', 100), 30) === str_repeat('a', 30));
    check('kırpma sonda tire bırakmaz', $P::utmParca('abcd-efgh', 5) === 'abcd');
    check('yalnız geçersiz karakter → boş', $P::utmParca('😀 !!! ', 30) === '');
    check('dizi ya da null → boş', $P::utmParca(['x'], 30) === '' && $P::utmParca(null, 30) === '');
    check('SQL parçası zararsızlaşır', $P::utmParca("x' OR 1=1 --", 30) === 'x-or-11');

    // ---- bildirim doğrulaması ----
    $ua  = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
    $srv = ['REQUEST_METHOD' => 'POST', 'HTTP_SEC_FETCH_SITE' => 'same-origin', 'HTTP_USER_AGENT' => $ua];
    $g   = $P::acilisIstek($srv, ['s' => 'Deneme', 'm' => 'paid_social', 'c' => 'Sayac-Test', 'p' => '/en/'], 'www.numistr.org');
    check('geçerli bildirim', $g === ['s' => 'deneme', 'm' => 'paid_social', 'c' => 'sayac-test', 'n' => '', 'p' => '/en/']);
    check('yalnız kampanya da sayılır', $P::acilisIstek($srv, ['c' => 'kis'], 'www.numistr.org') === ['s' => '', 'm' => '', 'c' => 'kis', 'n' => '', 'p' => '']);
    check('UTM yoksa sayılmaz', $P::acilisIstek($srv, ['p' => '/en/'], 'www.numistr.org') === null);
    check('temizlenince boş kalan UTM sayılmaz', $P::acilisIstek($srv, ['s' => '!!!', 'm' => ' '], 'www.numistr.org') === null);
    check('GET sayılmaz', $P::acilisIstek(['REQUEST_METHOD' => 'GET'] + $srv, ['s' => 'x'], 'www.numistr.org') === null);
    check('başka site sayılmaz', $P::acilisIstek(['HTTP_SEC_FETCH_SITE' => 'cross-site'] + $srv, ['s' => 'x'], 'www.numistr.org') === null);
    check('kaynak başlığı yoksa sayılmaz', $P::acilisIstek(['REQUEST_METHOD' => 'POST', 'HTTP_USER_AGENT' => $ua], ['s' => 'x'], 'www.numistr.org') === null);
    check('Origin aynı siteyse sayılır', $P::acilisIstek(['REQUEST_METHOD' => 'POST', 'HTTP_USER_AGENT' => $ua, 'HTTP_ORIGIN' => 'https://www.numistr.org'], ['s' => 'x'], 'www.numistr.org') !== null);
    check('tarayıcı adı yoksa sayılmaz', $P::acilisIstek(['REQUEST_METHOD' => 'POST', 'HTTP_SEC_FETCH_SITE' => 'same-origin'], ['s' => 'x'], 'www.numistr.org') === null);
    check('alanlar kırpılır', strlen($P::acilisIstek($srv, ['s' => str_repeat('s', 99), 'm' => str_repeat('m', 99), 'c' => str_repeat('c', 99)], 'www.numistr.org')['s']) === 30
        && strlen($P::acilisIstek($srv, ['s' => 'x', 'c' => str_repeat('c', 99)], 'www.numistr.org')['c']) === 40);
    check('yol 300 karakterde kırpılır; dizi yol boş', strlen($P::acilisIstek($srv, ['s' => 'x', 'p' => '/' . str_repeat('a', 900)], 'www.numistr.org')['p']) === 300
        && $P::acilisIstek($srv, ['s' => 'x', 'p' => ['a']], 'www.numistr.org')['p'] === '');
    check('yanıtta tarayıcı adı ya da adres yok', array_keys($g) === ['s', 'm', 'c', 'n', 'p']);

    // ---- utm_content (1.5.0) ----
    check('içerik: geçerli video kimliği olduğu gibi', $P::utmIcerik('klip-il-aristoteles-assos-tr') === 'klip-il-aristoteles-assos-tr');
    check('içerik: yoksa boş', $P::utmIcerik(null) === '' && $P::utmIcerik('') === '');
    foreach (['Klip-Deneme', '<b>', 'klip_deneme', 'klip deneme', 'çınar', "klip\n", str_repeat('a', 65)] as $kotu) {
        check('içerik: uymayan değer diger: ' . substr(json_encode($kotu), 0, 24), $P::utmIcerik($kotu) === 'diger');
    }
    check('içerik: dizi diger; 64 karakter kabul', $P::utmIcerik(['x']) === 'diger' && $P::utmIcerik(str_repeat('a', 64)) === str_repeat('a', 64));
    check('içerik: bildirimde taşınır', $P::acilisIstek($srv, ['s' => 'facebook', 'n' => 'klip-deneme'], 'www.numistr.org')['n'] === 'klip-deneme');
    check('içerik: tek başına sayım başlatmaz', $P::acilisIstek($srv, ['n' => 'klip-deneme'], 'www.numistr.org') === null);

    // ---- bot adları ----
    foreach ([
        'AdsBot-Google (+http://www.google.com/adsbot.html)',
        'Mozilla/5.0 (Linux; Android 6.0.1; Nexus 5X Build/MMB29P) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36 (compatible; AdsBot-Google-Mobile; +http://www.google.com/mobile/adsbot.html)',
        'Google-AdWords-Express',
        'Mediapartners-Google',
        'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
        'meta-externalagent/1.1 (+https://developers.facebook.com/docs/sharing/webmasters/crawler)',
        'Mozilla/5.0 (Linux; Android 5.0) AppleWebKit/537.36 (KHTML, like Gecko) Mobile Safari/537.36 (compatible; Bytespider; spider-feedback@bytedance.com)',
        'Mozilla/5.0 (compatible; TikTokSpider; ttspider-feedback@tiktok.com)',
        'Twitterbot/1.0',
        'LinkedInBot/1.0 (compatible; Mozilla/5.0; Apache-HttpClient +http://www.linkedin.com)',
        'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/131.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Linux; Android 11; moto g power) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36 Chrome-Lighthouse',
        'WhatsApp/2.23.20.0',
        'curl/8.4.0',
        '',
    ] as $bot) {
        check('bot sayılmaz: ' . substr($bot === '' ? '(boş ad)' : $bot, 0, 44), $P::botMu($bot) === true);
    }

    foreach ([
        $ua,
        'Mozilla/5.0 (Linux; Android 13; 2209116AG) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 Instagram 310.0.0.27.100 (iPhone14,5; iOS 17_0; tr_TR; tr; scale=3.00; 1170x2532; 540169452)',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 [FBAN/FBIOS;FBAV/440.0.0.30.110;FBBV/540000000;FBDV/iPhone14,5;FBMD/iPhone;FBSN/iOS;FBSV/17.0;FBSS/3;FBID/phone;FBLC/tr_TR;FBOP/5]',
        'Mozilla/5.0 (Linux; Android 13; SM-A546B Build/TP1A.220624.014; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/131.0.0.0 Mobile Safari/537.36 musical_ly_2023305040 JsSdk/1.0 NetType/WIFI Channel/googleplay AppName/musical_ly app_version/33.5.4 ByteLocale/tr-TR ByteFullLocale/tr-TR Region/TR BytedanceWebview/d8a21c6',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15',
    ] as $insan) {
        check('gerçek tarayıcı sayılır: ' . substr(preg_replace('~^.*?(Instagram|FBAN|musical_ly|Macintosh|Android 13; 2209116AG|iPhone OS 17_0 like Mac OS X\) AppleWebKit/605.1.15 \(KHTML, like Gecko\) Version)~', '$1', $insan), 0, 34), $P::botMu($insan) === false);
    }

    // ---- sayfa türü ----
    $sahte = new class {
        public $sorgular = [];
        public $yanit;
        public function quoteName($ad) { return '`' . $ad . '`'; }
        public function quote($deger) { return "'" . addslashes((string) $deger) . "'"; }
        public function setQuery($sorgu) { $this->sorgular[] = $sorgu; return $this; }
        public function loadResult() { return ($this->yanit)(end($this->sorgular)); }
    };
    // Canlıdaki yapının küçük bir kopyası: makale → kök kategori, menü yolu → bağlantı, kategori → kök.
    $makaleKok = [16517 => 47, 3843 => 16, 30690 => 70, 30691 => 71, 34082 => 8, 34083 => 106, 20196 => 0, 33912 => 0, 20197 => 0, 15106 => 0, 33911 => 0, 3206 => 0];
    $katKok    = [91 => 71, 74 => 70, 49 => 47, 111 => 106, 36 => 8, 999 => 0];
    $menu      = [
        'en-GB' => [
            'caria-settlements' => 'index.php?option=com_content&view=category&id=91',
            'anatolian-coins' => 'index.php?option=com_content&view=article&id=20197',
            'anatolian-coins/caria-coins' => 'index.php?option=com_content&view=category&layout=blog&id=49',
            'blog' => 'index.php?option=com_content&view=article&id=33912',
            'coin-stories' => 'index.php?option=com_content&view=category&layout=blog&id=111',
            'faq' => 'index.php?option=com_content&view=article&id=3206',
            'my-account' => 'index.php?option=com_users&view=profile',
        ],
        'tr-TR' => [
            'karya-yerlesimleri' => 'index.php?option=com_content&view=category&id=74',
            'anatolian-coins' => 'index.php?option=com_content&view=article&id=15106',
            'antik-yerlesimler' => 'index.php?option=com_content&view=article&id=33911',
            'anadolu-atlasi' => 'index.php?option=com_content&view=category&layout=blog&id=36',
            'bos-kategori' => 'index.php?option=com_content&view=category&id=999',
        ],
    ];
    $sahte->yanit = function ($sorgu) use ($makaleKok, $katKok, $menu) {
        if (preg_match('~a\.id = ([0-9]+)~', $sorgu, $m)) {
            return $makaleKok[(int) $m[1]] ?? 0;
        }

        if (preg_match('~c\.id = ([0-9]+)~', $sorgu, $m)) {
            return $katKok[(int) $m[1]] ?? 0;
        }

        if (strpos($sorgu, '`#__menu`') !== false) {
            $dil = strpos($sorgu, "'tr-TR'") !== false ? 'tr-TR' : 'en-GB';
            preg_match('~`path` IN \((.*?)\) ORDER~', $sorgu, $m);

            foreach (array_map(static function ($a) { return trim($a, "' "); }, explode(',', $m[1])) as $aday) {   // en uzundan kısaya
                if (isset($menu[$dil][$aday])) {
                    return $menu[$dil][$aday];
                }
            }

            return null;
        }

        return null;
    };
    $tur = function ($dil, $yol) use ($P, $sahte) {
        $sahte->sorgular = [];

        return $P::sayfaTuru($sahte, $dil, $yol);
    };

    foreach (['/', '/tr', '/tr/', '/en', '/en/'] as $y) {
        check("ana sayfa: $y", $tur(strpos($y, 'en') !== false ? 'en' : 'tr', $y) === 'ana' && $sahte->sorgular === []);
    }

    check('uygulama sayfası: /tr/app', $tur('tr', '/tr/app') === 'app' && $sahte->sorgular === []);
    check('uygulama sayfası: /en/app/', $tur('en', '/en/app/') === 'app');
    check('sikke (EN makale)', $tur('en', '/en/anatolian-coins/lydia-coins/16517-lydia-sardes-ae') === 'sikke');
    check('sikke (TR makale)', $tur('tr', '/tr/anatolian-coins/lidya-sikkeleri/3843-lidya') === 'sikke');
    check('makale sorgusu tek ve kimlik sayı olarak girer', count($sahte->sorgular) === 1 && strpos($sahte->sorgular[0], 'a.id = 3843') !== false
        && strpos($sahte->sorgular[0], 'p.id IN (16,47,70,71,8,106)') !== false);
    check('yerleşim (TR makale)', $tur('tr', '/tr/karya-yerlesimleri/30690-aphrodisias') === 'yerlesim');
    check('yerleşim (EN makale)', $tur('en', '/en/caria-settlements/30691-aphrodisias') === 'yerlesim');
    check('blog (TR yazı)', $tur('tr', '/tr/anadolu-atlasi/34082-yazi') === 'blog');
    check('blog (EN yazı)', $tur('en', '/en/coin-stories/34083-story') === 'blog');
    check('bölüm dışı makale → diger', $tur('en', '/en/about-us/20196-about') === 'diger');
    check('bilinmeyen makale → diger', $tur('en', '/en/x/99999-yok') === 'diger');
    check('yerleşim listesi (menü → kategori)', $tur('en', '/en/caria-settlements') === 'yerlesim');
    check('menü sorgusu dil etiketiyle ve yayınlanmış site öğeleriyle', strpos($sahte->sorgular[0], "IN ('*', 'en-GB')") !== false
        && strpos($sahte->sorgular[0], '`client_id` = 0') !== false && strpos($sahte->sorgular[0], '`published` = 1') !== false);
    check('sikke bölge listesi (iki düzeyli menü yolu)', $tur('en', '/en/anatolian-coins/caria-coins') === 'sikke');
    check('menü adayları uzundan kısaya', strpos($sahte->sorgular[0], "IN ('anatolian-coins/caria-coins','anatolian-coins')") !== false);
    check('blog kategori sayfası', $tur('en', '/en/coin-stories') === 'blog');
    check('TR yerleşim listesi', $tur('tr', '/tr/karya-yerlesimleri/') === 'yerlesim');
    check('TR blog kategori sayfası', $tur('tr', '/tr/anadolu-atlasi') === 'blog');
    check('bölüm giriş sayfası: sikkeler (EN)', $tur('en', '/en/anatolian-coins') === 'sikke');
    check('bölüm giriş sayfası: sikkeler (TR)', $tur('tr', '/tr/anatolian-coins') === 'sikke');
    check('bölüm giriş sayfası: yerleşimler (TR)', $tur('tr', '/tr/antik-yerlesimler') === 'yerlesim');
    check('bölüm giriş sayfası: blog (EN)', $tur('en', '/en/blog') === 'blog');
    check('öteki sayfa (SSS) → diger', $tur('en', '/en/faq') === 'diger');
    check('içerik dışı bileşen → diger', $tur('en', '/en/my-account') === 'diger');
    check('kökü olmayan kategori → diger', $tur('tr', '/tr/bos-kategori') === 'diger');
    check('menüde olmayan yol → diger', $tur('en', '/en/olmayan/yol') === 'diger');
    check('dil öneki olmayan yol → diger', $tur('en', '/index.php') === 'diger' && $sahte->sorgular === []);
    check('başka dil öneki → diger', $tur('en', '/de/muenzen') === 'diger' && $sahte->sorgular === []);
    check('sorgu ve çapa atılır', $tur('en', '/en/?utm_source=x#y') === 'ana');
    check('tırnaklı yol sorguya girmez', $tur('en', "/en/x' OR '1'='1") === 'diger' && $sahte->sorgular === []);
    check('boşluklu yol sorguya girmez', $tur('en', '/en/a b') === 'diger' && $sahte->sorgular === []);
    check('yol / ile başlamalı', $tur('en', 'https://kotu.example/en/') === 'diger' && $sahte->sorgular === []);
    check('çok uzun yol → diger', $tur('en', '/en/' . str_repeat('a', 400)) === 'diger' && $sahte->sorgular === []);
    check('boş ya da dizi yol → diger', $tur('en', '') === 'diger' && $tur('en', ['x']) === 'diger');
    check('derin yol: en çok 6 aday', (function () use ($tur, $sahte) {
        $tur('en', '/en/a/b/c/d/e/f/g/h');

        return substr_count($sahte->sorgular[0], "','") === 5;
    })());
    check('bütün sonuçlar izinli türlerden', count(array_diff(
        [$tur('en', '/en/'), $tur('en', '/en/app'), $tur('en', '/en/blog'), $tur('en', '/en/faq'), $tur('en', '/en/caria-settlements'), $tur('en', '/en/anatolian-coins')],
        $P::ACILIS_TURLER
    )) === 0);

    // ---- tablo yazımı ----
    $yaz = new class {
        public $sorgular = [];
        public $satir = [0, 0, 0, 0, 0];
        public $calisti = 0;
        public function quoteName($ad) { return '`' . $ad . '`'; }
        public function quote($deger) { return "'" . addslashes((string) $deger) . "'"; }
        public function setQuery($sorgu) { $this->sorgular[] = $sorgu; return $this; }
        public function loadRow() { return $this->satir; }
        public function execute() { $this->calisti++; return true; }
    };
    $sonuc = $P::acilisYaz($yaz, 'numistr_utm_acilis', '2026-12-07', 'deneme', 'paid_social', 'sayac-test', 'en', 'ana');
    $ekle  = end($yaz->sorgular);
    check('yazım: sayıldı ve tek ekleme', $sonuc === 'sayildi' && $yaz->calisti === 1 && count($yaz->sorgular) === 2);
    check('yazım: sekiz sütun, adet + 1', strpos($ekle, "VALUES ('2026-12-07', 'deneme', 'paid_social', 'sayac-test', '', 'en', 'ana', 1)") !== false
        && strpos($ekle, 'ON DUPLICATE KEY UPDATE `adet` = `adet` + 1') !== false);
    check('yazım: tabloda IP / tarayıcı / saat sütunu yok', preg_match('~ip|agent|saat|zaman|cerez|kimlik~i', $ekle) === 0);
    check('okuma: günün toplamı, ayrı bileşim sayısı, aynı bileşim', strpos($yaz->sorgular[0], 'COUNT(DISTINCT `utm_source`, `utm_medium`, `utm_campaign`)') !== false
        && strpos($yaz->sorgular[0], "WHERE `gun` = '2026-12-07'") !== false);

    $yaz->satir = [$P::ACILIS_GUN_TAVAN, 3, 1];
    $yaz->calisti = 0;
    check('günlük toplam tavanı: sayılmaz', $P::acilisYaz($yaz, 'numistr_utm_acilis', '2026-12-07', 'x', '', '', 'tr', 'blog') === 'tavan' && $yaz->calisti === 0);

    $yaz->satir = [500, $P::ACILIS_BILESIM_TAVAN, 0];
    $P::acilisYaz($yaz, 'numistr_utm_acilis', '2026-12-07', 'yeni-kaynak', 'cpc', 'kampanya', 'tr', 'sikke');
    check('bileşim tavanı: yeni bileşim diger kaynağına, ortam ve kampanya boş', strpos(end($yaz->sorgular), "'diger', '', '', '', 'tr', 'sikke', 1)") !== false);

    $yaz->satir = [500, $P::ACILIS_BILESIM_TAVAN, 7];
    $P::acilisYaz($yaz, 'numistr_utm_acilis', '2026-12-07', 'instagram', 'paid_social', 'kis', 'tr', 'sikke');
    check('bileşim tavanı: var olan bileşim kendi satırına', strpos(end($yaz->sorgular), "'instagram', 'paid_social', 'kis', '', 'tr', 'sikke', 1)") !== false);

    $iTavan = $P::ACILIS_ICERIK_TAVAN;
    $yazI   = function (array $satir, $icerik) use ($P, $yaz) {
        $yaz->satir = $satir;
        $P::acilisYaz($yaz, 'numistr_utm_acilis', '2026-12-07', 'facebook', 'social', 'ac-il-tr', 'tr', 'app', $icerik);

        return end($yaz->sorgular);
    };
    check('içerik yazılır', strpos($yazI([5, 2, 3, 2, 0], 'klip-a'), "'facebook', 'social', 'ac-il-tr', 'klip-a', 'tr', 'app', 1)") !== false);
    check('içerik tavanı: yalnız içerik diger olur', strpos($yazI([5000, 9, 3, $iTavan, 0], 'klip-yeni'), "'facebook', 'social', 'ac-il-tr', 'diger', 'tr', 'app', 1)") !== false);
    check('içerik tavanı: var olan içerik kendi satırına', strpos($yazI([5000, 9, 3, $iTavan, 4], 'klip-a'), "'ac-il-tr', 'klip-a', 'tr'") !== false);
    check('içerik tavanı: içeriksiz geliş etkilenmez', strpos($yazI([5000, 9, 3, $iTavan, 0], ''), "'ac-il-tr', '', 'tr'") !== false);
    check('kaynak tavanı içeriği de boşaltır', strpos($yazI([5000, $P::ACILIS_BILESIM_TAVAN, 0, 300, 0], 'klip-a'), "'diger', '', '', '', 'tr', 'app', 1)") !== false);

    $yaz->satir = [0, 0, 0];
    $P::acilisYaz($yaz, 'numistr_utm_acilis', '2026-12-07', 'x', '', '', 'de', 'uydurma');
    check('geçersiz tür diger, geçersiz dil en olur', strpos(end($yaz->sorgular), "'x', '', '', '', 'en', 'diger', 1)") !== false);

    $yaz->satir = null;
    check('okuma boş dönerse sıfır sayılır', $P::acilisYaz($yaz, 'numistr_utm_acilis', '2026-12-07', 'x', '', '', 'tr', 'ana') === 'sayildi');

    // ---- betik ----
    $b = $P::acilisBetik();
    check('betik: uç adresi dile göre', strpos($b, '"/"+(/^tr/i.test(d.documentElement.lang||"")?"tr":"en")+"/app/acilis"') !== false);
    check('betik: UTM yoksa çıkar', strpos($b, 'if(q.indexOf("utm_")<0)return;') !== false && strpos($b, 'if(!s&&!m&&!c)return;') !== false);
    check('betik: otomasyon, yenileme, geri / ileri sayılmaz', strpos($b, 'if(n.webdriver)return;') !== false
        && strpos($b, 'g.type==="reload"||g.type==="back_forward"') !== false);
    check('betik: ön işleme bitene dek bekler', strpos($b, 'if(d.prerendering){d.addEventListener("prerenderingchange",gonder,{once:true});}') !== false);
    check('betik: sendBeacon, yoksa çerezsiz fetch', strpos($b, 'n.sendBeacon(u,b)') !== false && strpos($b, 'credentials:"omit"') !== false);
    check('betik: çerez ve depolama kullanmaz', preg_match('~cookie|localStorage|sessionStorage|indexedDB~i', $b) === 0);
    check('betik: yalnız s, m, c, n, p gönderir', preg_match_all('~b\.append\("([a-z])"~', $b, $m) === 5 && $m[1] === ['s', 'm', 'c', 'n', 'p']);
    check('betik: etikete güvenli gömülür', strpos($b, '</') === false && strpos($b, '<!--') === false);
    check('betik: hata sayfayı bozmaz (try / catch)', substr_count($b, 'try{') === 2 && substr_count($b, 'catch(e){}') === 2);

    // ---- uygulama sayfası ----
    $adres = $P::magazaAdresleri('tr', []);
    $acik  = $P::sayfa('tr', 'GTM-TRH8ZR6M', $adres, null, null, true);
    $kapali = $P::sayfa('tr', 'GTM-TRH8ZR6M', $adres, null, null, false);
    check('uygulama sayfası: ayar açıkken betik var, ana betikten önce', strpos($acik, '<script>' . $b . '</script><script>(function(){var L=') !== false);
    check('uygulama sayfası: ayar kapalıyken betik yok', strpos($kapali, '/app/acilis') === false);
    check('uygulama sayfası: varsayılan çağrı (eski imza) betiksiz', strpos($P::sayfa('tr', 'GTM-TRH8ZR6M', $adres), '/app/acilis') === false);

    // ---- tablo tanımı ve manifest ----
    $sql = (string) file_get_contents(__DIR__ . '/../sql/install.mysql.utf8.sql');
    check('SQL: açılış tablosu ve birincil anahtar', strpos($sql, 'CREATE TABLE IF NOT EXISTS `numistr_utm_acilis`') !== false
        && strpos($sql, 'PRIMARY KEY (`gun`, `utm_source`, `utm_medium`, `utm_campaign`, `utm_content`, `dil`, `sayfa_turu`)') !== false);
    check('SQL: sütun uzunlukları kodla aynı', strpos($sql, '`utm_source` VARCHAR(' . $P::ACILIS_UZUNLUK['s'] . ')') !== false
        && strpos($sql, '`utm_medium` VARCHAR(' . $P::ACILIS_UZUNLUK['m'] . ')') !== false
        && strpos($sql, '`utm_campaign` VARCHAR(' . $P::ACILIS_UZUNLUK['c'] . ')') !== false
        && strpos($sql, '`utm_content` VARCHAR(' . $P::ACILIS_ICERIK_UZUNLUK . ')') !== false);
    check('SQL: tür sütunu en uzun türü alır', max(array_map('strlen', $P::ACILIS_TURLER)) <= 10 && strpos($sql, '`sayfa_turu` VARCHAR(10)') !== false);
    check('SQL: mağaza sayacı tablosu yerinde', strpos($sql, 'CREATE TABLE IF NOT EXISTS `numistr_app_tiklama`') !== false);
    $xml = (string) file_get_contents(__DIR__ . '/../numistrapp.xml');
    check('manifest: 1.5.0 ve acilis_say ayarı', strpos($xml, '<version>1.5.0</version>') !== false && strpos($xml, 'name="acilis_say"') !== false);

    foreach (['tr-TR', 'en-GB'] as $d) {
        $ini = (string) file_get_contents(__DIR__ . '/../language/' . $d . '/plg_system_numistrapp.ini');
        check("dil dosyası $d: ayar metinleri", strpos($ini, 'PLG_SYSTEM_NUMISTRAPP_ACILIS=') !== false && strpos($ini, 'PLG_SYSTEM_NUMISTRAPP_ACILIS_DESC=') !== false
            && parse_ini_string($ini) !== false);
    }

    echo "\n$gecti passed, $kaldi failed\n";
    exit($kaldi > 0 ? 1 : 0);
}
