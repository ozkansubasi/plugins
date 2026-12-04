<?php
/**
 * plg_system_numistrapp — Joomla'sız sınama: php plugins/system/numistrapp/tests/numistrapp_test.php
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

    // Adres eşleşmesi
    check('/tr/app → tr', PlgSystemNumistrapp::eslesme('/tr/app') === 'tr');
    check('/en/app/ → en', PlgSystemNumistrapp::eslesme('/en/app/') === 'en');
    check('/tr/apps eşleşmez', PlgSystemNumistrapp::eslesme('/tr/apps') === null);
    check('/tr/app/x eşleşmez', PlgSystemNumistrapp::eslesme('/tr/app/x') === null);
    check('/de/app eşleşmez', PlgSystemNumistrapp::eslesme('/de/app') === null);
    check('/app eşleşmez', PlgSystemNumistrapp::eslesme('/app') === null);
    check('/tr/ eşleşmez', PlgSystemNumistrapp::eslesme('/tr/') === null);

    // Mağaza adresleri
    $tr = PlgSystemNumistrapp::magazaAdresleri('tr', []);
    check('TR App Store ?l=tr', $tr['apple'] === 'https://apps.apple.com/tr/app/anatolian-coins/id6810686285?l=tr');
    check('TR Play hl=tr, referrer yok', $tr['google'] === 'https://play.google.com/store/apps/details?id=com.anatoliancoins.app&hl=tr');
    $en = PlgSystemNumistrapp::magazaAdresleri('en', []);
    check('EN App Store us', $en['apple'] === 'https://apps.apple.com/us/app/anatolian-coins/id6810686285');
    check('EN Play hl=en', $en['google'] === 'https://play.google.com/store/apps/details?id=com.anatoliancoins.app&hl=en');

    // utm → Play referrer
    $q = ['utm_source' => 'youtube', 'utm_medium' => 'video', 'utm_campaign' => 'lidya-tanitim', 'x' => 'y'];
    $u = PlgSystemNumistrapp::magazaAdresleri('en', $q);
    check('Play referrer utm taşır', strpos($u['google'], '&referrer=utm_source%3Dyoutube%26utm_medium%3Dvideo%26utm_campaign%3Dlidya-tanitim') !== false);
    check('izinsiz parametre geçmez', strpos($u['google'], 'x%3Dy') === false);
    check('App Store adresi değişmez', $u['apple'] === $en['apple']);
    $kotu = PlgSystemNumistrapp::playReferrer(['utm_source' => '"><script>alert(1)</script>', 'utm_term' => ['dizi']]);
    check('referrer süzülür', $kotu === 'utm_source=scriptalert1script');
    check('referrer uzunluk sınırı', strlen(PlgSystemNumistrapp::playReferrer(['utm_content' => str_repeat('a', 500)])) === strlen('utm_content=') + 100);

    // Sayfa
    $html = PlgSystemNumistrapp::sayfa('tr', 'GTM-TRH8ZR6M', $u);
    check('noindex meta', strpos($html, '<meta name="robots" content="noindex, nofollow">') !== false);
    check('lang=tr', strpos($html, '<html lang="tr">') !== false);
    check('GTM kapsayıcısı', strpos($html, 'googletagmanager.com/gtm.js?id=') !== false && strpos($html, '"GTM-TRH8ZR6M"') !== false);
    check('olay adı app_store_redirect (gtag)', strpos($html, 'g("event","app_store_redirect",{send_to:hedef,store:store,lang:L,event_callback:git,event_timeout:800})') !== false);
    check('eski dataLayer olayı yok (Y4)', strpos($html, 'event:"app_store_redirect"') === false && strpos($html, 'eventCallback') === false);
    check('gtag tanımı dataLayer\'a argüman iter', strpos($html, 'var g=window.gtag||function(){window.dataLayer.push(arguments);};') !== false);
    check('GTM olaydan önce', strpos($html, 'gtm.js') < strpos($html, 'app_store_redirect'));
    check('masaüstü rozetleri (iki mağaza bağlantısı)', substr_count($html, '<a class="a"') === 1 && substr_count($html, '<a class="g"') === 1);
    check('href kaçışlı (&amp;)', strpos($html, 'hl=en&amp;referrer=') !== false);
    check('JS ve HTML içinde ham & yok', strpos($html, '&referrer=') === false && strpos($html, '\u0026referrer=') !== false);
    check('TR metin', strpos($html, 'yönlendiriliyorsunuz') !== false);
    check('istemci yönlendirmesi: location.replace', strpos($html, 'location.replace(U[store])') !== false);
    check('geri dönüş zamanlayıcısı 2,1 sn', strpos($html, 'setTimeout(git,2100)') !== false && strpos($html, 'setTimeout(git,1000)') === false);
    check('olay GA4 hedefi hazır olunca (google_tag_manager G-…), en çok 1,2 sn', strpos($html, 'var hedef=Object.keys(m).filter(function(k){return k.indexOf("G-")===0;})[0];') !== false
        && strpos($html, 'if(Date.now()-t0<1200){setTimeout(bekle,50);}else{git();}') !== false);
    check('git tek sefer (gitti bayrağı)', strpos($html, 'var gitti=false;function git(){if(gitti)return;gitti=true;') !== false);

    $yokGtm = PlgSystemNumistrapp::sayfa('en', 'GTM-x"><script>', $en);
    check('geçersiz GTM kimliği → GTM yok', strpos($yokGtm, 'googletagmanager') === false);
    check('EN metin', strpos($yokGtm, 'Taking you to the app store') !== false && strpos($yokGtm, '<html lang="en">') !== false);
    check('enjeksiyon yok', strpos($yokGtm, '"><script>') === false);

    // 1.1.0 — çerez onayı (çerez eklentisi açık)
    $onay = PlgSystemNumistrapp::onayAyari(__DIR__ . '/../../numistrconsent/media/metinler.json');
    check('onay ayarı: çerez adı + metin sürümü', $onay['c'] === 'numistr_cerez_tercihi' && $onay['v'] !== '' && $onay['v'] !== 'yedek');
    check('onay ayarı: dosya yoksa yedek', PlgSystemNumistrapp::onayAyari(__DIR__ . '/yok.json')['v'] === 'yedek');
    $oh = PlgSystemNumistrapp::sayfa('tr', 'GTM-TRH8ZR6M', $u, $onay);
    check('onay kipi: düz GTM parçası yok', strpos($oh, "'script','dataLayer'") === false);
    check('onay kipi: GTM yalnız geçerli tercihte (a||p)', strpos($oh, 'w.__nczOnay=!!(t&&(t.a||t.p)&&A.g);if(!w.__nczOnay){return;}') !== false);
    check('onay kipi: analitik bayrağı yalnız t.a ile', strpos($oh, 'w.__nczAnalitik=!!(t&&t.a&&A.g);') !== false
        && strpos($oh, 'w.__nczAnalitik=') < strpos($oh, 'if(!w.__nczOnay){return;}'));
    check('onay kipi: sürüm denetimi', strpos($oh, 'if(!t||t.v!==A.v){t=null;}') !== false);
    check('onay kipi: consent default denied, GTM\'den önce', strpos($oh, 'g("consent","default",{ad_storage:"denied"') !== false
        && strpos($oh, 'g("consent","default"') < strpos($oh, 'gtm.js?id='));
    check('onay kipi: ad_personalization her zaman denied', strpos($oh, 'ad_user_data:t.p?"granted":"denied",ad_personalization:"denied"') !== false);
    check('onay kipi: analitik onayı yoksa (yalnız pazarlama dahil) beklemeden yönlendirme, olay yok', strpos($oh, 'if(!window.__nczAnalitik){git();return;}window.dataLayer') !== false
        && strpos($oh, 'if(!window.__nczAnalitik){git();return;}') < strpos($oh, 'g("event","app_store_redirect"'));
    check('onay kipi: analitik onayında olay (hedef hazır olunca)', strpos($oh, 'g("event","app_store_redirect",{send_to:hedef,store:store,lang:L,event_callback:git,event_timeout:800});return;}') !== false);
    check('onay kipi: eski dataLayer olayı yok', strpos($oh, 'eventCallback') === false && strpos($oh, 'event:"app_store_redirect"') === false);
    check('onay kipi: pencere yok', strpos($oh, 'ncz') === false || strpos($oh, 'ncz-veri') === false);
    $ohx = PlgSystemNumistrapp::sayfa('tr', 'GTM-x"><script>', $u, $onay);
    check('onay kipi: geçersiz GTM → g boş, enjeksiyon yok', strpos($ohx, '"g":""') !== false && strpos($ohx, '"><script>') === false);
    check('çerez eklentisi kapalı: 1.0.0 davranışı (eski GTM parçası)', strpos($html, "'script','dataLayer'") !== false && strpos($html, '__nczOnay') === false);
    check('çerez eklentisi kapalı: olay onay kapısı olmadan gider + 2,1 sn yedek', strpos($html, '__nczAnalitik') === false
        && strpos($html, 'g("event","app_store_redirect"') !== false && strpos($html, 'setTimeout(git,2100)') !== false);

    // 1.2.0 — App Store kampanya parametreleri (pt + ct + mt). 123456789 yalnız sınama değeridir; gerçek kimlik eklenti ayarındadır.
    $P = 'PlgSystemNumistrapp';
    check('ct parçası: küçük harf', $P::ctParca('Instagram') === 'instagram');
    check('ct parçası: alt çizgi, boşluk, nokta, artı, bölü → tire', $P::ctParca('sosyal_profil bio.v2+x/y') === 'sosyal-profil-bio-v2-x-y');
    check('ct parçası: Türkçe harfler ASCII', $P::ctParca('İstanbul Şubat Çağrısı öğüt') === 'istanbul-subat-cagrisi-ogut');
    check('ct parçası: yabancı karakter atılır', $P::ctParca('"><script>alert(1)</script>') === 'scriptalert1-script');
    check('ct parçası: yinelenen ve uçtaki tireler', $P::ctParca('--a--b--') === 'a-b');
    check('ct parçası: dizi ya da boş → boş', $P::ctParca(['x']) === '' && $P::ctParca(null) === '' && $P::ctParca('  ') === '' && $P::ctParca('%%%') === '');
    check('ct: kaynak + kampanya (Prime örneği)', $P::appleCt(['utm_source' => 'instagram', 'utm_medium' => 'social', 'utm_campaign' => 'sosyal-profil', 'utm_content' => 'bio']) === 'instagram-sosyal-profil');
    check('ct: yalnız kaynak', $P::appleCt(['utm_source' => 'TikTok']) === 'tiktok');
    check('ct: UTM yok → web-app-sayfasi', $P::appleCt([]) === 'web-app-sayfasi' && $P::appleCt(['gclid' => 'abc']) === 'web-app-sayfasi');
    check('ct: kaynak yoksa kampanya tek başına kullanılmaz', $P::appleCt(['utm_campaign' => 'sosyal-profil']) === 'web-app-sayfasi');
    check('ct: kaynak temizlenince boşsa varsayılan', $P::appleCt(['utm_source' => '%%%', 'utm_campaign' => 'x']) === 'web-app-sayfasi');
    check('ct: sayfaya göre başka sabit değer', $P::appleCt([], 'blog-sonu') === 'blog-sonu');
    check('ct: blog sonu çağrısı (mod_numistr_ilgili bağlantısı)', $P::appleCt(['utm_source' => 'numistr', 'utm_medium' => 'blog', 'utm_campaign' => 'blog-cta', 'utm_content' => '34082']) === 'numistr-blog-cta');
    $uzun = $P::appleCt(['utm_source' => 'instagram', 'utm_campaign' => 'aralik-2026-termessos-tarzi-seri-bolum-10-final']);
    check('ct: en çok 30 karakter (Apple güncel sınırı)', $P::APPLE_CT_UZUNLUK === 30 && strlen($uzun) === 30 && $uzun === 'instagram-aralik-2026-termesso');
    check('ct: kırpma tirede biterse tire atılır', $P::appleCt(['utm_source' => str_repeat('a', 29), 'utm_campaign' => 'b']) === str_repeat('a', 29)
        && $P::appleCt(['utm_source' => str_repeat('a', 28), 'utm_campaign' => 'bcd']) === str_repeat('a', 28) . '-b');
    check('ct: yalnız [a-z0-9-]', preg_match('~^[a-z0-9-]{1,30}$~', $P::appleCt(['utm_source' => 'You Tube/Şort_1', 'utm_campaign' => 'Lidya "tanıtım" <b>'])) === 1);
    check('ct: kullanılan sabit ve örnek etiketler sınırın içinde', max(array_map('strlen', ['web-app-sayfasi', 'web-alt-bilgi', 'web-hesabim', 'numistr-blog-cta', 'instagram-sosyal-profil', 'facebook-sosyal-profil', 'youtube-sosyal-profil', 'tiktok-sosyal-profil', 'x-sosyal-profil'])) <= 30);
    check('ct: dizi değer yok sayılır', $P::appleCt(['utm_source' => ['a'], 'utm_campaign' => 'x']) === 'web-app-sayfasi'
        && $P::appleCt(['utm_source' => 'x', 'utm_campaign' => ['a']]) === 'x');

    $trTemel = 'https://apps.apple.com/tr/app/anatolian-coins/id6810686285?l=tr';
    $enTemel = 'https://apps.apple.com/us/app/anatolian-coins/id6810686285';
    check('kampanya: TR adrese & ile eklenir', $P::appleKampanya($trTemel, '123456789', 'instagram-sosyal-profil') === $trTemel . '&pt=123456789&ct=instagram-sosyal-profil&mt=8');
    check('kampanya: EN adrese ? ile eklenir', $P::appleKampanya($enTemel, '123456789', 'tiktok') === $enTemel . '?pt=123456789&ct=tiktok&mt=8');
    check('kampanya: pt boşsa adres değişmez', $P::appleKampanya($trTemel, '', 'x') === $trTemel && $P::appleKampanya($trTemel, null, 'x') === $trTemel);
    check('kampanya: pt rakam değilse adres değişmez', $P::appleKampanya($trTemel, '12ab', 'x') === $trTemel && $P::appleKampanya($trTemel, '1 2', 'x') === $trTemel
        && $P::appleKampanya($trTemel, '"><script>', 'x') === $trTemel && $P::appleKampanya($trTemel, ['1'], 'x') === $trTemel && $P::appleKampanya($trTemel, '12', 'x') === $trTemel);
    check('kampanya: pt çevresindeki boşluk atılır', $P::appleKampanya($enTemel, " 123456789\n", 'x') === $enTemel . '?pt=123456789&ct=x&mt=8');
    check('kampanya: ct boşsa varsayılan', $P::appleKampanya($enTemel, '123456789', '') === $enTemel . '?pt=123456789&ct=web-app-sayfasi&mt=8');
    check('kampanya: ct burada da temizlenir ve kırpılır', $P::appleKampanya($enTemel, '123456789', 'Blog Sonu "x"&pt=999') === $enTemel . '?pt=123456789&ct=blog-sonu-xpt999&mt=8'
        && strlen(parse_url($P::appleKampanya($enTemel, '123456789', str_repeat('a-', 40)), PHP_URL_QUERY)) === strlen('pt=123456789&ct=&mt=8') + 29);

    $kq  = ['utm_source' => 'instagram', 'utm_medium' => 'social', 'utm_campaign' => 'sosyal-profil', 'utm_content' => 'bio'];
    $ktr = $P::magazaAdresleri('tr', $kq, '123456789');
    $ken = $P::magazaAdresleri('en', $kq, '123456789');
    check('bitti ölçütü: TR App Store pt + ct=instagram-sosyal-profil + mt=8', $ktr['apple'] === $trTemel . '&pt=123456789&ct=instagram-sosyal-profil&mt=8');
    check('EN App Store pt + ct + mt', $ken['apple'] === $enTemel . '?pt=123456789&ct=instagram-sosyal-profil&mt=8');
    check('UTM yok: ct=web-app-sayfasi', $P::magazaAdresleri('tr', [], '123456789')['apple'] === $trTemel . '&pt=123456789&ct=web-app-sayfasi&mt=8'
        && $P::magazaAdresleri('en', [], '123456789')['apple'] === $enTemel . '?pt=123456789&ct=web-app-sayfasi&mt=8');
    check('Play bağlantısına dokunulmaz (pt ayarından bağımsız)', $ktr['google'] === $P::magazaAdresleri('tr', $kq)['google'] && $ken['google'] === $P::magazaAdresleri('en', $kq, '')['google']
        && strpos($ktr['google'], 'pt=') === false && strpos($ktr['google'], '&referrer=utm_source%3Dinstagram%26utm_medium%3Dsocial%26utm_campaign%3Dsosyal-profil%26utm_content%3Dbio') !== false);
    check('pt ayarı boşken 1.1.0 ile aynı adresler', $P::magazaAdresleri('tr', $kq) === ['apple' => $trTemel, 'google' => $ktr['google']] && $P::magazaAdresleri('en', $kq, '')['apple'] === $enTemel);
    $kh = $P::sayfa('tr', 'GTM-TRH8ZR6M', $ktr, $onay);
    check('sayfa: App Store href kaçışlı', strpos($kh, '<a class="a" href="' . htmlspecialchars($ktr['apple'], ENT_QUOTES, 'UTF-8') . '">') !== false
        && strpos($kh, 'id6810686285?l=tr&amp;pt=123456789&amp;ct=instagram-sosyal-profil&amp;mt=8') !== false);
    // JSON_HEX_AMP: betikte & işareti ters bölü + u0026 olarak yazılır (ters bölü chr(92) ile kurulur; düz metin olarak yazılmaz).
    check('sayfa: yönlendirme adresi (JS) aynı bağlantı, ham & yok', strpos($kh, '"apple":"' . str_replace('&', chr(92) . 'u0026', $ktr['apple']) . '"') !== false
        && substr_count($kh, chr(92) . 'u0026pt=123456789' . chr(92) . 'u0026ct=instagram-sosyal-profil' . chr(92) . 'u0026mt=8') === 1
        && strpos($kh, '&pt=') === false && strpos($kh, '&ct=') === false);
    check('sayfa: yönlendirme mantığı değişmedi', strpos($kh, 'location.replace(U[store])') !== false && strpos($kh, 'if(!window.__nczAnalitik){git();return;}') !== false);

    // 1.3.0 — çerezsiz mağaza geçişi sayacı
    check('sayaç ucu: /tr/app/say → tr, /en/app/say/ → en', $P::sayEslesme('/tr/app/say') === 'tr' && $P::sayEslesme('/en/app/say/') === 'en');
    check('sayaç ucu: başka yollar eşleşmez', $P::sayEslesme('/tr/app') === null && $P::sayEslesme('/tr/app/say/x') === null && $P::sayEslesme('/de/app/say') === null
        && $P::sayEslesme('/tr/app/says') === null && $P::sayEslesme('/app/say') === null);
    check('sayfa eşleşmesi sayaç ucunu sayfa sanmaz', $P::eslesme('/tr/app/say') === null && $P::eslesme('/tr/app') === 'tr');

    $H = 'www.numistr.org';
    check('aynı kaynak: Sec-Fetch-Site same-origin', $P::ayniKaynak(['HTTP_SEC_FETCH_SITE' => 'same-origin'], $H) === true);
    check('aynı kaynak: Sec-Fetch-Site same-site / cross-site / none → hayır (Origin doğru olsa bile)', $P::ayniKaynak(['HTTP_SEC_FETCH_SITE' => 'same-site', 'HTTP_ORIGIN' => 'https://www.numistr.org'], $H) === false
        && $P::ayniKaynak(['HTTP_SEC_FETCH_SITE' => 'cross-site'], $H) === false && $P::ayniKaynak(['HTTP_SEC_FETCH_SITE' => 'none'], $H) === false);
    check('aynı kaynak: Sec-Fetch-Site yoksa Origin alan adı', $P::ayniKaynak(['HTTP_ORIGIN' => 'https://WWW.numistr.org'], $H) === true
        && $P::ayniKaynak(['HTTP_ORIGIN' => 'https://evil.example'], $H) === false && $P::ayniKaynak(['HTTP_ORIGIN' => 'null'], $H) === false
        && $P::ayniKaynak(['HTTP_ORIGIN' => 'https://www.numistr.org.evil.example'], $H) === false);
    check('aynı kaynak: ikisi de yoksa Referer alan adı', $P::ayniKaynak(['HTTP_REFERER' => 'https://www.numistr.org/tr/app?utm_source=x'], $H) === true
        && $P::ayniKaynak(['HTTP_REFERER' => 'https://l.instagram.com/?u=x'], $H) === false);
    check('aynı kaynak: hiçbir başlık yoksa hayır', $P::ayniKaynak([], $H) === false && $P::ayniKaynak(['HTTP_ORIGIN' => '', 'HTTP_REFERER' => ' '], $H) === false);

    $iphone  = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
    $android = 'Mozilla/5.0 (Linux; Android 13; 2209116AG) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36 OPR/86.0';
    $insta   = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 Instagram 350.0.0.0 (iPhone14,5; iOS 17_0)';
    $tiktok  = 'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/120.0 Mobile Safari/537.36 musical_ly_2023 BytedanceWebview/d8a21c6';
    check('bot: arama motoru, önizleme, komut satırı, boş ad', $P::botMu('Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)') && $P::botMu('facebookexternalhit/1.1')
        && $P::botMu('curl/8.4.0') && $P::botMu('') && $P::botMu('Mozilla/5.0 (Linux; Android 6.0.1; Nexus 5X) Chrome/131 Mobile Safari/537.36 (compatible; Google-InspectionTool/1.0;)')
        && $P::botMu('Mozilla/5.0 (X11; Linux x86_64) HeadlessChrome/131.0') && $P::botMu('WhatsApp/2.23 A') && $P::botMu('TelegramBot (like TwitterBot)'));
    check('bot değil: telefon tarayıcıları ve uygulama içi tarayıcılar', !$P::botMu($iphone) && !$P::botMu($android) && !$P::botMu($insta) && !$P::botMu($tiktok)
        && !$P::botMu('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15'));

    $gecerli = ['REQUEST_METHOD' => 'POST', 'HTTP_SEC_FETCH_SITE' => 'same-origin', 'HTTP_USER_AGENT' => $iphone];
    check('bildirim: geçerli istek', $P::sayIstek($gecerli, ['m' => 'apple', 'e' => 'instagram-sosyal-profil'], $H) === ['magaza' => 'apple', 'etiket' => 'instagram-sosyal-profil']
        && $P::sayIstek(['REQUEST_METHOD' => 'post', 'HTTP_ORIGIN' => 'https://www.numistr.org', 'HTTP_USER_AGENT' => $tiktok], ['m' => 'google', 'e' => 'tiktok'], $H) === ['magaza' => 'google', 'etiket' => 'tiktok']);
    check('bildirim: GET sayılmaz', $P::sayIstek(['REQUEST_METHOD' => 'GET'] + $gecerli, ['m' => 'apple', 'e' => 'x'], $H) === null);
    check('bildirim: başka siteden gelen sayılmaz', $P::sayIstek(['HTTP_SEC_FETCH_SITE' => 'cross-site'] + $gecerli, ['m' => 'apple', 'e' => 'x'], $H) === null
        && $P::sayIstek(['REQUEST_METHOD' => 'POST', 'HTTP_USER_AGENT' => $iphone], ['m' => 'apple', 'e' => 'x'], $H) === null);
    check('bildirim: bot sayılmaz', $P::sayIstek(['HTTP_USER_AGENT' => 'Googlebot/2.1'] + $gecerli, ['m' => 'apple', 'e' => 'x'], $H) === null
        && $P::sayIstek(['REQUEST_METHOD' => 'POST', 'HTTP_SEC_FETCH_SITE' => 'same-origin'], ['m' => 'apple', 'e' => 'x'], $H) === null);
    check('bildirim: mağaza yalnız apple ya da google', $P::sayIstek($gecerli, ['m' => 'amazon', 'e' => 'x'], $H) === null && $P::sayIstek($gecerli, ['e' => 'x'], $H) === null
        && $P::sayIstek($gecerli, ['m' => ['apple'], 'e' => 'x'], $H) === null && $P::sayIstek($gecerli, ['m' => 'Apple', 'e' => 'x'], $H) === null);
    check('bildirim: etiket ct kuralıyla temizlenir', $P::sayIstek($gecerli, ['m' => 'apple', 'e' => 'İnstagram Sosyal_Profil"><script>'], $H)['etiket'] === 'instagram-sosyal-profilscript'
        && $P::sayIstek($gecerli, ['m' => 'apple', 'e' => "x'; DROP TABLE numistr_app_tiklama; --"], $H)['etiket'] === 'x-drop-table-numistr-app-tikla');
    check('bildirim: etiket yoksa ya da boşsa sayfanın sabit etiketi', $P::sayIstek($gecerli, ['m' => 'google'], $H)['etiket'] === 'web-app-sayfasi'
        && $P::sayIstek($gecerli, ['m' => 'google', 'e' => '%%%'], $H)['etiket'] === 'web-app-sayfasi' && $P::sayIstek($gecerli, ['m' => 'google', 'e' => ['a']], $H)['etiket'] === 'web-app-sayfasi');
    $uzunE = $P::sayIstek($gecerli, ['m' => 'apple', 'e' => str_repeat('ab-', 30)], $H)['etiket'];
    check('bildirim: etiket en çok 30 karakter, yalnız [a-z0-9-]', strlen($uzunE) <= 30 && preg_match('~^[a-z0-9-]+$~', $uzunE) === 1 && substr($uzunE, -1) !== '-');

    check('gün: Europe/Istanbul gününe göre', $P::sayGun(new DateTimeImmutable('2026-12-03T21:30:00Z')) === '2026-12-04'
        && $P::sayGun(new DateTimeImmutable('2026-12-03T20:59:59Z')) === '2026-12-03' && $P::sayGun(new DateTime('2026-07-01T21:00:00Z')) === '2026-07-02');
    check('gün: bağımsız değişkensiz bugünün tarihi biçiminde', preg_match('~^\d{4}-\d{2}-\d{2}$~', $P::sayGun()) === 1);

    // tablo yazımı (sahte veritabanı sürücüsü: sorguları kaydeder)
    $sahte = new class {
        public $sorgular = [];
        public $satir = [0, 0, 0];
        public $calisti = 0;

        public function quoteName($ad) { return '`' . $ad . '`'; }
        public function quote($deger) { return "'" . addslashes((string) $deger) . "'"; }
        public function setQuery($sorgu) { $this->sorgular[] = $sorgu; return $this; }
        public function loadRow() { return $this->satir; }
        public function execute() { $this->calisti++; return true; }
    };
    $yaz = function (array $satir, $etiket = 'instagram-sosyal-profil') use ($sahte, $P) {
        $sahte->sorgular = [];
        $sahte->calisti  = 0;
        $sahte->satir    = $satir;

        return $P::sayYaz($sahte, 'numistr_app_tiklama', '2026-12-04', $etiket, 'apple', 'tr');
    };
    check('yazım: olağan durumda sayılır (okuma + ekleme)', $yaz([5, 2, 1]) === 'sayildi' && count($sahte->sorgular) === 2 && $sahte->calisti === 1);
    check('yazım: okuma sorgusu günün toplamını, ayrı etiket sayısını ve etiketin varlığını ister', strpos($sahte->sorgular[0], 'SELECT COALESCE(SUM(`adet`), 0), COUNT(DISTINCT `etiket`), COALESCE(SUM(`etiket` = \'instagram-sosyal-profil\'), 0) FROM `numistr_app_tiklama` WHERE `gun` = \'2026-12-04\'') === 0);
    check('yazım: ekleme sorgusu tek satırı artırır', $sahte->sorgular[1] === "INSERT INTO `numistr_app_tiklama` (`gun`, `etiket`, `magaza`, `dil`, `adet`) VALUES ('2026-12-04', 'instagram-sosyal-profil', 'apple', 'tr', 1) ON DUPLICATE KEY UPDATE `adet` = `adet` + 1");
    check('yazım: tablo boşken (satır yok) sayılır', $yaz([]) === 'sayildi' && $sahte->calisti === 1);
    $sahte->satir = null;
    $sahte->sorgular = [];
    check('yazım: okuma boş dönerse sıfır sayılır', $P::sayYaz($sahte, 'numistr_app_tiklama', '2026-12-04', 'x', 'google', 'en') === 'sayildi'
        && strpos($sahte->sorgular[1], "VALUES ('2026-12-04', 'x', 'google', 'en', 1)") !== false);
    check('yazım: ayrı etiket tavanında yeni etiket diger satırına gider', $yaz([100, $P::SAY_ETIKET_TAVAN, 0], 'yepyeni-etiket') === 'sayildi'
        && strpos($sahte->sorgular[1], "VALUES ('2026-12-04', 'diger', 'apple', 'tr', 1)") !== false);
    check('yazım: tavandayken var olan etiket kendi satırında kalır', $yaz([100, $P::SAY_ETIKET_TAVAN, 3]) === 'sayildi'
        && strpos($sahte->sorgular[1], "'instagram-sosyal-profil'") !== false && strpos($sahte->sorgular[1], "'diger'") === false);
    check('yazım: tavanın bir altında yeni etiket kendi adıyla', $yaz([100, $P::SAY_ETIKET_TAVAN - 1, 0], 'yeni') === 'sayildi' && strpos($sahte->sorgular[1], "'yeni'") !== false);
    check('yazım: günlük toplam tavanında sayılmaz (ekleme yok)', $yaz([$P::SAY_GUN_TAVAN, 3, 1]) === 'tavan' && count($sahte->sorgular) === 1 && $sahte->calisti === 0);
    check('yazım: tavanlar', $P::SAY_ETIKET_TAVAN === 60 && $P::SAY_GUN_TAVAN === 5000 && $P::SAY_TABLO === 'numistr_app_tiklama' && $P::SAY_DIGER === 'diger');

    // sayfa: bildirim betiği
    $sh = $P::sayfa('tr', 'GTM-TRH8ZR6M', $ktr, $onay, ['u' => '/tr/app/say', 'e' => 'instagram-sosyal-profil']);
    check('sayfa: sayaç ucu ve etiket betikte', strpos($sh, 'var S="/tr/app/say",E="instagram-sosyal-profil";') !== false);
    check('sayfa: bildirim yalnız mağaza ve etiket gönderir (sendBeacon; yoksa çerezsiz fetch)', strpos($sh, 'var d=new URLSearchParams();d.append("m",m);d.append("e",E);') !== false
        && strpos($sh, 'if(navigator.sendBeacon){navigator.sendBeacon(S,d);}else{fetch(S,{method:"POST",body:d,keepalive:true,credentials:"omit"});}') !== false);
    check('sayfa: bildirim yönlendirmeden hemen önce, tek sefer', strpos($sh, 'function git(){if(gitti)return;gitti=true;say(store);location.replace(U[store]);}') !== false);
    check('sayfa: masaüstünde rozet tıklaması sayılır', strpos($sh, 'var a=document.querySelector(".rozet a."+c);if(a){a.addEventListener("click",function(){say(m);});}') !== false
        && strpos($sh, '[["a","apple"],["g","google"]]') !== false);
    check('sayfa: bildirim hatası yönlendirmeyi engellemez (try / catch)', strpos($sh, 'function say(m){if(!S)return;try{') !== false && strpos($sh, '}catch(e){}}') !== false);
    check('sayfa: analitik onayı yokken de sayılır (bildirim git() içinde)', strpos($sh, 'if(!window.__nczAnalitik){git();return;}') !== false
        && strpos($sh, 'say(store);location.replace') < strpos($sh, 'if(!window.__nczAnalitik){git();return;}'));
    $ss = $P::sayfa('en', 'GTM-TRH8ZR6M', $ken, $onay);
    check('sayfa: sayım kapalıyken uç yok (S=null), sayfa aynı çalışır', strpos($ss, 'var S=null,E="";') !== false && strpos($ss, 'location.replace(U[store])') !== false);
    check('sayfa: etiket betiğe güvenli gömülür', strpos($P::sayfa('tr', 'GTM-TRH8ZR6M', $ktr, $onay, ['u' => '/tr/app/say', 'e' => '</script><b>']), '</script><b>') === false);

    echo "\n$gecti passed, $kaldi failed\n";
    exit($kaldi > 0 ? 1 : 0);
}
