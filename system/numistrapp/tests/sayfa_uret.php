<?php
/**
 * plg_system_numistrapp — betik sınaması için sayfa üretir (numistrapp_js_test.js çağırır): JSON olarak üç sayfa.
 *   php plugins/system/numistrapp/tests/sayfa_uret.php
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

    $P     = 'PlgSystemNumistrapp';
    $sorgu = ['utm_source' => 'instagram', 'utm_medium' => 'social', 'utm_campaign' => 'sosyal-profil', 'utm_content' => 'bio'];
    $adres = $P::magazaAdresleri('tr', $sorgu, '123456789');
    $onay  = ['c' => 'numistr_cerez_tercihi', 'v' => 'sinama'];
    $say   = ['u' => '/tr/app/say', 'e' => $P::appleCt($sorgu)];

    echo json_encode([
        'adres'    => $adres,
        'onayli'   => $P::sayfa('tr', 'GTM-TRH8ZR6M', $adres, $onay, $say),      // çerez eklentisi açık (canlıdaki kip)
        'onaysiz'  => $P::sayfa('tr', 'GTM-TRH8ZR6M', $adres, null, $say),       // çerez eklentisi kapalı
        'sayimsiz' => $P::sayfa('tr', 'GTM-TRH8ZR6M', $adres, $onay, null),      // sayaç ayarı kapalı
        'acilis_betik' => $P::acilisBetik(),                                     // 1.4.0: UTM'li açılış betiği (etiketsiz)
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}
