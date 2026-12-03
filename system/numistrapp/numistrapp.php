<?php
/**
 * @package     NumisTR App Link
 * @subpackage  plg_system_numistrapp
 * @version     1.2.0
 * @copyright   Copyright (C) 2026 NumisTR. All rights reserved.
 * @license     GNU General Public License version 2 or later
 *
 * Prime NT-261112-023202th — reklam ve paylaşımlar için tek uygulama bağlantısı:
 *   https://www.numistr.org/tr/app  ·  https://www.numistr.org/en/app
 * iPhone/iPad → App Store, Android → Google Play, masaüstü/bilinmeyen → iki rozetli sayfa (yönlendirme yok).
 *
 * Ölçüm şartı: yönlendirme sunucuda (301/302) DEĞİL, istemcide. Sayfa sitedeki GTM kapsayıcısını aynen
 * yükler, GA4 hedefi (google_tag_manager["G-…"]) hazır olunca — en çok 1,2 sn bekleyerek — olayı
 * `gtag('event','app_store_redirect',{store, lang, event_callback, event_timeout:800})` ile kendisi gönderir ve GA4
 * isteği gidince (event_callback) ya da en geç 2,1 sn sonra mağazaya gider. Gelen adresteki utm_*
 * parametreleri sayfa adresinde kalır (GA4 page_view okur); Google Play bağlantısına ayrıca `referrer`
 * olarak eklenir (Play Install Referrer → uygulamadaki Firebase kurulum kaynağı).
 * Sayfa noindex (meta + X-Robots-Tag). GTM / GA4 / Ads ayarları Prime'da.
 *
 * Joomla yönlendiricisine hiç girmez: onAfterInitialise'da yol eşleşirse sayfayı basıp uygulamayı kapatır.
 *
 * 1.1.0 (Prime NT-261117-013541j9 + EK -014937av, çerez onayı): "Sistem - NumisTR Çerez Onayı" eklentisi açıksa
 * sayfa pencere göstermez, tercih çerezini (numistr_cerez_tercihi) tarayıcıda okur. Geçerli tercihte analitik ya da
 * pazarlama onaylıysa consent default + update ile GTM yüklenir. Olay YALNIZ analitik onayı varsa gönderilir
 * (`__nczAnalitik`); tercih yoksa, eskiyse, reddedilmişse ya da yalnız pazarlama onaylıysa olay gitmez ve
 * yönlendirme beklemeden yapılır. Çerez eklentisi kapalıysa GTM şablondaki gibi yüklenir, olay ve 2 sn yedek aynı.
 *
 * Prime Y4 (NT-261118-110022oc, kullanıcı onayı 18.11): eski `dataLayer.push({event, eventCallback, eventTimeout:800})`
 * yolu kalktı. Olaya bağlı GTM etiketi olmadığı için GTM eventCallback'i hemen çağırıyordu; mobilde yönlendirme
 * anında gtag/js beklemedeydi ve GA4'e hiç istek gitmiyordu (Prime öykünme ölçümü 17.11).
 *
 * 1.2.0 (Prime NT-261204-004911e1): App Store bağlantısına kampanya parametreleri — `pt` (sağlayıcı kimliği; eklenti ayarı
 * `apple_pt`), `ct` (kampanya etiketi) ve `mt=8`. App Store Connect › App Analytics kurulumu `ct` ile kampanyaya bağlar; çerez
 * onayından bağımsızdır (sitede bir şey saklanmaz, etiket yalnız mağaza adresinde taşınır).
 *   ct = utm_source + "-" + utm_campaign (kampanya yoksa yalnız kaynak); utm_source yoksa sabit `web-app-sayfasi`.
 *   Yalnız [a-z0-9-] kalır (Türkçe harfler ASCII karşılığına, boşluk _ . + / tireye), en çok 30 karakter. Apple'ın güncel
 *   belgesi 30 diyor (App Store Connect Analytics Help › Acquisition › Campaign links, 4 Ara 2026'da okundu); görevdeki 40 eski sınır.
 *   Apple bir kampanyanın sayılarını o etiketten en az 5 ilk indirme birikince gösterir: az sayıda, kaba etiket daha çabuk görünür.
 * `apple_pt` boş ya da rakam değilse App Store bağlantısına hiçbir şey eklenmez (uydurma kimlik yazılmaz). Play bağlantısı aynı.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;

class PlgSystemNumistrapp extends CMSPlugin
{
    /** @var \Joomla\CMS\Application\CMSApplication */
    protected $app;

    protected $autoloadLanguage = true;

    public const GTM_VARSAYILAN = 'GTM-TRH8ZR6M';
    public const ONAY_CEREZI    = 'numistr_cerez_tercihi';
    /** UTM'siz gelişte App Store kampanya etiketi (ct). Alt bilgi ve hesap sayfasındaki sabit bağlantıların etiketleri runbook'ta. */
    public const APPLE_CT_VARSAYILAN = 'web-app-sayfasi';
    /** Apple'ın kampanya etiketi (ct) sınırı: 30 karakter (güncel yardım sayfası; eski belgelerde 40). */
    public const APPLE_CT_UZUNLUK    = 30;

    public function onAfterInitialise()
    {
        if (!$this->app->isClient('site')) {
            return;
        }

        $uri  = Uri::getInstance();
        $dil  = self::eslesme($uri->getPath());

        if ($dil === null) {
            return;
        }

        $gtm  = (string) $this->params->get('gtm_id', self::GTM_VARSAYILAN);
        $onay = PluginHelper::isEnabled('system', 'numistrconsent')
            ? self::onayAyari(JPATH_ROOT . '/media/plg_system_numistrconsent/metinler.json')
            : null;
        $html = self::sayfa($dil, $gtm, self::magazaAdresleri($dil, $uri->getQuery(true), (string) $this->params->get('apple_pt', '')), $onay);

        $this->app->setHeader('Content-Type', 'text/html; charset=utf-8', true);
        $this->app->setHeader('X-Robots-Tag', 'noindex, nofollow', true);
        $this->app->setHeader('Cache-Control', 'public, max-age=600', true);
        $this->app->sendHeaders();
        echo $html;
        $this->app->close();
    }

    /**
     * Çerez eklentisinin metin sürümü (metinler.json `surum`; okunamazsa çerez eklentisiyle aynı 'yedek').
     *
     * @return array{c:string, v:string}
     */
    public static function onayAyari($metinYolu)
    {
        $veri  = is_file($metinYolu) ? json_decode((string) file_get_contents($metinYolu), true) : null;
        $surum = is_array($veri) && !empty($veri['surum']) && is_string($veri['surum']) ? $veri['surum'] : 'yedek';

        return ['c' => self::ONAY_CEREZI, 'v' => $surum];
    }

    /**
     * @return string|null  'tr' | 'en' | null (bu eklentinin adresi değil)
     */
    public static function eslesme($path)
    {
        if (preg_match('~^/(tr|en)/app/?$~', (string) $path, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * Mağaza adresleri. utm_* (ve gclid) Google Play'e `referrer` olarak geçer; değerler süzülür.
     * App Store adresine, sağlayıcı kimliği ($applePt) geçerliyse `pt` + `ct` + `mt=8` eklenir (1.2.0).
     *
     * @return array{apple:string, google:string}
     */
    public static function magazaAdresleri($dil, array $query, $applePt = '')
    {
        $apple = $dil === 'tr'
            ? 'https://apps.apple.com/tr/app/anatolian-coins/id6810686285?l=tr'
            : 'https://apps.apple.com/us/app/anatolian-coins/id6810686285';
        $apple = self::appleKampanya($apple, $applePt, self::appleCt($query));
        $google = 'https://play.google.com/store/apps/details?id=com.anatoliancoins.app&hl=' . ($dil === 'tr' ? 'tr' : 'en');

        $ref = self::playReferrer($query);

        if ($ref !== '') {
            $google .= '&referrer=' . rawurlencode($ref);
        }

        return ['apple' => $apple, 'google' => $google];
    }

    /**
     * App Store kampanya bağlantısı: adrese `pt=<sağlayıcı kimliği>&ct=<etiket>&mt=8` ekler.
     * Sağlayıcı kimliği yalnız rakamdır (App Store Connect › App Analytics › Edinme › Kampanyalar); geçersizse adres değişmez.
     */
    public static function appleKampanya($adres, $pt, $ct)
    {
        $adres = (string) $adres;
        $pt    = is_scalar($pt) ? trim((string) $pt) : '';

        if (preg_match('~^[0-9]{3,15}$~', $pt) !== 1) {
            return $adres;
        }

        $ct = self::ctParca($ct);
        $ct = rtrim(substr($ct !== '' ? $ct : self::APPLE_CT_VARSAYILAN, 0, self::APPLE_CT_UZUNLUK), '-');

        return $adres . (strpos($adres, '?') === false ? '?' : '&') . 'pt=' . $pt . '&ct=' . $ct . '&mt=8';
    }

    /**
     * Kampanya etiketi (ct): utm_source + "-" + utm_campaign; kampanya yoksa yalnız kaynak; kaynak yoksa $varsayilan.
     * Sonuç yalnız [a-z0-9-] içerir ve en çok 30 karakterdir (APPLE_CT_UZUNLUK).
     */
    public static function appleCt(array $query, $varsayilan = self::APPLE_CT_VARSAYILAN)
    {
        $kaynak = self::ctParca($query['utm_source'] ?? null);

        if ($kaynak === '') {
            return (string) $varsayilan;
        }

        $kampanya = self::ctParca($query['utm_campaign'] ?? null);
        $ct       = $kampanya === '' ? $kaynak : $kaynak . '-' . $kampanya;

        return rtrim(substr($ct, 0, self::APPLE_CT_UZUNLUK), '-');
    }

    /** Etiket parçası: küçük harf, Türkçe harfler ASCII karşılığına, boşluk _ . + / tireye; kalan her şey atılır. */
    public static function ctParca($deger)
    {
        if (!is_string($deger)) {
            return '';
        }

        $d = strtr($deger, [
            'ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g', 'ı' => 'i', 'İ' => 'i',
            'ö' => 'o', 'Ö' => 'o', 'ş' => 's', 'Ş' => 's', 'ü' => 'u', 'Ü' => 'u',
        ]);
        $d = strtolower($d);
        $d = (string) preg_replace('~[\s_.+/]+~', '-', $d);
        $d = (string) preg_replace('~[^a-z0-9-]~', '', $d);
        $d = (string) preg_replace('~-{2,}~', '-', $d);

        return trim($d, '-');
    }

    public static function playReferrer(array $query)
    {
        $izinli = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid'];
        $parca  = [];

        foreach ($izinli as $ad) {
            if (!isset($query[$ad]) || !is_string($query[$ad])) {
                continue;
            }

            $deger = preg_replace('~[^A-Za-z0-9._\-]~', '', $query[$ad]);
            $deger = substr((string) $deger, 0, 100);

            if ($deger !== '') {
                $parca[] = $ad . '=' . $deger;
            }
        }

        return implode('&', $parca);
    }

    /** Sayfa metinleri (iki dil; sayfa Joomla dil yüklemesinden önce basılır). */
    public static function metinler($dil)
    {
        if ($dil === 'tr') {
            return [
                'title'    => 'Anatolian Coins — uygulamayı indirin',
                'tagline'  => 'Antik Anadolu sikkeleri için tanıma ve katalog uygulaması.',
                'redirect' => 'Uygulama mağazasına yönlendiriliyorsunuz…',
                'choose'   => 'Telefonunuza göre mağazayı seçin:',
                'apple'    => 'App Store\'dan indirin',
                'google'   => 'Google Play\'den alın',
                'site'     => 'numistr.org\'a dön',
                'home'     => '/tr/',
                'apple_badge'  => 'https://toolbox.marketingtools.apple.com/api/v2/badges/download-on-the-app-store/black/tr-tr',
                'google_badge' => 'https://play.google.com/intl/en_us/badges/static/images/badges/tr_badge_web_generic.png',
            ];
        }

        return [
            'title'    => 'Anatolian Coins — get the app',
            'tagline'  => 'Recognition and catalogue app for ancient Anatolian coins.',
            'redirect' => 'Taking you to the app store…',
            'choose'   => 'Choose the store for your phone:',
            'apple'    => 'Download on the App Store',
            'google'   => 'Get it on Google Play',
            'site'     => 'Back to numistr.org',
            'home'     => '/en/',
            'apple_badge'  => 'https://toolbox.marketingtools.apple.com/api/v2/badges/download-on-the-app-store/black/en-us',
            'google_badge' => 'https://play.google.com/intl/en_us/badges/static/images/badges/en_badge_web_generic.png',
        ];
    }

    /**
     * @param array{apple:string, google:string} $adres
     * @param array{c:string, v:string}|null    $onay  çerez eklentisi açıksa onay ayarı, kapalıysa null (1.0.0 davranışı)
     */
    public static function sayfa($dil, $gtmId, array $adres, $onay = null)
    {
        $t   = self::metinler($dil);
        $h   = static function ($s) {
            return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        };
        $jsf = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES;

        $gtm = '';
        $gtmGecerli = preg_match('~^GTM-[A-Z0-9]+$~', (string) $gtmId) === 1;

        if ($gtmGecerli && $onay === null) {
            // Sitedeki GTM parçasıyla aynı (şablondaki <head> kodu).
            $gtm = "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});"
                . "var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;"
                . "j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})"
                . "(window,document,'script','dataLayer'," . json_encode($gtmId, $jsf) . ");</script>";
        }

        $js = '(function(){'
            . 'var L=' . json_encode($dil, $jsf) . ',U=' . json_encode($adres, $jsf) . ';'
            . 'var ua=navigator.userAgent||"";'
            . 'var ios=/iPhone|iPad|iPod/i.test(ua)||(navigator.platform==="MacIntel"&&navigator.maxTouchPoints>1);'
            . 'var android=/Android/i.test(ua);'
            . 'var store=ios?"apple":(android?"google":null);'
            . 'if(!store)return;'
            . 'document.documentElement.className+=" yonlendir";'
            . 'var gitti=false;function git(){if(gitti)return;gitti=true;location.replace(U[store]);}'
            . ($onay === null ? '' : 'if(!window.__nczAnalitik){git();return;}')
            . 'window.dataLayer=window.dataLayer||[];'
            . 'var g=window.gtag||function(){window.dataLayer.push(arguments);};'
            // GA4 hedefi (google_tag_manager["G-…"]) kurulmadan gönderilen olayı GTM teslim etmeden geri çağırıyor
            // (e2e 18.11: yönlendirme 172 ms, olay hiç gitmedi). Hedef hazır olunca gönder; en çok 1,2 sn bekle.
            . 'var t0=Date.now();(function bekle(){if(gitti)return;var m=window.google_tag_manager||{};'
            . 'var hedef=Object.keys(m).filter(function(k){return k.indexOf("G-")===0;})[0];'
            . 'if(hedef){g("event","app_store_redirect",{send_to:hedef,store:store,lang:L,event_callback:git,event_timeout:800});return;}'
            . 'if(Date.now()-t0<1200){setTimeout(bekle,50);}else{git();}})();'
            . 'setTimeout(git,2100);'
            . '})();';

        if ($onay !== null) {
            // Çerez onayı (BASIC): GTM yalnız geçerli tercihte analitik ya da pazarlama onaylıysa yüklenir.
            $ayar = json_encode(['c' => (string) $onay['c'], 'v' => (string) $onay['v'], 'g' => $gtmGecerli ? (string) $gtmId : ''], $jsf);
            $gtm  = '<script>(function(w,d){var A=' . $ayar . ',t=null;'
                . 'try{var m=d.cookie.match(new RegExp("(?:^|;\\\\s*)"+A.c+"=([^;]*)"));'
                . 'if(m){t=JSON.parse(decodeURIComponent(m[1]));if(!t||t.v!==A.v){t=null;}}}catch(e){t=null;}'
                . 'w.__nczAnalitik=!!(t&&t.a&&A.g);w.__nczOnay=!!(t&&(t.a||t.p)&&A.g);if(!w.__nczOnay){return;}'
                . 'w.dataLayer=w.dataLayer||[];w.gtag=w.gtag||function(){w.dataLayer.push(arguments);};var g=w.gtag;'
                . 'g("consent","default",{ad_storage:"denied",ad_user_data:"denied",ad_personalization:"denied",analytics_storage:"denied",wait_for_update:500});'
                . 'g("set","ads_data_redaction",true);g("set","url_passthrough",false);'
                . 'g("consent","update",{analytics_storage:t.a?"granted":"denied",ad_storage:t.p?"granted":"denied",ad_user_data:t.p?"granted":"denied",ad_personalization:"denied"});'
                . 'w.dataLayer.push({"gtm.start":new Date().getTime(),event:"gtm.js"});'
                . 'var j=d.createElement("script");j.async=true;j.src="https://www.googletagmanager.com/gtm.js?id="+encodeURIComponent(A.g);'
                . '(d.head||d.documentElement).appendChild(j);'
                . '})(window,document);</script>';
        }

        return '<!DOCTYPE html>' . "\n"
            . '<html lang="' . $h($dil) . '"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<meta name="robots" content="noindex, nofollow">'
            . '<title>' . $h($t['title']) . '</title>'
            . $gtm
            . '<style>'
            . ':root{--bg:#faf7f0;--fg:#2b2418;--muted:#6b5f4b;--gold:#8b6914}'
            . '@media (prefers-color-scheme:dark){:root{--bg:#1c1a16;--fg:#f3ecdc;--muted:#b9ad94;--gold:#c9a24a}}'
            . 'html,body{margin:0;background:var(--bg);color:var(--fg);font:16px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif}'
            . 'main{max-width:480px;margin:0 auto;padding:48px 16px;text-align:center}'
            . 'h1{font-size:1.6rem;margin:0 0 8px;color:var(--gold)}p{margin:0 0 20px;color:var(--muted)}'
            . '.rozet{display:flex;flex-wrap:wrap;gap:12px;justify-content:center;align-items:center;margin:8px 0 28px}'
            . '.rozet img{height:48px;width:auto;display:block}.rozet a.g img{height:70px;margin:-11px 0}'
            . '.yon{display:none;font-weight:600;color:var(--fg)}.yonlendir .yon{display:block}.yonlendir .sec{display:none}'
            . 'a.site{color:var(--gold)}'
            . '</style>'
            . '</head><body><main>'
            . '<h1>Anatolian Coins</h1>'
            . '<p>' . $h($t['tagline']) . '</p>'
            . '<p class="yon">' . $h($t['redirect']) . '</p>'
            . '<p class="sec">' . $h($t['choose']) . '</p>'
            . '<div class="rozet">'
            . '<a class="a" href="' . $h($adres['apple']) . '"><img src="' . $h($t['apple_badge']) . '" alt="' . $h($t['apple']) . '"></a>'
            . '<a class="g" href="' . $h($adres['google']) . '"><img src="' . $h($t['google_badge']) . '" alt="' . $h($t['google']) . '"></a>'
            . '</div>'
            . '<a class="site" href="' . $h($t['home']) . '">' . $h($t['site']) . '</a>'
            . '</main><script>' . $js . '</script></body></html>';
    }
}
