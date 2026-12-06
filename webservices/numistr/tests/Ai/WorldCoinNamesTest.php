<?php
/**
 * 1.33.1 (AI17 / ADR-014) — yabancı paranın KENDİ ÜLKESİNDEKİ adı (local_name / local_lang).
 * 1.33.2 — denetim düzeltmeleri: Lüksemburgca "Cent"; avro öncesi paraya avro adı verilmez; "loonie" 1987'den sonra.
 *
 * Kullanıcı kararı (6 Ara 2026): "tüm ülkeler için metal paraların söyleniş biçimi kendi ülkelerinde kullanıldığı
 * biçimde olmalı". Tablo sunucuda: ülke + birim + değer → ad. Üçünden biri eksikse ya da tabloda yoksa ad verilmez
 * (uygulama o zaman arayüz dilindeki "değer + birim" biçimine düşer).
 */

require_once $root . '/helpers/WorldCoinNames.php';
require_once $root . '/helpers/AiServiceHelper.php';
require_once $root . '/helpers/QuotaHelper.php';

$N  = 'NumisTRWorldCoinNames';
$ad = static function ($ulke, $birim, $deger, $yil = null) use ($N) {
    $r = $N::localName($ulke, $birim, $deger, $yil);

    return $r === null ? null : $r['name'] . ' [' . $r['lang'] . ']';
};

// ----------------------------------------------------------------- ABD / Kanada ---
check('ABD: penny, nickel, dime, quarter, half dollar, dollar coin',
    $ad('US', 'cent', 1) === 'penny [en]' && $ad('US', 'cent', 5) === 'nickel [en]' && $ad('US', 'cent', 10) === 'dime [en]'
    && $ad('US', 'cent', 25) === 'quarter [en]' && $ad('US', 'cent', 50) === 'half dollar [en]' && $ad('US', 'dollar', 1) === 'dollar coin [en]');
check('ABD: AI servisinin kesirli dolar biçimi (QUARTER DOLLAR → 0.25, HALF DOLLAR → 0.5)',
    $ad('US', 'dollar', 0.25) === 'quarter [en]' && $ad('US', 'dollar', 0.5) === 'half dollar [en]' && $ad('US', 'dollar', '0.25') === 'quarter [en]');
check('Kanada: loonie ve toonie; 1 dolar ABD\'de "dollar coin"',
    $ad('CA', 'dollar', 1) === 'loonie [en]' && $ad('CA', 'dollar', 2) === 'toonie [en]' && $ad('CA', 'cent', 25) === 'quarter [en]'
    && $ad('CA', 'cent', 5) === 'nickel [en]' && $ad('US', 'dollar', 2) === null);

// ----------------------------------------------------------------- Birleşik Krallık / Avustralya ---
check('Birleşik Krallık (ondalık): penny … fifty pence piece, pound coin, two pound coin',
    $ad('GB', 'pence', 1) === 'penny [en]' && $ad('GB', 'pence', 2) === 'two pence piece [en]' && $ad('GB', 'pence', 5) === 'five pence piece [en]'
    && $ad('GB', 'pence', 10) === 'ten pence piece [en]' && $ad('GB', 'pence', 20) === 'twenty pence piece [en]'
    && $ad('GB', 'pence', 50) === 'fifty pence piece [en]' && $ad('GB', 'pound', 1) === 'pound coin [en]' && $ad('GB', 'pound', 2) === 'two pound coin [en]');
check('Birleşik Krallık (ondalık öncesi): farthing, halfpenny, threepence, sixpence, shilling, florin, half crown, crown',
    $ad('GB', 'penny', 0.25) === 'farthing [en]' && $ad('GB', 'penny', 0.5) === 'halfpenny [en]' && $ad('GB', 'pence', 3) === 'threepence [en]'
    && $ad('GB', 'pence', 6) === 'sixpence [en]' && $ad('GB', 'shilling', 1) === 'shilling [en]' && $ad('GB', 'florin', 1) === 'florin [en]'
    && $ad('GB', 'crown', 0.5) === 'half crown [en]' && $ad('GB', 'crown', 1) === 'crown [en]');
check('Avustralya / Yeni Zelanda: sent ve dolar paraları; ondalık öncesi adlar da geçerli',
    $ad('AU', 'cent', 5) === 'five-cent coin [en]' && $ad('AU', 'cent', 50) === 'fifty-cent coin [en]'
    && $ad('AU', 'dollar', 1) === 'one-dollar coin [en]' && $ad('AU', 'dollar', 2) === 'two-dollar coin [en]'
    && $ad('AU', 'florin', 1) === 'florin [en]' && $ad('AU', 'pence', 6) === 'sixpence [en]'
    && $ad('NZ', 'cent', 20) === 'twenty-cent coin [en]' && $ad('NZ', 'dollar', 2) === 'two-dollar coin [en]');
check('ABD: iki sentlik ve yirmi sentlik (19. yüzyıl)',
    $ad('US', 'cent', 2) === 'two-cent piece [en]' && $ad('US', 'cent', 20) === 'twenty-cent piece [en]');
check('ondalık öncesi adlar ABD ve Kanada için verilmez', $ad('US', 'florin', 1) === null && $ad('CA', 'shilling', 1) === null);

// ----------------------------------------------------------------- avro: ülkenin dilinde ---
check('Almanya / Avusturya: Cent ve Euro (çoğul değişmez)',
    $ad('DE', 'euro_cent', 50) === '50 Cent [de]' && $ad('DE', 'euro', 2) === '2 Euro [de]' && $ad('AT', 'euro_cent', 1) === '1 Cent [de]');
check('Fransa / Monako: centime(s), euro(s)',
    $ad('FR', 'euro_cent', 1) === '1 centime [fr]' && $ad('FR', 'euro_cent', 20) === '20 centimes [fr]' && $ad('FR', 'euro', 1) === '1 euro [fr]'
    && $ad('FR', 'euro', 2) === '2 euros [fr]' && $ad('MC', 'euro_cent', 50) === '50 centimes [fr]');
check('İtalya / San Marino / Vatikan: centesimo, centesimi; euro değişmez',
    $ad('IT', 'euro_cent', 1) === '1 centesimo [it]' && $ad('IT', 'euro_cent', 50) === '50 centesimi [it]' && $ad('IT', 'euro', 2) === '2 euro [it]'
    && $ad('VA', 'euro_cent', 10) === '10 centesimi [it]' && $ad('SM', 'euro', 1) === '1 euro [it]');
check('İspanya, Portekiz, Andorra', $ad('ES', 'euro_cent', 10) === '10 céntimos [es]' && $ad('ES', 'euro', 2) === '2 euros [es]'
    && $ad('PT', 'euro_cent', 5) === '5 cêntimos [pt]' && $ad('AD', 'euro_cent', 1) === '1 cèntim [ca]' && $ad('AD', 'euro_cent', 20) === '20 cèntims [ca]');
check('Hollanda / Belçika: cent, euro (çoğul değişmez)', $ad('NL', 'euro_cent', 20) === '20 cent [nl]' && $ad('BE', 'euro', 2) === '2 euro [nl]');
check('Yunanistan λεπτό / λεπτά; Kıbrıs σεντ; dil etiketi iki harf',
    $ad('GR', 'euro_cent', 1) === '1 λεπτό [el]' && $ad('GR', 'euro_cent', 20) === '20 λεπτά [el]' && $ad('GR', 'euro', 2) === '2 ευρώ [el]'
    && $ad('CY', 'euro_cent', 20) === '20 σεντ [el]');
check('Bulgaristan: paranın üstünde yazdığı gibi стотинка / стотинки',
    $ad('BG', 'euro_cent', 1) === '1 стотинка [bg]' && $ad('BG', 'euro_cent', 50) === '50 стотинки [bg]' && $ad('BG', 'euro', 1) === '1 евро [bg]');
check('Fince ve Estonca (kısmî hâl)', $ad('FI', 'euro_cent', 1) === '1 sentti [fi]' && $ad('FI', 'euro_cent', 50) === '50 senttiä [fi]'
    && $ad('FI', 'euro', 2) === '2 euroa [fi]' && $ad('EE', 'euro_cent', 5) === '5 senti [et]' && $ad('EE', 'euro', 2) === '2 eurot [et]');
check('Letonca: 2–9 centi, 10 / 20 / 50 centu; Litvanca: centai / centų, eurai',
    $ad('LV', 'euro_cent', 1) === '1 cents [lv]' && $ad('LV', 'euro_cent', 5) === '5 centi [lv]' && $ad('LV', 'euro_cent', 10) === '10 centu [lv]'
    && $ad('LV', 'euro', 2) === '2 eiro [lv]' && $ad('LT', 'euro_cent', 2) === '2 centai [lt]' && $ad('LT', 'euro_cent', 50) === '50 centų [lt]'
    && $ad('LT', 'euro', 1) === '1 euras [lt]' && $ad('LT', 'euro', 2) === '2 eurai [lt]');
check('Slovence, Slovakça, Hırvatça çoğul biçimleri',
    $ad('SI', 'euro_cent', 2) === '2 centa [sl]' && $ad('SI', 'euro_cent', 50) === '50 centov [sl]' && $ad('SI', 'euro', 2) === '2 evra [sl]'
    && $ad('SK', 'euro_cent', 2) === '2 centy [sk]' && $ad('SK', 'euro', 2) === '2 eurá [sk]'
    && $ad('HR', 'euro_cent', 2) === '2 centa [hr]' && $ad('HR', 'euro_cent', 10) === '10 centi [hr]' && $ad('HR', 'euro', 2) === '2 eura [hr]');
check('Maltaca (2–10 çoğul, 20\'den sonra tekil) ve Lüksemburgca',
    $ad('MT', 'euro_cent', 5) === '5 ċenteżmi [mt]' && $ad('MT', 'euro_cent', 20) === '20 ċenteżmu [mt]' && $ad('MT', 'euro', 2) === '2 ewro [mt]'
    && $ad('LU', 'euro_cent', 1) === '1 Cent [lb]' && $ad('LU', 'euro_cent', 50) === '50 Cent [lb]' && $ad('LU', 'euro', 2) === '2 Euro [lb]');
check('İrlanda: İngilizce, ad öbeği olarak', $ad('IE', 'euro_cent', 1) === 'one-cent coin [en]'
    && $ad('IE', 'euro_cent', 50) === 'fifty-cent coin [en]' && $ad('IE', 'euro', 2) === 'two-euro coin [en]');
check('avro ülkesinde yalnız "cent" okunduysa (EURO sözcüğü okunmadı) yine ülkenin dilinde',
    $ad('DE', 'cent', 10) === '10 Cent [de]' && $ad('IE', 'cent', 10) === 'ten-cent coin [en]' && $ad('IT', 'cent', 50, 2002) === '50 centesimi [it]'
    && $ad('PT', 'cent', 50, 2002) === '50 cêntimos [pt]' && $ad('BE', 'cent', 50, 1999) === '50 cent [nl]' && $ad('LU', 'cent', 10, 2004) === '10 Cent [lb]');

// ----------------------------------------------------------------- 1.33.2: avro öncesi paraya avro adı verilmez ---
// AI servisi birimi ülkeden bağımsız okur: "50 CENTAVOS" (Portekiz, 1973) da "cent" olarak gelir.
check('Portekiz centavos, Belçika centimes / centiemen, Lüksemburg centimes: 1999 öncesi "cent" → ad yok',
    $ad('PT', 'cent', 50, 1973) === null && $ad('BE', 'cent', 50, 1980) === null && $ad('LU', 'cent', 10, 1970) === null);
check('aynı ülkelerde yıl okunamadıysa "cent" ayırt edilemez → ad yok; "euro_cent" her zaman adlanır',
    $ad('PT', 'cent', 50) === null && $ad('BE', 'cent', 50) === null && $ad('LU', 'cent', 10) === null
    && $ad('PT', 'euro_cent', 50) === '50 cêntimos [pt]' && $ad('BE', 'euro_cent', 50) === '50 cent [nl]' && $ad('PT', 'euro', 1) === '1 euro [pt]');
check('İtalya: "cent" yalnız 1999 ve sonrasında adlanır (başka ülkenin "REPUBLICA … CENTAVOS" parası İtalya sayılabiliyor)',
    $ad('IT', 'cent', 50, 1973) === null && $ad('IT', 'cent', 50) === null && $ad('IT', 'cent', 50, 1999) === '50 centesimi [it]'
    && $ad('IT', 'euro_cent', 50) === '50 centesimi [it]' && $ad('IT', 'euro_cent', 50, 1973) === '50 centesimi [it]');
check('avro öncesinde de aynı adı kullanan ülkeler: yıl ne olursa olsun adlanır',
    $ad('FR', 'cent', 10, 1967) === '10 centimes [fr]' && $ad('MC', 'cent', 20, 1950) === '20 centimes [fr]' && $ad('ES', 'cent', 50, 1966) === '50 céntimos [es]'
    && $ad('NL', 'cent', 10, 1980) === '10 cent [nl]' && $ad('LT', 'cent', 50, 1997) === '50 centų [lt]' && $ad('MT', 'cent', 10, 1986) === '10 ċenteżmi [mt]'
    && $ad('CY', 'cent', 20, 1990) === '20 σεντ [el]' && $ad('VA', 'cent', 10, 1930) === '10 centesimi [it]' && $ad('FR', 'cent', 10) === '10 centimes [fr]');
check('avro öncesinde "cent" parası olmayan ülke: yıl 1999\'dan önceyse okuma tutarsız → ad yok',
    $ad('DE', 'cent', 10, 1950) === null && $ad('AT', 'cent', 5, 1998) === null && $ad('DE', 'cent', 10, 2002) === '10 Cent [de]'
    && $ad('EE', 'cent', 5, 2011) === '5 senti [et]' && $ad('SK', 'cent', 2) === '2 centy [sk]');
check('Kanada: "loonie" 1987\'den sonraki 1 dolarlıktır; önceki yıllarda "dollar coin"; yıl yoksa "loonie"',
    $ad('CA', 'dollar', 1, 1965) === 'dollar coin [en]' && $ad('CA', 'dollar', 1, 1986) === 'dollar coin [en]' && $ad('CA', 'dollar', 1, 1987) === 'loonie [en]'
    && $ad('CA', 'dollar', 1, 2012) === 'loonie [en]' && $ad('CA', 'dollar', 1) === 'loonie [en]' && $ad('CA', 'dollar', 2, 1990) === 'toonie [en]'
    && $ad('US', 'dollar', 1, 1921) === 'dollar coin [en]');
check('yıl biçimi: tam sayı, sayı dizgisi, tam sayı değerli ondalık; bozuk yıl "bilinmiyor" sayılır',
    $N::year(1965) === 1965 && $N::year('1965') === 1965 && $N::year(1965.0) === 1965 && $N::year('abc') === null && $N::year(null) === null
    && $N::year(12) === null && $N::year(19655) === null && $N::year([1965]) === null && $N::year(1965.5) === null
    && $ad('CA', 'dollar', 1, '1965') === 'dollar coin [en]' && $ad('CA', 'dollar', 1, 'abc') === 'loonie [en]' && $ad('PT', 'cent', 50, 'abc') === null);
check('avroda olmayan değer (25 sent, 5 avro) → ad yok', $ad('NL', 'cent', 25) === null && $ad('DE', 'euro', 5) === null && $ad('FR', 'euro_cent', 3) === null);

// ----------------------------------------------------------------- avro öncesi ---
check('avro öncesi: franc(s), centime(s), lira / lire, peseta(s), Pfennig',
    $ad('FR', 'franc', 1) === '1 franc [fr]' && $ad('FR', 'franc', 10) === '10 francs [fr]' && $ad('FR', 'centime', 20) === '20 centimes [fr]'
    && $ad('IT', 'lira_it', 1) === '1 lira [it]' && $ad('IT', 'lira_it', 500) === '500 lire [it]' && $ad('ES', 'peseta', 25) === '25 pesetas [es]'
    && $ad('DE', 'pfennig', 10) === '10 Pfennig [de]');

// ----------------------------------------------------------------- eksik / bozuk girdi ---
check('ülke, birim ya da değer eksikse ad yok',
    $ad(null, 'cent', 25) === null && $ad('US', null, 25) === null && $ad('US', 'cent', null) === null && $ad('', 'cent', 25) === null
    && $ad('US', '', 25) === null && $ad('US', 'cent', 'yirmi beş') === null && $ad('US', 'cent', 0) === null && $ad('US', 'cent', -5) === null);
check('tabloda olmayan ülke / birim → ad yok; ülke kodu küçük harf de olur',
    $ad('JP', 'yen', 100) === null && $ad('US', 'euro', 1) === null && $ad('us', 'cent', 25) === 'quarter [en]' && $ad('it', 'euro', 2) === '2 euro [it]');
check('dizi / nesne girdide hata yok', $N::localName(['US'], 'cent', 25) === null && $N::localName('US', ['cent'], 25) === null
    && $N::localName('US', 'cent', [25]) === null);
check('sayı biçimi: 25 → "25", 0.5 → "0.5", "2" → "2", 0.25 → "0.25"',
    $N::number(25) === '25' && $N::number(0.5) === '0.5' && $N::number('2') === '2' && $N::number(0.25) === '0.25' && $N::number(2.0) === '2'
    && $N::number('x') === null && $N::number(null) === null);

// ----------------------------------------------------------------- tablonun bütünü ---
$hepsi = $N::all();
check('tablo dökümü: her satır localName ile aynı adı verir', (static function () use ($N, $hepsi) {
    foreach ($hepsi as $row) {
        $r = $N::localName($row[0], $row[1], $row[2]);

        if ($r === null || $r['name'] !== $row[3] || $r['lang'] !== $row[4]) {
            echo "     uyuşmayan: " . implode(' / ', $row) . "\n";

            return false;
        }
    }

    return count($hepsi) > 250;
})());
// Uygulamanın İngilizce cümlesi adı "a {ad}" kalıbına yerleştirir → ad ünsüz SESLE başlamalı.
// "one…" (/w/) ve "eu…" (/j/) ünlü harfle yazılır ama ünsüz sesle başlar.
check('İngilizce adlar ünsüz sesle başlar ("a quarter", "a one-cent coin"; "an …" gerektiren ad yok)', (static function () use ($hepsi) {
    foreach ($hepsi as $row) {
        if ($row[4] !== 'en') {
            continue;
        }

        $name = strtolower($row[3]);

        if (preg_match('/^(one|eu)/', $name)) {
            continue;
        }

        if (preg_match('/^([aeiou]|8|11|18|h(our|onest|eir))/', $name)) {
            echo "     ünlü sesle başlıyor: {$row[3]}\n";

            return false;
        }
    }

    return true;
})());
check('her adın dili iki harfli ISO 639-1 kodu; ad boş değil, baş / son boşluk yok', (static function () use ($hepsi) {
    foreach ($hepsi as $row) {
        if (!preg_match('/^[a-z]{2}$/', $row[4]) || $row[3] === '' || trim($row[3]) !== $row[3]) {
            return false;
        }
    }

    return true;
})());
// AI servisinin gönderebildiği ülkelerin (dunya_kural.py) hepsinde en az bir ad var
check('AI servisinin ülke listesindeki her ülkenin tabloda adı var', (static function () use ($hepsi) {
    $var = array_unique(array_column($hepsi, 0));

    foreach (['US', 'GB', 'CA', 'AU', 'NZ', 'DE', 'FR', 'IT', 'ES', 'NL', 'BE', 'AT', 'PT', 'IE', 'FI', 'EE', 'LV', 'LT', 'SI', 'SK',
        'HR', 'MT', 'CY', 'LU', 'AD', 'SM', 'MC', 'VA', 'BG', 'GR'] as $ulke) {
        if (!in_array($ulke, $var, true)) {
            echo "     adı olmayan ülke: $ulke\n";

            return false;
        }
    }

    return true;
})());

// ----------------------------------------------------------------- enrich + formatResults ---
$coin = ['level' => 'named', 'country' => 'US', 'family' => null, 'unit' => 'dollar', 'denomination' => 0.25, 'year' => 1998];
$e    = $N::enrich($coin);
check('enrich: local_name / local_lang eklenir, öteki alanlar aynen kalır',
    $e['local_name'] === 'quarter' && $e['local_lang'] === 'en' && array_diff_key($e, ['local_name' => 1, 'local_lang' => 1]) === $coin);
$e2 = $N::enrich(['level' => 'named', 'country' => 'DE', 'family' => 'euro', 'unit' => null, 'denomination' => null, 'year' => 2002]);
check('enrich: ad bulunamazsa iki alan da null (anahtarlar yine var)',
    array_key_exists('local_name', $e2) && $e2['local_name'] === null && array_key_exists('local_lang', $e2) && $e2['local_lang'] === null);
$e3 = $N::enrich(['level' => 'possible', 'country' => null, 'family' => null, 'unit' => null, 'denomination' => null, 'year' => 2002]);
check('enrich: olası düzeyde ad yok, düzey değişmez', $e3['local_name'] === null && $e3['level'] === 'possible');
$e4 = $N::enrich(['level' => 'named', 'country' => 'CA', 'family' => null, 'unit' => 'dollar', 'denomination' => 1, 'year' => 1965]);
$e5 = $N::enrich(['level' => 'named', 'country' => 'PT', 'family' => null, 'unit' => 'cent', 'denomination' => 50, 'year' => 1973]);
$e6 = $N::enrich(['level' => 'named', 'country' => 'PT', 'family' => 'euro', 'unit' => 'cent', 'denomination' => 50, 'year' => 2002]);
check('enrich: yıl ada yansır (1965 Kanada doları "dollar coin"; 1973 Portekiz "cent" adsız; 2002 Portekiz "50 cêntimos")',
    $e4['local_name'] === 'dollar coin' && $e4['year'] === 1965 && $e5['local_name'] === null && $e5['local_lang'] === null
    && $e5['unit'] === 'cent' && $e5['denomination'] === 50 && $e6['local_name'] === '50 cêntimos' && $e6['local_lang'] === 'pt');

$h  = new AiServiceHelper();
$r  = $h->formatResults(['matches' => [], 'no_match' => true, 'no_match_reason' => 'out_of_catalog', 'world_coin' => $coin]);
check('formatResults: world_coin yerel adla zenginleşir', $r['world_coin']['local_name'] === 'quarter' && $r['world_coin']['local_lang'] === 'en'
    && $r['world_coin']['country'] === 'US' && $r['world_coin']['denomination'] === 0.25);
$r2 = $h->formatResults(['matches' => [], 'no_match' => true, 'no_match_reason' => 'out_of_catalog',
    'world_coin' => ['level' => 'named', 'country' => 'IT', 'family' => 'euro', 'unit' => 'euro_cent', 'denomination' => 50, 'year' => 2002]]);
check('formatResults: İtalyan 50 sent → "50 centesimi" (it)', $r2['world_coin']['local_name'] === '50 centesimi' && $r2['world_coin']['local_lang'] === 'it');
check('formatResults: world_coin yoksa / bozuksa yine null',
    $h->formatResults(['matches' => []])['world_coin'] === null && $h->formatResults(['matches' => [], 'world_coin' => 'bozuk'])['world_coin'] === null);
check('tarama hakkı kuralı yerel addan etkilenmez',
    QuotaHelper::isFreeScan(['matches' => [], 'no_match' => true, 'no_match_reason' => 'out_of_catalog', 'near_matches' => [], 'world_coin' => $e]) === true);
