<?php
/** Hikâye kartları (1.35.0): saf mantık + sitedeki gerçek veri dosyası. */

require_once $root . '/helpers/StoryHelper.php';

$H = 'NumisTRStories';
$k = function ($yazi, $dil = 'tr', $parca = ['a.', 'b.']) {
    return ['yazi' => $yazi, 'soru' => 's?', 'metin' => implode(' ', $parca), 'variant' => 5, 'gorsel' => [11, 10], 'dil' => $dil,
        'parcalar' => $parca, 'ad' => 'Byzantion', 'yer' => 'Bugünkü İstanbul'];
};

check('dil süzgeci', array_keys($H::dildekiler([1 => $k(7), 2 => $k(8, 'en')], 'en')) === [2]);
check('tek parça metin kart olmaz', $H::dildekiler([1 => $k(7, 'tr', ['a.'])], 'tr') === []);
$eski = $k(7); unset($eski['parcalar']);
check('eski modül kaydı (parcalar yok) düşürmez', $H::dildekiler([1 => $eski], 'tr') === []);

$tz = new DateTimeZone('Europe/Istanbul');
$gun = function ($t) use ($tz) { return new DateTime($t, $tz); };
check('hikâye günü değil → null', $H::gununKenti([1, 2, 3], $gun('2026-12-28')) === null);
check('hikâye yok → null', $H::gununKenti([], $gun('2026-12-30')) === null);
$sira = [];
foreach (['2026-12-30', '2027-01-02', '2027-01-06', '2027-01-09'] as $t) { $sira[] = $H::gununKenti([1, 2, 3], $gun($t)); }
check('art arda hikâye günleri sırayla döner', count(array_unique(array_slice($sira, 0, 3))) === 3 && $sira[3] === $sira[0], json_encode($sira));
check('gün boyu aynı', $H::gununKenti([1, 2, 3], $gun('2026-12-30 00:01')) === $H::gununKenti([1, 2, 3], $gun('2026-12-30 23:59')));

$g = [['image_id' => 10, 'url_raw' => 'u10', 'credit' => 'Berlin', 'license' => 'PDM 1.0'], ['image_id' => 11, 'url_raw' => 'u11'], ['image_id' => 12, 'url_raw' => 'u12']];
$o = $H::oge(32054, $k(34095), $g, 'Sikke');
check('görseller kayıttaki sırayla, yalnız seçilenler', array_column($o['coin']['images'], 'thumb_url') === ['u11', 'u10'], json_encode($o));
check('atıf ve lisans taşınır', $o['coin']['images'][1]['credit'] === 'Berlin' && $o['coin']['images'][1]['license'] === 'PDM 1.0');
check('metin ve yer alanları', $o['id'] === 32054 && $o['article_id'] === 34095 && $o['cards'] === ['a.', 'b.'] && $o['modern_place'] === 'Bugünkü İstanbul');
check('görünür görsel yoksa sikke null', $H::oge(1, $k(7), [])['coin'] === null);
