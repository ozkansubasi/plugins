<?php
/**
 * 1.32.0 (M50) — mağaza hakkını RevenueCat'e sorarak eşitleme.
 *
 * 2026-12-01'de gerçek ortamdaki ilk satın alma girişten ÖNCE yapıldı: webhook anonim kimlikle geldi
 * (`user_not_found`), kişi 14 dakika sonra giriş yaptı ama hesabı sunucuda Pro olmadı.
 * Çözüm RevenueCat'in belgelediği yol: durum `GET /v1/subscribers/{app_user_id}` ile sorulur.
 *
 * Ağ, hız sınırı, veritabanı ve grup üyeliği sahte: kararlar (decide), istek biçimi ve akışın
 * "yalnız hak verir, hata hiçbir şeyi değiştirmez" kuralı sınanır.
 */

require_once $root . '/helpers/StoreSyncHelper.php';

$S   = 'NumisTRStoreSyncHelper';
$now = strtotime('2026-12-05 18:00:00 UTC');

// ------------------------------------------------------------------ ayarlar ---
$def = $S::settings([]);
check('ayar yoksa: anahtar boş, hak adı pro, varsayılan sınırlar', $def['api_key'] === '' && $def['entitlements'] === ['pro']
    && $def['allow_sandbox'] === false && $def['per_user_seconds'] === 300 && $def['global_per_hour'] === 300 && $def['timeout'] === 4 && $def['max_subjects'] === 3);
$set = $S::settings(['REVENUECAT' => ['api_key' => "  sk_test  \n", 'entitlements' => ['pro', ' ', 'plus'], 'allow_sandbox' => true,
    'sync' => ['per_user_seconds' => 5, 'global_per_hour' => 0, 'timeout' => 99, 'max_subjects' => 50]]]);
check('ayar: anahtar kırpılır, boş hak adı atılır, sınırlar güvenli aralığa çekilir', $set['api_key'] === 'sk_test' && $set['entitlements'] === ['pro', 'plus']
    && $set['allow_sandbox'] === true && $set['per_user_seconds'] === 60 && $set['global_per_hour'] === 1 && $set['timeout'] === 10 && $set['max_subjects'] === 5);

// --------------------------------------------------------------- saf işlevler ---
check('adres: kimlik yol parçası olarak kodlanır (| → %7C)', $S::subscriberUrl('apple|001234.abcd.5678') === 'https://api.revenuecat.com/v1/subscribers/apple%7C001234.abcd.5678'
    && $S::subscriberUrl('google-oauth2|1234567890') === 'https://api.revenuecat.com/v1/subscribers/google-oauth2%7C1234567890'
    && strpos($S::subscriberUrl('a/b?c=d#e'), 'a%2Fb%3Fc%3Dd%23e') !== false);
check('zaman: ISO 8601 okunur; boş / geçersiz → null', $S::parseTime('2026-12-08T14:14:11Z') === strtotime('2026-12-08 14:14:11 UTC')
    && $S::parseTime(null) === null && $S::parseTime('') === null && $S::parseTime('   ') === null && $S::parseTime('yarın değil') === null && $S::parseTime(12345) === null);
check('kimlik: anonim RevenueCat kimliği ve boş değer sorgulanmaz', $S::isQueryableSubject('apple|0012') === true && $S::isQueryableSubject('auth0|abc') === true
    && $S::isQueryableSubject('$RCAnonymousID:292fea') === false && $S::isQueryableSubject('') === false && $S::isQueryableSubject('  ') === false
    && $S::isQueryableSubject(str_repeat('a', 192)) === false);

// ---------------------------------------------------------------------- karar ---
$deneme = [
    'original_app_user_id' => '$RCAnonymousID:292fea',
    'entitlements'  => ['pro' => ['expires_date' => '2026-12-08T14:14:11Z', 'grace_period_expires_date' => null, 'product_identifier' => 'numistr_pro_monthly', 'purchase_date' => '2026-12-01T14:14:11Z']],
    'subscriptions' => ['numistr_pro_monthly' => ['expires_date' => '2026-12-08T14:14:11Z', 'is_sandbox' => false, 'period_type' => 'trial', 'store' => 'app_store', 'refunded_at' => null, 'unsubscribe_detected_at' => null]],
];
$d = $S::decide($deneme, ['pro'], false, $now);
check('etkin deneme (gerçek ortam) → hak var; bitiş UTC, ortam PRODUCTION, dönem trial', $d['eligible'] === true && $d['reason'] === 'active' && $d['entitlement'] === 'pro'
    && $d['product_id'] === 'numistr_pro_monthly' && $d['expires_at'] === '2026-12-08 14:14:11' && $d['environment'] === 'PRODUCTION' && $d['store'] === 'app_store' && $d['period_type'] === 'trial');
check('iptal edilmiş ama süresi dolmamış abonelik → hak sürer', $S::decide(['entitlements' => $deneme['entitlements'],
    'subscriptions' => ['numistr_pro_monthly' => ['unsubscribe_detected_at' => '2026-12-02T10:00:00Z'] + $deneme['subscriptions']['numistr_pro_monthly']]], ['pro'], false, $now)['eligible'] === true);

$bitmis = $S::decide($deneme, ['pro'], false, strtotime('2026-12-08 14:14:11 UTC'));
check('bitiş anında ve sonrasında → hak yok (expired)', $bitmis['eligible'] === false && $bitmis['reason'] === 'expired'
    && $S::decide($deneme, ['pro'], false, strtotime('2026-12-09 00:00:00 UTC'))['eligible'] === false
    && $S::decide($deneme, ['pro'], false, strtotime('2026-12-08 14:14:10 UTC'))['eligible'] === true);

check('hak kaydı yoksa → no_entitlement', $S::decide(['entitlements' => [], 'subscriptions' => []], ['pro'], true, $now)['reason'] === 'no_entitlement'
    && $S::decide([], ['pro'], true, $now)['eligible'] === false && $S::decide(['entitlements' => 'bozuk'], ['pro'], true, $now)['eligible'] === false
    && $S::decide(['entitlements' => ['pro' => 'bozuk']], ['pro'], true, $now)['eligible'] === false);
check('başka adlı hak Pro saymaz; listedeki ikinci ad sayar', $S::decide(['entitlements' => ['basic' => $deneme['entitlements']['pro']], 'subscriptions' => $deneme['subscriptions']], ['pro'], false, $now)['eligible'] === false
    && $S::decide(['entitlements' => ['plus' => $deneme['entitlements']['pro']], 'subscriptions' => $deneme['subscriptions']], ['pro', 'plus'], false, $now)['entitlement'] === 'plus');

$omur = $S::decide(['entitlements' => ['pro' => ['expires_date' => null, 'product_identifier' => 'numistr_pro_lifetime']],
    'subscriptions' => ['numistr_pro_lifetime' => ['is_sandbox' => false, 'store' => 'play_store']]], ['pro'], false, $now);
check('bitişi olmayan hak (ömür boyu) → hak var, bitiş null', $omur['eligible'] === true && $omur['expires_at'] === null);

$ek = $S::decide(['entitlements' => ['pro' => ['expires_date' => '2026-12-04T00:00:00Z', 'grace_period_expires_date' => '2026-12-10T00:00:00Z', 'product_identifier' => 'numistr_pro_monthly']],
    'subscriptions' => $deneme['subscriptions']], ['pro'], false, $now);
check('ödeme ek süresi gelecekteyse hak sürer; kayda ek sürenin sonu yazılır', $ek['eligible'] === true && $ek['expires_at'] === '2026-12-10 00:00:00');

$iade = $S::decide(['entitlements' => $deneme['entitlements'],
    'subscriptions' => ['numistr_pro_monthly' => ['refunded_at' => '2026-12-03T09:00:00Z'] + $deneme['subscriptions']['numistr_pro_monthly']]], ['pro'], true, $now);
check('iade edilmiş abonelik → hak yok (refunded)', $iade['eligible'] === false && $iade['reason'] === 'refunded');

$sb = ['entitlements' => $deneme['entitlements'], 'subscriptions' => ['numistr_pro_monthly' => ['is_sandbox' => true] + $deneme['subscriptions']['numistr_pro_monthly']]];
check('deneme ortamı alımı: izin yoksa hak yok, izin varsa var (ortam SANDBOX)', $S::decide($sb, ['pro'], false, $now)['reason'] === 'sandbox'
    && $S::decide($sb, ['pro'], true, $now)['eligible'] === true && $S::decide($sb, ['pro'], true, $now)['environment'] === 'SANDBOX');

$yok = ['entitlements' => $deneme['entitlements'], 'subscriptions' => []];
check('abonelik satırı bulunamazsa ortam UNKNOWN: izin yoksa hak yok, izin varsa var', $S::decide($yok, ['pro'], false, $now)['reason'] === 'sandbox_unknown'
    && $S::decide($yok, ['pro'], true, $now)['eligible'] === true && $S::decide($yok, ['pro'], true, $now)['environment'] === 'UNKNOWN');

$bozuk = $S::decide(['entitlements' => ['pro' => ['expires_date' => 'tarih değil', 'product_identifier' => 'numistr_pro_monthly']], 'subscriptions' => $deneme['subscriptions']], ['pro'], true, $now);
check('okunamayan bitiş tarihi "ömür boyu" sayılmaz → hak yok (bad_date)', $bozuk['eligible'] === false && $bozuk['reason'] === 'bad_date');

// ------------------------------------------------------------ kayıt ve sınır ---
check('kayıt kimliği: aynı kullanıcı + ürün + bitiş için aynı; bitiş değişince değişir', $S::eventId(947, 'numistr_pro_monthly', '2026-12-08 14:14:11') === $S::eventId(947, 'numistr_pro_monthly', '2026-12-08 14:14:11')
    && $S::eventId(947, 'numistr_pro_monthly', '2026-12-08 14:14:11') !== $S::eventId(947, 'numistr_pro_monthly', '2027-01-08 14:14:11')
    && $S::eventId(947, 'numistr_pro_monthly', null) !== $S::eventId(948, 'numistr_pro_monthly', null)
    && preg_match('~^sync:947:[0-9a-f]{16}$~', $S::eventId(947, 'numistr_pro_monthly', null)) === 1);
$govde = json_decode($S::eventPayload($d, '2026-12-05 18:00:00'), true);
check('kayıt gövdesi: yalnız karar alanları (kimlik, e-posta, ham yanıt yok)', array_keys($govde) === ['source', 'entitlement', 'product_id', 'store', 'period_type', 'environment', 'expires_at', 'synced_at']
    && $govde['source'] === 'rest-sync' && $govde['expires_at'] === '2026-12-08 14:14:11');
$plan = $S::limitPlan(947, $now, $def);
check('sınır planı: kişi başına 1 / pencere + genel saatlik tavan', count($plan) === 2 && $plan[0]['key'] === 'u:947' && $plan[0]['max'] === 1 && $plan[1]['key'] === 'all' && $plan[1]['max'] === 300
    && $S::limitPlan(947, $now + 299, $def)[0]['window'] === $plan[0]['window'] && $S::limitPlan(948, $now, $def)[0]['key'] === 'u:948');
check('sınır planı: pencere süresi dolunca kişi penceresi değişir', $S::limitPlan(947, $now + 300, $def)[0]['window'] !== $plan[0]['window']
    && $S::limitPlan(947, $now + 3600, $def)[1]['window'] !== $plan[1]['window']);

// ------------------------------------------------------------------- akış ---
/** Sahte grup üyeliği: grantPro sayılır; revokePro çağrılırsa sınama düşer. */
$uyelik = new class {
    public $verilen = [];
    public $kaldirilan = 0;
    public $zatenUye = false;

    public function grantPro($uid)
    {
        $this->verilen[] = (int) $uid;

        return !$this->zatenUye;
    }

    public function revokePro($uid)
    {
        $this->kaldirilan++;

        return true;
    }
};

/** Sahte veri katmanı. */
$depo = new class implements NumisTRStoreSyncStoreInterface {
    public $kimlikler = ['apple|0012.aa.1427'];
    public $kayitlar = [];
    public $istenenSinir = 0;

    public function subjects($userId, $limit)
    {
        $this->istenenSinir = (int) $limit;

        return $this->kimlikler;
    }

    public function recordGrant(array $row)
    {
        $this->kayitlar[] = $row;
    }
};

$ayar   = ['REVENUECAT' => ['api_key' => 'sk_sinama', 'allow_sandbox' => false]];
$yanit  = static function (array $subscriber, $status = 200) {
    return ['status' => $status, 'body' => json_encode(['request_date' => 'x', 'subscriber' => $subscriber])];
};
$kur = static function (array $ayar, callable $http, $izin = true) use ($S, $depo, $uyelik) {
    $depo->kayitlar     = [];
    $uyelik->verilen    = [];
    $uyelik->zatenUye   = false;

    return new $S($ayar, $http, static function () use ($izin) {
        return $izin;
    }, $depo, $uyelik);
};

// anahtar yok → kapalı
$cagri = [];
$h     = $kur([], static function ($url, $headers, $timeout) use (&$cagri, $yanit, $deneme) {
    $cagri[] = $url;

    return $yanit($deneme);
});
$r = $h->syncUser(947, $now);
check('anahtar yoksa kapalı: RevenueCat çağrılmaz, hak verilmez', $r['result'] === 'off' && $r['reason'] === 'no_key' && $cagri === [] && $uyelik->verilen === [] && $h->isConfigured() === false);

// etkin deneme → Pro verilir
$cagri = [];
$h     = $kur($ayar, static function ($url, $headers, $timeout) use (&$cagri, $yanit, $deneme) {
    $cagri[] = ['url' => $url, 'headers' => $headers, 'timeout' => $timeout];

    return $yanit($deneme);
});
$r = $h->syncUser(947, $now);
check('etkin hak → Pro verilir (bir kez), sonuç granted', $r === ['result' => 'granted', 'changed' => true, 'reason' => 'active'] && $uyelik->verilen === [947] && $uyelik->kaldirilan === 0);
check('istek: kodlanmış kimlik, Bearer anahtarı, X-Platform yok, 4 sn', count($cagri) === 1 && $cagri[0]['url'] === 'https://api.revenuecat.com/v1/subscribers/apple%7C0012.aa.1427'
    && in_array('Authorization: Bearer sk_sinama', $cagri[0]['headers'], true) && preg_grep('~^X-Platform~i', $cagri[0]['headers']) === [] && $cagri[0]['timeout'] === 4);
$k = $depo->kayitlar[0] ?? [];
check('kayıt: kullanıcı, ürün, ortam, bitiş, eylem grant_sync; gövdede kimlik yok', count($depo->kayitlar) === 1 && $k['user_id'] === 947 && $k['product_id'] === 'numistr_pro_monthly'
    && $k['environment'] === 'PRODUCTION' && $k['expires_at'] === '2026-12-08 14:14:11' && $k['action'] === 'grant_sync' && $k['app_user_id'] === 'apple|0012.aa.1427'
    && $k['event_id'] === $S::eventId(947, 'numistr_pro_monthly', '2026-12-08 14:14:11') && $k['created_at'] === '2026-12-05 18:00:00'
    && strpos($k['payload'], 'apple|') === false && strpos($k['payload'], 'RCAnonymousID') === false);
check('veri katmanından en çok 3 kimlik istenir', $depo->istenenSinir === 3);

// zaten Pro grubunda → kayıt noop
$h                = $kur($ayar, static function () use ($yanit, $deneme) {
    return $yanit($deneme);
});
$uyelik->zatenUye = true;
$r                = $h->syncUser(947, $now);
check('hak etkin ama kullanıcı zaten grupta → granted, changed=false, eylem grant_sync_noop', $r['result'] === 'granted' && $r['changed'] === false && ($depo->kayitlar[0]['action'] ?? '') === 'grant_sync_noop');

// hız sınırı
$cagri = 0;
$h     = $kur($ayar, static function () use (&$cagri, $yanit, $deneme) {
    $cagri++;

    return $yanit($deneme);
}, false);
$r = $h->syncUser(947, $now);
check('hız sınırına takılınca RevenueCat çağrılmaz, hak verilmez', $r['result'] === 'throttled' && $cagri === 0 && $uyelik->verilen === []);

// kimlik yok / yalnız anonim
$depo->kimlikler = [];
$r1              = $kur($ayar, static function () use (&$cagri, $yanit, $deneme) {
    $cagri++;

    return $yanit($deneme);
})->syncUser(947, $now);
$depo->kimlikler = ['$RCAnonymousID:292fea', '', '   '];
$r2              = $kur($ayar, static function () use (&$cagri, $yanit, $deneme) {
    $cagri++;

    return $yanit($deneme);
})->syncUser(947, $now);
check('kimlik yoksa ya da yalnız anonim kimlik varsa sorgu yapılmaz', $r1['result'] === 'no_identity' && $r2['result'] === 'no_identity' && $cagri === 0);
$depo->kimlikler = ['apple|0012.aa.1427'];

// hak yok / süresi dolmuş / yeni oluşturulan müşteri (201)
$h  = $kur($ayar, static function () use ($yanit) {
    return $yanit(['entitlements' => [], 'subscriptions' => []], 201);
});
$r  = $h->syncUser(947, $now);
check('RevenueCat müşteriyi yeni oluşturduysa (201, hak yok) → not_entitled, kayıt yok', $r['result'] === 'not_entitled' && $r['reason'] === 'no_entitlement' && $uyelik->verilen === [] && $depo->kayitlar === []);
$h  = $kur($ayar, static function () use ($yanit, $deneme) {
    return $yanit($deneme);
});
$r  = $h->syncUser(947, strtotime('2026-12-09 00:00:00 UTC'));
check('süresi dolmuş hak → not_entitled (expired), Pro verilmez', $r['result'] === 'not_entitled' && $r['reason'] === 'expired' && $uyelik->verilen === []);
$h  = $kur($ayar, static function () use ($yanit, $sb) {
    return $yanit($sb);
});
check('deneme ortamı alımı izin kapalıyken Pro vermez', $h->syncUser(947, $now)['reason'] === 'sandbox' && $uyelik->verilen === []);

// hatalar: hiçbir hak değişmez
foreach ([
    'ağ hatası / zaman aşımı (0)' => ['status' => 0, 'body' => ''],
    'yetkisiz anahtar (401)'      => ['status' => 401, 'body' => '{"code":7225,"message":"Invalid API Key."}'],
    'sunucu hatası (500)'         => ['status' => 500, 'body' => 'oops'],
    'bozuk JSON'                  => ['status' => 200, 'body' => '<html>'],
    'subscriber alanı yok'        => ['status' => 200, 'body' => '{"request_date":"x"}'],
] as $ad => $cevap) {
    $h = $kur($ayar, static function () use ($cevap) {
        return $cevap;
    });
    $r = $h->syncUser(947, $now);
    check("hata — $ad → error; Pro verilmez, kaldırılmaz, kayıt yok", $r['result'] === 'error' && $r['changed'] === false && $uyelik->verilen === [] && $uyelik->kaldirilan === 0 && $depo->kayitlar === []);
}

// birden çok kimlik
$depo->kimlikler = ['auth0|ilk', 'apple|ikinci', 'google-oauth2|ucuncu', 'auth0|dorduncu', 'auth0|besinci'];
$sorulan         = [];
$h               = $kur($ayar, static function ($url) use (&$sorulan, $yanit, $deneme) {
    $sorulan[] = $url;

    return strpos($url, 'apple%7Cikinci') !== false ? $yanit($deneme) : ['status' => 500, 'body' => ''];
});
$r = $h->syncUser(947, $now);
check('ilk kimlik hata verse de ikinci kimlikte hak bulunursa Pro verilir', $r['result'] === 'granted' && $uyelik->verilen === [947] && count($sorulan) === 2
    && ($depo->kayitlar[0]['app_user_id'] ?? '') === 'apple|ikinci');
$sorulan = [];
$h       = $kur($ayar, static function ($url) use (&$sorulan, $yanit) {
    $sorulan[] = $url;

    return $yanit(['entitlements' => [], 'subscriptions' => []]);
});
$r = $h->syncUser(947, $now);
check('hiçbir kimlikte hak yoksa en çok 3 kimlik sorulur → not_entitled', $r['result'] === 'not_entitled' && count($sorulan) === 3 && $uyelik->verilen === []);
$depo->kimlikler = ['apple|0012.aa.1427'];

check('geçersiz kullanıcı kimliği → kapalı', $kur($ayar, static function () use ($yanit, $deneme) {
    return $yanit($deneme);
})->syncUser(0, $now)['result'] === 'off' && $uyelik->verilen === []);
check('hiçbir senaryoda hak kaldırma çağrılmadı', $uyelik->kaldirilan === 0);

// ---------------------------------------------------------------- bağlantı ---
$eklenti = (string) file_get_contents($root . '/numistr.php');
check('eklenti: yardımcı MembershipHelper varsa yüklenir (kısmi deploy /v1\'i düşürmez)', strpos($eklenti, "class_exists('NumisTRMembershipHelper') && file_exists(__DIR__ . '/helpers/StoreSyncHelper.php')") !== false);
check('eklenti: eşitleme yalnız Pro DEĞİLKEN ve yalnız abonelik ucunda çağrılır', substr_count($eklenti, '$this->syncStoreEntitlement(') === 1
    && preg_match('~if \(!\$isPro\) \{\s+\$isPro = \$this->syncStoreEntitlement\(\(int\) \$user->id\);~', $eklenti) === 1);
$sabit = (string) file_get_contents($root . '/config/constants.php');
check('ayarlar: anahtar yalnız secrets.php\'den okunur; hak adı pro', strpos($sabit, "'api_key' => \$secrets['revenuecat_api_key'] ?? ''") !== false && strpos($sabit, "'entitlements' => ['pro']") !== false);
