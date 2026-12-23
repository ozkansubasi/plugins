<?php
/**
 * @package     NumisTR App Link
 * @subpackage  plg_system_numistrapp
 * @version     1.4.0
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
 *
 * 1.3.0 (kullanıcı kararı 4 Ara 2026): çerezsiz mağaza geçişi sayacı. Sayfadaki betik mağazaya gitmeden hemen önce (telefonda
 * kendiliğinden yönlendirme, masaüstünde rozete tıklama) `POST /tr/app/say` (ya da /en/app/say) ucuna bildirim yollar
 * (`navigator.sendBeacon`; yönlendirmeyi bekletmez). Uç yalnız günlük toplam tutar: gün, etiket (App Store `ct` değeriyle aynı),
 * mağaza, dil, adet → tablo `numistr_app_tiklama`. IP, çerez, kimlik, tarayıcı bilgisi ve saat SAKLANMAZ; istekteki çerezler
 * okunmaz, yanıtla çerez gönderilmez. Çerez onayından bağımsızdır (GA4 olayı onay ister, bu sayaç istemez).
 * Korumalar: yalnız aynı siteden gelen POST; bilinen bot tarayıcı adları sayılmaz (okunur, saklanmaz); günde en çok
 * SAY_ETIKET_TAVAN ayrı etiket (fazlası `diger` satırına) ve SAY_GUN_TAVAN geçiş. Kararlı biri sayıyı şişirebilir: IP tutmadan
 * tam engellenemez; sayaç iç göstergedir. Hata sayfayı ve yönlendirmeyi asla bozmaz. Ayar `tiklama_say` (0 = kapalı).
 * Rapor: NumisTR `scripts/sunucu/app_tiklama_rapor.php`.
 *
 * 1.4.0 (Prime NT-261207-014055r5, 7 Ara 2026): UTM'li açılış sayacı. Sitenin HER sayfasına (uygulama sayfası dahil) küçük bir
 * betik eklenir; adreste utm_source / utm_medium / utm_campaign varsa `POST /tr/app/acilis` (ya da /en/app/acilis) ucuna bildirim
 * yollar (`navigator.sendBeacon`). Uç yalnız günlük toplam tutar: gün, utm_source, utm_medium, utm_campaign, dil, sayfa türü, adet
 * → tablo `numistr_utm_acilis`. IP, çerez, kimlik, tarayıcı bilgisi ve saat SAKLANMAZ. Çerez onayından bağımsızdır: GA4 çerez
 * onayı yüzünden web ziyaretçilerinin bir bölümünü görmüyor (Prime ölçümü, 1–4 Ara: 65 organik tıklamaya 17 oturum).
 * Neden betik (sunucuda sayım değil): betik çalıştırmayan botlar ve bağlantı önizlemeleri kendiliğinden dışarıda kalır; sayfa
 * önbellekten gelse de betik tarayıcıda çalışır. Ek ayıklama: bilinen bot tarayıcı adları (okunur, saklanmaz), otomasyonla
 * sürülen tarayıcı (`navigator.webdriver`), sayfa yenileme ve geri / ileri gezinme sayılmaz; ön işleme (prerender) bitene dek beklenir.
 * Değerler temizlenir ([a-z0-9_-]; kaynak ve ortam 30, kampanya 40 karakter). Sayfa türü sunucuda adresten bulunur: ana, yerlesim,
 * sikke, blog, app, diger (makale kimliği ya da menü yolu → kategori kökü; kökler site haritası üreticisiyle aynı).
 * Korumalar: yalnız aynı siteden gelen POST; günde en çok ACILIS_BILESIM_TAVAN ayrı (kaynak, ortam, kampanya), fazlası `diger`
 * kaynağına; günde en çok ACILIS_GUN_TAVAN açılış. Hata sayfayı asla bozmaz. Ayar `acilis_say` (0 = kapalı).
 * Deneme satırları `utm_source = deneme` ile ayrılır (rapor varsayılan olarak göstermez).
 *
 * 1.5.0 (Prime NT-261216-012428qe, 23 Ara 2026): açılış sayacı `utm_content` değerini de saklar (paylaşımlarda video kimliği).
 * Kural sıkıdır: yalnız [a-z0-9-], en çok ACILIS_ICERIK_UZUNLUK karakter; uymayan değer düzeltilmez, `diger` yazılır; yoksa boş.
 * Tek başına utm_content sayım başlatmaz. Kaynak / ortam / kampanya tavanı (ACILIS_BILESIM_TAVAN) içerikten etkilenmez; içerikli
 * bileşimlerin ayrı tavanı ACILIS_ICERIK_TAVAN'dır: dolunca yalnız içerik `diger` olur, kaynak ve kampanya korunur.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;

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
    /** Mağaza geçişi sayacı (1.3.0): tablo; günde en çok ayrı etiket (fazlası SAY_DIGER) ve en çok geçiş; gün sınırının saat dilimi. */
    public const SAY_TABLO        = 'numistr_app_tiklama';
    public const SAY_ETIKET_TAVAN = 60;
    public const SAY_GUN_TAVAN    = 5000;
    public const SAY_DIGER        = 'diger';
    public const SAY_SAAT_DILIMI  = 'Europe/Istanbul';
    /** UTM'li açılış sayacı (1.4.0): tablo; günde en çok ayrı (kaynak, ortam, kampanya) bileşimi ve en çok açılış. */
    public const ACILIS_TABLO         = 'numistr_utm_acilis';
    public const ACILIS_BILESIM_TAVAN = 200;
    public const ACILIS_GUN_TAVAN     = 20000;
    public const ACILIS_DIGER         = 'diger';
    /** Alan uzunlukları: utm_source, utm_medium, utm_campaign. */
    public const ACILIS_UZUNLUK       = ['s' => 30, 'm' => 30, 'c' => 40];
    /** utm_content (1.5.0): en çok uzunluk; günde en çok ayrı (kaynak, ortam, kampanya, içerik) bileşimi. */
    public const ACILIS_ICERIK_UZUNLUK = 64;
    public const ACILIS_ICERIK_TAVAN   = 1000;
    public const ACILIS_TURLER        = ['ana', 'yerlesim', 'sikke', 'blog', 'app', 'diger'];
    /** Bölümlerin kök kategorileri; site haritası üreticisiyle aynı (NumisTR scripts/sunucu/site_haritasi.php KOK_BOLUM). */
    public const ACILIS_KOK           = [16 => 'sikke', 47 => 'sikke', 70 => 'yerlesim', 71 => 'yerlesim', 8 => 'blog', 106 => 'blog'];
    /** Bölüm giriş sayfaları tek başına makaledir (kategoriye bağlı değil): yolun ilk parçası → tür. */
    public const ACILIS_GIRIS         = [
        'anatolian-coins' => 'sikke', 'ancient-settlements' => 'yerlesim', 'antik-yerlesimler' => 'yerlesim', 'blog' => 'blog',
    ];

    public function onAfterInitialise()
    {
        if (!$this->app->isClient('site')) {
            return;
        }

        $uri    = Uri::getInstance();
        $sayDil = self::sayEslesme($uri->getPath());

        if ($sayDil !== null) {
            $this->sayYanit($sayDil, (string) $uri->getHost());

            return;
        }

        $acilisDil = self::acilisEslesme($uri->getPath());

        if ($acilisDil !== null) {
            $this->acilisYanit($acilisDil, (string) $uri->getHost());

            return;
        }

        $dil  = self::eslesme($uri->getPath());

        if ($dil === null) {
            return;
        }

        $gtm  = (string) $this->params->get('gtm_id', self::GTM_VARSAYILAN);
        $onay = PluginHelper::isEnabled('system', 'numistrconsent')
            ? self::onayAyari(JPATH_ROOT . '/media/plg_system_numistrconsent/metinler.json')
            : null;
        $sorgu = $uri->getQuery(true);
        $say   = (int) $this->params->get('tiklama_say', 1) === 1
            ? ['u' => '/' . $dil . '/app/say', 'e' => self::appleCt($sorgu)]
            : null;
        $html = self::sayfa($dil, $gtm, self::magazaAdresleri($dil, $sorgu, (string) $this->params->get('apple_pt', '')), $onay, $say,
            (int) $this->params->get('acilis_say', 1) === 1);

        $this->app->setHeader('Content-Type', 'text/html; charset=utf-8', true);
        $this->app->setHeader('X-Robots-Tag', 'noindex, nofollow', true);
        $this->app->setHeader('Cache-Control', 'public, max-age=600', true);
        $this->app->sendHeaders();
        echo $html;
        $this->app->close();
    }

    /**
     * 1.4.0 — sitenin her HTML sayfasına UTM'li açılış betiğini ekler (uygulama sayfası kendi betiğini basar).
     * Betik her sayfada aynıdır (dil ve adres tarayıcıda okunur): sayfa önbelleğiyle uyumludur. Hata sayfayı bozmaz.
     */
    public function onBeforeCompileHead()
    {
        try {
            if (!$this->app->isClient('site') || (int) $this->params->get('acilis_say', 1) !== 1) {
                return;
            }

            $doc = $this->app->getDocument();

            if ($doc && $doc->getType() === 'html') {
                $doc->addCustomTag('<script>' . self::acilisBetik() . '</script>');
            }
        } catch (\Throwable $e) {
            // bilerek boş
        }
    }

    /**
     * Açılış ucu: geçerli bildirimi sayar, her durumda gövdesiz yanıt verir (204; POST değilse 405). Hata yutulur.
     */
    private function acilisYanit($dil, $host)
    {
        $durum = 204;

        try {
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
                $durum = 405;
            } elseif ((int) $this->params->get('acilis_say', 1) === 1) {
                $girdi = self::acilisIstek($_SERVER, $_POST, $host);

                if ($girdi !== null) {
                    $db = Factory::getContainer()->get(DatabaseInterface::class);
                    self::acilisYaz($db, self::ACILIS_TABLO, self::sayGun(), $girdi['s'], $girdi['m'], $girdi['c'], $dil, self::sayfaTuru($db, $dil, $girdi['p']), $girdi['n']);
                }
            }
        } catch (\Throwable $e) {
            // bilerek boş: sayım yapılamadıysa açılış sayılmaz, kullanıcı etkilenmez
        }

        $this->govdesizYanit($durum);
    }

    /** Sayaç uçlarının ortak yanıtı: gövde yok, önbellek yok, çerez yok. */
    private function govdesizYanit($durum)
    {
        $this->app->setHeader('Status', (string) $durum, true);

        if ($durum === 405) {
            $this->app->setHeader('Allow', 'POST', true);
        }

        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->setHeader('X-Robots-Tag', 'noindex, nofollow', true);
        $this->app->sendHeaders();
        header_remove('Set-Cookie');                    // Joomla oturum çerezi bu yanıtla gitmesin: sayaç çerez kullanmaz
        $this->app->close();
    }

    /**
     * @return string|null  'tr' | 'en' | null (açılış ucu değil)
     */
    public static function acilisEslesme($path)
    {
        if (preg_match('~^/(tr|en)/app/acilis/?$~', (string) $path, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * UTM değeri: küçük harf, Türkçe harfler ASCII karşılığına, boşluk . + / tireye; yalnız [a-z0-9_-] kalır
     * (alt çizgi korunur: `paid_social`); baştaki ve sondaki tire / alt çizgi atılır; $uzunluk karakterde kırpılır.
     */
    public static function utmParca($deger, $uzunluk)
    {
        if (!is_string($deger)) {
            return '';
        }

        $d = strtr(substr($deger, 0, 400), [
            'ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g', 'ı' => 'i', 'İ' => 'i',
            'ö' => 'o', 'Ö' => 'o', 'ş' => 's', 'Ş' => 's', 'ü' => 'u', 'Ü' => 'u',
        ]);
        $d = strtolower($d);
        $d = (string) preg_replace('~[\s.+/]+~', '-', $d);
        $d = (string) preg_replace('~[^a-z0-9_-]~', '', $d);
        $d = (string) preg_replace('~-{2,}~', '-', $d);
        $d = trim($d, '-_');

        return rtrim(substr($d, 0, max(1, (int) $uzunluk)), '-_');
    }

    /**
     * utm_content: olduğu gibi kabul edilir ya da ACILIS_DIGER olur (kırpma, küçültme yok: yanlış video kimliği üretmesin). Yoksa ''.
     */
    public static function utmIcerik($deger)
    {
        if ($deger === null || $deger === '') {
            return '';
        }

        return is_string($deger) && preg_match('~^[a-z0-9-]{1,' . self::ACILIS_ICERIK_UZUNLUK . '}$~D', $deger) === 1 ? $deger : self::ACILIS_DIGER;
    }

    /**
     * Açılış bildirimini doğrular. → ['s' => kaynak, 'm' => ortam, 'c' => kampanya, 'n' => içerik, 'p' => sayfa yolu] ya da null (sayılmaz).
     * Üç UTM alanından en az biri dolu olmalı. Tarayıcı adı yalnız bot ayıklaması için okunur, saklanmaz.
     */
    public static function acilisIstek(array $server, array $post, $host)
    {
        if (strtoupper((string) ($server['REQUEST_METHOD'] ?? '')) !== 'POST'
            || !self::ayniKaynak($server, $host)
            || self::botMu($server['HTTP_USER_AGENT'] ?? '')) {
            return null;
        }

        $s = self::utmParca($post['s'] ?? null, self::ACILIS_UZUNLUK['s']);
        $m = self::utmParca($post['m'] ?? null, self::ACILIS_UZUNLUK['m']);
        $c = self::utmParca($post['c'] ?? null, self::ACILIS_UZUNLUK['c']);

        if ($s === '' && $m === '' && $c === '') {
            return null;
        }

        $p = $post['p'] ?? null;

        return ['s' => $s, 'm' => $m, 'c' => $c, 'n' => self::utmIcerik($post['n'] ?? null), 'p' => is_string($p) ? substr($p, 0, 300) : ''];
    }

    /**
     * Sayfa türü: 'ana' | 'yerlesim' | 'sikke' | 'blog' | 'app' | 'diger'. Yol tarayıcıdan gelir (güvenilmez); yalnız bu sabit
     * değerlerden birine çevrilir. Sıra: ana sayfa → uygulama sayfası → makale kimliği (yolun son parçası "123-ad") →
     * menü yolu (en uzun eşleşen) → bölüm giriş sayfaları → diger. $db: Joomla sürücüsü (quote, quoteName, setQuery, loadResult).
     */
    public static function sayfaTuru($db, $dil, $yol)
    {
        $yol = is_string($yol) ? strtok($yol, '?#') : '';

        if (!is_string($yol) || $yol === '' || $yol[0] !== '/' || strlen($yol) > 300 || preg_match('~^[A-Za-z0-9/_.%-]+$~', $yol) !== 1) {
            return 'diger';
        }

        $yol = rtrim($yol, '/');

        if ($yol === '' || $yol === '/tr' || $yol === '/en') {
            return 'ana';
        }

        if (preg_match('~^/(tr|en)/app$~', $yol) === 1) {
            return 'app';
        }

        if (preg_match('~^/(tr|en)/(.+)$~', $yol, $m) !== 1) {
            return 'diger';
        }

        $parcalar = explode('/', $m[2]);
        $son      = end($parcalar);
        $kokler   = implode(',', array_map('intval', array_keys(self::ACILIS_KOK)));
        $kat      = $db->quoteName('#__categories');
        $kokSorgu = static function ($kosul, $ekBirlesim = '') use ($db, $kat, $kokler) {
            $db->setQuery(
                'SELECT p.id FROM ' . $kat . ' AS c ' . $ekBirlesim . ' INNER JOIN ' . $kat . ' AS p ON p.lft <= c.lft AND p.rgt >= c.rgt'
                . ' WHERE ' . $kosul . ' AND p.id IN (' . $kokler . ') LIMIT 1'
            );

            return (int) $db->loadResult();
        };
        $makaleKoku = static function ($id) use ($db, $kokSorgu) {
            return $kokSorgu('a.id = ' . (int) $id, 'INNER JOIN ' . $db->quoteName('#__content') . ' AS a ON a.catid = c.id');
        };
        $tur = static function ($kok) {
            return self::ACILIS_KOK[(int) $kok] ?? null;
        };

        // 1) makale: yolun son parçası "123-ad"
        if (preg_match('~^([0-9]{1,9})-~', (string) $son, $k) === 1) {
            return $tur($makaleKoku((int) $k[1])) ?? 'diger';
        }

        // 2) menü yolu: en uzun eşleşen yayınlanmış site menü öğesi (dil ya da bütün diller)
        $adaylar = [];

        for ($i = count($parcalar); $i >= 1 && count($adaylar) < 6; $i--) {
            $adaylar[] = $db->quote(implode('/', array_slice($parcalar, 0, $i)));
        }

        $db->setQuery(
            'SELECT ' . $db->quoteName('link') . ' FROM ' . $db->quoteName('#__menu') . ' WHERE ' . $db->quoteName('client_id') . ' = 0 AND '
            . $db->quoteName('published') . ' = 1 AND ' . $db->quoteName('language') . ' IN (' . $db->quote('*') . ', '
            . $db->quote($dil === 'tr' ? 'tr-TR' : 'en-GB') . ') AND ' . $db->quoteName('path') . ' IN (' . implode(',', $adaylar) . ')'
            . ' ORDER BY CHAR_LENGTH(' . $db->quoteName('path') . ') DESC LIMIT 1'
        );
        $baglanti = (string) $db->loadResult();

        if ($baglanti !== '' && strpos($baglanti, 'option=com_content') !== false && preg_match('~[?&]id=([0-9]{1,9})~', $baglanti, $k) === 1) {
            $kok = strpos($baglanti, 'view=article') !== false
                ? $makaleKoku((int) $k[1])
                : $kokSorgu('c.id = ' . (int) $k[1] . ' AND c.extension = ' . $db->quote('com_content'));

            if ($tur($kok) !== null) {
                return $tur($kok);
            }
        }

        // 3) bölüm giriş sayfaları (tek başına makale)
        return self::ACILIS_GIRIS[strtolower($parcalar[0])] ?? 'diger';
    }

    /**
     * Günlük açılış sayacını bir artırır. → 'sayildi' | 'tavan' (günlük toplam tavanı doldu, sayılmadı).
     * Günün ayrı (kaynak, ortam, kampanya) bileşimi tavandaysa yeni bileşim ACILIS_DIGER kaynağına (ortam, kampanya ve içerik boş) yazılır.
     * İçerikli bileşim ACILIS_ICERIK_TAVAN'daysa yeni içerik ACILIS_DIGER olur; kaynak, ortam ve kampanya korunur.
     */
    public static function acilisYaz($db, $tablo, $gun, $kaynak, $ortam, $kampanya, $dil, $tur, $icerik = '')
    {
        $tur = in_array($tur, self::ACILIS_TURLER, true) ? $tur : 'diger';
        $dil = $dil === 'tr' ? 'tr' : 'en';
        $t   = $db->quoteName($tablo);
        $q   = static function ($ad) use ($db) {
            return $db->quoteName($ad);
        };
        $ayni = $q('utm_source') . ' = ' . $db->quote($kaynak) . ' AND ' . $q('utm_medium') . ' = ' . $db->quote($ortam)
            . ' AND ' . $q('utm_campaign') . ' = ' . $db->quote($kampanya);
        $db->setQuery(
            'SELECT COALESCE(SUM(' . $q('adet') . '), 0), COUNT(DISTINCT ' . $q('utm_source') . ', ' . $q('utm_medium') . ', ' . $q('utm_campaign') . '), '
            . 'COALESCE(SUM(' . $ayni . '), 0), '
            . 'COUNT(DISTINCT ' . $q('utm_source') . ', ' . $q('utm_medium') . ', ' . $q('utm_campaign') . ', ' . $q('utm_content') . '), '
            . 'COALESCE(SUM(' . $ayni . ' AND ' . $q('utm_content') . ' = ' . $db->quote($icerik) . '), 0) FROM ' . $t . ' WHERE ' . $q('gun') . ' = ' . $db->quote($gun)
        );
        $satir = array_map('intval', array_values((array) $db->loadRow()) + [0, 0, 0, 0, 0]);

        if ($satir[0] >= self::ACILIS_GUN_TAVAN) {
            return 'tavan';
        }

        if ($satir[2] === 0 && $satir[1] >= self::ACILIS_BILESIM_TAVAN) {
            $kaynak   = self::ACILIS_DIGER;
            $ortam    = '';
            $kampanya = '';
            $icerik   = '';
        } elseif ($icerik !== '' && $satir[4] === 0 && $satir[3] >= self::ACILIS_ICERIK_TAVAN) {
            $icerik = self::ACILIS_DIGER;
        }

        $db->setQuery(
            'INSERT INTO ' . $t . ' (' . $q('gun') . ', ' . $q('utm_source') . ', ' . $q('utm_medium') . ', ' . $q('utm_campaign') . ', '
            . $q('utm_content') . ', ' . $q('dil') . ', ' . $q('sayfa_turu') . ', ' . $q('adet') . ') VALUES (' . $db->quote($gun) . ', ' . $db->quote($kaynak) . ', '
            . $db->quote($ortam) . ', ' . $db->quote($kampanya) . ', ' . $db->quote($icerik) . ', ' . $db->quote($dil) . ', ' . $db->quote($tur) . ', 1)'
            . ' ON DUPLICATE KEY UPDATE ' . $q('adet') . ' = ' . $q('adet') . ' + 1'
        );
        $db->execute();

        return 'sayildi';
    }

    /**
     * Sayfaya eklenen açılış betiği (etiketsiz). Adreste utm_source / utm_medium / utm_campaign yoksa hiçbir şey yapmaz.
     * Gönderilen: s, m, c, n (ham UTM değerleri, n = utm_content; sunucu temizler) ve p (sayfa yolu). Çerez, depolama ya da kimlik kullanmaz.
     * Sayılmayanlar: otomasyonla sürülen tarayıcı, sayfa yenileme, geri / ileri gezinme; ön işlemede (prerender) görünene dek bekler.
     */
    public static function acilisBetik()
    {
        return '(function(){try{var w=window,d=document,n=navigator;'
            . 'function gonder(){try{'
            . 'var q=w.location.search||"";if(q.indexOf("utm_")<0)return;'
            . 'if(n.webdriver)return;'
            . 'var g=w.performance&&w.performance.getEntriesByType?w.performance.getEntriesByType("navigation")[0]:null;'
            . 'if(g&&(g.type==="reload"||g.type==="back_forward"))return;'
            . 'var p=new URLSearchParams(q),s=p.get("utm_source")||"",m=p.get("utm_medium")||"",c=p.get("utm_campaign")||"";'
            . 'if(!s&&!m&&!c)return;'
            . 'var b=new URLSearchParams();b.append("s",s.slice(0,120));b.append("m",m.slice(0,120));b.append("c",c.slice(0,120));'
            . 'b.append("n",(p.get("utm_content")||"").slice(0,120));'
            . 'b.append("p",(w.location.pathname||"").slice(0,300));'
            . 'var u="/"+(/^tr/i.test(d.documentElement.lang||"")?"tr":"en")+"/app/acilis";'
            . 'if(n.sendBeacon){n.sendBeacon(u,b);}else{w.fetch(u,{method:"POST",body:b,keepalive:true,credentials:"omit"});}'
            . '}catch(e){}}'
            . 'if(d.prerendering){d.addEventListener("prerenderingchange",gonder,{once:true});}else{gonder();}'
            . '}catch(e){}})();';
    }

    /**
     * Sayaç ucu: geçerli bildirimi sayar, her durumda gövdesiz yanıt verir (204; POST değilse 405). Hata yutulur: sayaç
     * hiçbir koşulda site isteğini bozmaz. Yanıtla çerez gönderilmez.
     */
    private function sayYanit($dil, $host)
    {
        $durum = 204;

        try {
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
                $durum = 405;
            } elseif ((int) $this->params->get('tiklama_say', 1) === 1) {
                $girdi = self::sayIstek($_SERVER, $_POST, $host);

                if ($girdi !== null) {
                    self::sayYaz(Factory::getContainer()->get(DatabaseInterface::class), self::SAY_TABLO, self::sayGun(), $girdi['etiket'], $girdi['magaza'], $dil);
                }
            }
        } catch (\Throwable $e) {
            // bilerek boş: sayım yapılamadıysa geçiş sayılmaz, kullanıcı etkilenmez
        }

        $this->govdesizYanit($durum);
    }

    /**
     * @return string|null  'tr' | 'en' | null (sayaç ucu değil)
     */
    public static function sayEslesme($path)
    {
        if (preg_match('~^/(tr|en)/app/say/?$~', (string) $path, $m)) {
            return $m[1];
        }

        return null;
    }

    /** İstek aynı siteden mi: Sec-Fetch-Site varsa o; yoksa Origin, o da yoksa Referer alan adı. Hiçbiri yoksa hayır. */
    public static function ayniKaynak(array $server, $host)
    {
        $sfs = strtolower(trim((string) ($server['HTTP_SEC_FETCH_SITE'] ?? '')));

        if ($sfs !== '') {
            return $sfs === 'same-origin';
        }

        foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $ad) {
            $deger = trim((string) ($server[$ad] ?? ''));

            if ($deger !== '') {
                $h = parse_url($deger, PHP_URL_HOST);

                return is_string($h) && $h !== '' && strcasecmp($h, (string) $host) === 0;
            }
        }

        return false;
    }

    /** Bilinen otomatik tarayıcı adları (arama motoru, bağlantı önizlemesi, denetim aracı). Değer okunur, saklanmaz. */
    public static function botMu($ua)
    {
        $ua = (string) $ua;

        return $ua === '' || preg_match(
            '~bot|crawl|spider|slurp|facebookexternalhit|meta-external|whatsapp|telegram|slack|discord|preview|curl|wget|python|go-http|'
            . 'headless|lighthouse|pagespeed|gtmetrix|okhttp|scrapy|httpclient|java/|libwww|axios|node-fetch|monitor|uptime|pingdom|'
            . 'google-inspectiontool|google-safety|googleother|mediapartners|feedfetcher|embedly|iframely|vkshare|bytespider|'
            . 'google-adwords|google-ads|adsbot|ptst|ia_archiver|facebookcatalog~i',
            $ua
        ) === 1;
    }

    /**
     * Bildirimi doğrular. → ['magaza' => 'apple'|'google', 'etiket' => string] ya da null (sayılmaz).
     * Etiket App Store `ct` kuralıyla temizlenir ([a-z0-9-], en çok 30 karakter); boşsa sayfanın sabit etiketi.
     */
    public static function sayIstek(array $server, array $post, $host)
    {
        if (strtoupper((string) ($server['REQUEST_METHOD'] ?? '')) !== 'POST'
            || !self::ayniKaynak($server, $host)
            || self::botMu($server['HTTP_USER_AGENT'] ?? '')) {
            return null;
        }

        $magaza = $post['m'] ?? null;

        if ($magaza !== 'apple' && $magaza !== 'google') {
            return null;
        }

        $etiket = self::ctParca($post['e'] ?? null);
        $etiket = rtrim(substr($etiket !== '' ? $etiket : self::APPLE_CT_VARSAYILAN, 0, self::APPLE_CT_UZUNLUK), '-');

        return ['magaza' => $magaza, 'etiket' => $etiket !== '' ? $etiket : self::APPLE_CT_VARSAYILAN];
    }

    /** Sayımın günü (SAY_SAAT_DILIMI): GA4 mülkünün saat dilimiyle aynı gün sınırı. */
    public static function sayGun($simdi = null)
    {
        $dilim = new \DateTimeZone(self::SAY_SAAT_DILIMI);
        $an    = $simdi instanceof \DateTimeInterface
            ? (new \DateTimeImmutable('@' . $simdi->getTimestamp()))->setTimezone($dilim)
            : new \DateTimeImmutable('now', $dilim);

        return $an->format('Y-m-d');
    }

    /**
     * Günlük sayacı bir artırır. → 'sayildi' | 'tavan' (günlük toplam tavanı doldu, sayılmadı).
     * Günün ayrı etiket sayısı tavandaysa yeni etiket SAY_DIGER satırına yazılır (adres çubuğundan gelen etiketler tabloyu
     * şişirmesin). $db: Joomla veritabanı sürücüsü (quote, quoteName, setQuery, loadRow, execute).
     */
    public static function sayYaz($db, $tablo, $gun, $etiket, $magaza, $dil)
    {
        $t = $db->quoteName($tablo);
        $db->setQuery(
            'SELECT COALESCE(SUM(' . $db->quoteName('adet') . '), 0), COUNT(DISTINCT ' . $db->quoteName('etiket') . '), '
            . 'COALESCE(SUM(' . $db->quoteName('etiket') . ' = ' . $db->quote($etiket) . '), 0) FROM ' . $t
            . ' WHERE ' . $db->quoteName('gun') . ' = ' . $db->quote($gun)
        );
        $satir = array_map('intval', array_values((array) $db->loadRow()) + [0, 0, 0]);

        if ($satir[0] >= self::SAY_GUN_TAVAN) {
            return 'tavan';
        }

        if ($satir[2] === 0 && $satir[1] >= self::SAY_ETIKET_TAVAN) {
            $etiket = self::SAY_DIGER;
        }

        $db->setQuery(
            'INSERT INTO ' . $t . ' (' . $db->quoteName('gun') . ', ' . $db->quoteName('etiket') . ', ' . $db->quoteName('magaza') . ', '
            . $db->quoteName('dil') . ', ' . $db->quoteName('adet') . ') VALUES (' . $db->quote($gun) . ', ' . $db->quote($etiket) . ', '
            . $db->quote($magaza) . ', ' . $db->quote($dil) . ', 1) ON DUPLICATE KEY UPDATE ' . $db->quoteName('adet') . ' = '
            . $db->quoteName('adet') . ' + 1'
        );
        $db->execute();

        return 'sayildi';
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
     * @param array{u:string, e:string}|null    $say   mağaza geçişi sayacı: uç yolu ve etiket; null ise sayım yok (1.3.0)
     * @param bool                              $acilis UTM'li açılış betiği eklensin mi (1.4.0)
     */
    public static function sayfa($dil, $gtmId, array $adres, $onay = null, $say = null, $acilis = false)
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
            // 1.3.0 sayaç: mağazaya geçişten hemen önce çerezsiz bildirim (yalnız mağaza + etiket gider). S yoksa sayım kapalı.
            . 'var S=' . json_encode(is_array($say) ? (string) $say['u'] : null, $jsf) . ',E=' . json_encode(is_array($say) ? (string) $say['e'] : '', $jsf) . ';'
            . 'function say(m){if(!S)return;try{var d=new URLSearchParams();d.append("m",m);d.append("e",E);'
            . 'if(navigator.sendBeacon){navigator.sendBeacon(S,d);}else{fetch(S,{method:"POST",body:d,keepalive:true,credentials:"omit"});}}catch(e){}}'
            . '(function(r){for(var i=0;i<r.length;i++){(function(c,m){var a=document.querySelector(".rozet a."+c);'
            . 'if(a){a.addEventListener("click",function(){say(m);});}})(r[i][0],r[i][1]);}})([["a","apple"],["g","google"]]);'
            . 'var ua=navigator.userAgent||"";'
            . 'var ios=/iPhone|iPad|iPod/i.test(ua)||(navigator.platform==="MacIntel"&&navigator.maxTouchPoints>1);'
            . 'var android=/Android/i.test(ua);'
            . 'var store=ios?"apple":(android?"google":null);'
            . 'if(!store)return;'
            . 'document.documentElement.className+=" yonlendir";'
            . 'var gitti=false;function git(){if(gitti)return;gitti=true;say(store);location.replace(U[store]);}'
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
            . '</main>' . ($acilis ? '<script>' . self::acilisBetik() . '</script>' : '') . '<script>' . $js . '</script></body></html>';
    }
}
