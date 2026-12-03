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

    echo "\n$gecti passed, $kaldi failed\n";
    exit($kaldi > 0 ? 1 : 0);
}
