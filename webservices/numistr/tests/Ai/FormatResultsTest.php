<?php
/**
 * AI yanıtının uygulamaya geçişi (formatResults). 1.16.5 (2026-09-29): Faz D `verified` ve AI4 `near_matches`
 * üst düzey alanları eklendi. Eski alanlar ve eşleşme içindeki yeni alanlar (basis, verified) aynen geçmeli;
 * eski AI servisi (alan yok) ya da bozuk veri uygulamayı kırmamalı.
 */

require_once $root . '/helpers/AiServiceHelper.php';

$h = new AiServiceHelper();

$r = $h->formatResults([
    'matches' => [['rank' => 1, 'article_id' => 3404, 'confidence' => 1.0, 'basis' => 'both', 'verified' => true]],
    'confidence' => 1.0, 'method' => 'dinov3_sam2_fazABCDE', 'processing_time_ms' => 8400,
    'no_match' => false, 'no_match_reason' => null, 'quality' => ['obverse' => ['coin_detected' => true]],
    'verified' => true, 'near_matches' => [],
]);
check('doğrulanmış: verified=true geçer', $r['verified'] === true);
check('doğrulanmış: near_matches boş dizi', $r['near_matches'] === []);
check('eşleşme içi basis/verified aynen geçer', $r['matches'][0]['basis'] === 'both' && $r['matches'][0]['verified'] === true);
check('eski alanlar aynen', $r['method'] === 'dinov3_sam2_fazABCDE' && $r['no_match'] === false
    && $r['quality']['obverse']['coin_detected'] === true && $r['processing_time_ms'] === 8400);

$r2 = $h->formatResults([
    'matches' => [], 'no_match' => true, 'no_match_reason' => 'below_confidence', 'verified' => false,
    'near_matches' => [['rank' => 1, 'article_id' => 11704, 'confidence' => 0.25, 'basis' => 'obverse', 'image_id' => 55]],
]);
check('yakın aday geçer (basis ile)', count($r2['near_matches']) === 1 && $r2['near_matches'][0]['basis'] === 'obverse');
check('yakın adaya küçük resim eklenir', strpos($r2['near_matches'][0]['thumbnail_url'], 'id=55') !== false);
check('eşleşme yok: verified=false, no_match=true', $r2['verified'] === false && $r2['no_match'] === true);

$r3 = $h->formatResults(['matches' => [['article_id' => 1, 'confidence' => 0.5]]]);   // eski AI servisi
check('eski servis: verified=false, near_matches=[]', $r3['verified'] === false && $r3['near_matches'] === []);

$r4 = $h->formatResults(['matches' => [], 'near_matches' => 'bozuk']);
check('bozuk near_matches -> []', $r4['near_matches'] === []);

// Hedef 2 (2026-10-09, 1.17.0): identification aynen geçer; eski servis / bozuk veri -> null
$kimlik = ['level' => 'ruler', 'basis' => 'obverse', 'ruler' => ['name' => 'Marcus Aurelius', 'share' => 0.83,
    'reign_tr' => 'MS 161–180', 'note_tr' => 'Stoacı filozof imparator'], 'ruler_alternatives' => [],
    'dynasty' => ['id' => 'nerva_antonine'], 'mint' => null, 'date' => ['estimate' => 165, 'from' => 160, 'to' => 170],
    'reverse' => ['status' => 'unverified', 'candidates' => [['article_id' => 23345, 'title' => 'CN Type 4059', 'score' => 0.31]]]];
$r5 = $h->formatResults(['matches' => [], 'no_match' => true, 'identification' => $kimlik]);
check('identification aynen geçer', $r5['identification'] === $kimlik);
check('eski servis: identification=null', $r3['identification'] === null);
$r6 = $h->formatResults(['matches' => [], 'identification' => 'bozuk']);
check('bozuk identification -> null', $r6['identification'] === null);

// AI12 / ADR-009 K4 (1.21.0): modern_coin aynen geçer; eski servis / bozuk veri -> null
$modern = ['country' => 'TR', 'unit' => 'lira', 'denomination' => 1, 'year' => 2005];
$r7 = $h->formatResults(['matches' => [], 'no_match' => true, 'no_match_reason' => 'modern_coin',
    'near_matches' => [], 'identification' => null, 'modern_coin' => $modern]);
check('modern_coin aynen geçer', $r7['modern_coin'] === $modern && $r7['no_match_reason'] === 'modern_coin');
check('modern_coin: kart ve yakın aday boş geçer', $r7['identification'] === null && $r7['near_matches'] === []);
$r8 = $h->formatResults(['matches' => [], 'no_match' => true, 'no_match_reason' => 'modern_coin',
    'modern_coin' => ['country' => 'TR', 'unit' => null, 'denomination' => null, 'year' => null]]);
check('modern_coin: okunamayan alanlar null kalır', $r8['modern_coin']['unit'] === null && $r8['modern_coin']['year'] === null);
check('eski servis: modern_coin=null', $r3['modern_coin'] === null);
$r9 = $h->formatResults(['matches' => [], 'modern_coin' => 'bozuk']);
check('bozuk modern_coin -> null', $r9['modern_coin'] === null);

// AI17 / ADR-014 (1.33.0): world_coin aynen geçer; eski servis / bozuk veri -> null
$dunya = ['level' => 'named', 'country' => 'US', 'family' => null, 'unit' => 'dollar', 'denomination' => 0.25, 'year' => 1998];
$r10 = $h->formatResults(['matches' => [], 'no_match' => true, 'no_match_reason' => 'out_of_catalog',
    'near_matches' => [], 'identification' => null, 'modern_coin' => null, 'world_coin' => $dunya]);
// 1.33.1: servis alanları aynen geçer, yanına paranın ülkesindeki ad eklenir (ayrıntı: WorldCoinNamesTest)
$ek = ['local_name' => 1, 'local_lang' => 1];
check('world_coin (adlı): servis alanları aynen geçer; neden katalog dışı, modern_coin boş; yerel ad eklenir',
    array_diff_key($r10['world_coin'], $ek) === $dunya && $r10['world_coin']['local_name'] === 'quarter'
    && $r10['no_match_reason'] === 'out_of_catalog' && $r10['modern_coin'] === null);
check('world_coin (adlı): aday, yakın aday, kart boş geçer',
    $r10['matches'] === [] && $r10['near_matches'] === [] && $r10['identification'] === null && $r10['reference_matches'] === []);
$olasi = ['level' => 'possible', 'country' => null, 'family' => null, 'unit' => null, 'denomination' => null, 'year' => 2002];
$r11 = $h->formatResults(['matches' => [], 'no_match' => true, 'no_match_reason' => 'below_confidence',
    'identification' => ['level' => 'ruler'], 'world_coin' => $olasi]);
check('world_coin (olası): yanıtın gerisi değişmeden geçer; yerel ad yok',
    array_diff_key($r11['world_coin'], $ek) === $olasi && $r11['world_coin']['local_name'] === null
    && $r11['no_match_reason'] === 'below_confidence' && $r11['identification'] === ['level' => 'ruler']);
check('eski servis: world_coin=null', $r3['world_coin'] === null && $r7['world_coin'] === null);
$r12 = $h->formatResults(['matches' => [], 'world_coin' => 'bozuk']);
check('bozuk world_coin -> null', $r12['world_coin'] === null);

// Roma başvuru (1.31.4, 2026-12-03): reference_matches aynen geçer; eski servis / bozuk veri -> []
$ref = [['ref' => 'ric.2.tr.123', 'title' => 'RIC II Trajan 123', 'authority' => 'Trajan', 'denomination' => 'Denarius',
    'date_from' => 103, 'date_to' => 111, 'portrait_tr' => ['Traianus'], 'portrait_en' => ['Trajan'],
    'confidence' => 0.5312, 'url' => 'http://numismatics.org/ocre/id/ric.2.tr.123', 'rank' => 1]];
$r9 = $h->formatResults(['matches' => [], 'no_match' => true, 'no_match_reason' => 'out_of_catalog', 'verified' => false,
    'near_matches' => [], 'reference_matches' => $ref]);
check('başvuru tipleri aynen geçer', $r9['reference_matches'] === $ref);
check('başvuru tipine küçük resim EKLENMEZ (katalog kaydı değil)', !isset($r9['reference_matches'][0]['thumbnail_url']));
check('eski servis: reference_matches=[]', $h->formatResults(['matches' => []])['reference_matches'] === []);
check('bozuk reference_matches -> []', $h->formatResults(['matches' => [], 'reference_matches' => 'bozuk'])['reference_matches'] === []);
check('dizi olmayan satırlar atılır', $h->formatResults(['matches' => [], 'reference_matches' => [$ref[0], 'x', 5]])['reference_matches'] === $ref);
