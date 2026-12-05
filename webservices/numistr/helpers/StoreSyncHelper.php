<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Webservices.numistr
 *
 * @copyright   (C) 2026 NumisTR
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;

/**
 * 1.32.0 — mağaza hakkını RevenueCat'e sorarak eşitleme (BACKLOG M50).
 *
 * Sorun: uygulamada giriş yapmadan yapılan satın alma RevenueCat'e anonim kimlikle
 * (`$RCAnonymousID:…`) gider; webhook kullanıcıyı çözemez (`user_not_found`) ve Pro verilmez.
 * Kişi sonra giriş yapınca uygulama `logIn(sub)` çağırır, RevenueCat anonim kimliği o kimlikle
 * birleştirir; ama birleştirme anında webhook gelmez. Sunucu bir sonraki olaya (yenileme / bitiş)
 * dek o hesabı ücretsiz sayar.
 *
 * Standart (RevenueCat belgeleri, 2026-12-05): abonelik durumunun kaynağı
 * `GET /v1/subscribers/{app_user_id}` ucudur ("Gets the latest Customer Info…"); webhook'tan sonra da
 * bu ucun çağrılması önerilir. Burada: girişli kullanıcı `/v1/user/subscription` istediğinde sunucuda
 * Pro görünmüyorsa RevenueCat'e sorulur; etkin hak varsa Pro grubu verilir ve kayda geçer.
 *
 * Bilerek dar:
 *   - Yalnız HAK VERİR. Hak kaldırma webhook olaylarıyla (EXPIRATION…) sürer; RevenueCat'e
 *     ulaşılamaması, hata ya da zaman aşımı hiçbir hakkı değiştirmez.
 *   - Anahtar yoksa (secrets.php `revenuecat_api_key` boş) tamamen kapalıdır: davranış 1.31 ile aynı.
 *   - Kişi başına 5 dakikada bir, genelde saatte 300 sorgu; istek en çok 4 sn bekler.
 *   - Günlüğe ve kayda e-posta yazılmaz; RevenueCat'e yalnız kullanıcının Auth0 kimliği (`sub`) gider
 *     (uygulama aynı kimliği RevenueCat'e zaten veriyor). `X-Platform` başlığı gönderilmez
 *     (belge: bilgi amaçlı sorguda verilmez; `last_seen` değişmesin).
 *
 * @since  1.32.0
 */
class NumisTRStoreSyncHelper
{
    const LIMIT_GROUP = 'numistr_store_sync';
    const API_BASE    = 'https://api.revenuecat.com/v1/subscribers/';

    /** @var array */
    private $settings;

    /** @var callable  function(string $url, array $headers, int $timeout): array{status:int,body:string} */
    private $http;

    /** @var callable  function(string $group, string $key, string $window, int $max): bool */
    private $limiter;

    /** @var NumisTRStoreSyncStoreInterface */
    private $store;

    /** @var object  grantPro(int): bool */
    private $membership;

    public function __construct(array $config, ?callable $http = null, ?callable $limiter = null, ?NumisTRStoreSyncStoreInterface $store = null, $membership = null)
    {
        $this->settings = self::settings($config);
        $this->http     = $http ?: [$this, 'curlGet'];
        $this->limiter  = $limiter ?: function ($group, $key, $window, $max) use ($config) {
            $rl = new NumisTRRateLimiter($config);

            return $rl->checkWindowLimit($group, $key, $window, $max);
        };
        $this->store      = $store ?: new NumisTRStoreSyncStore();
        $this->membership = $membership ?: new NumisTRMembershipHelper($config);
    }

    /**
     * constants.php REVENUECAT → eşitleme ayarları (eksikse güvenli varsayılanlar).
     *
     * @return  array{api_key:string,entitlements:string[],allow_sandbox:bool,per_user_seconds:int,global_per_hour:int,timeout:int,max_subjects:int}
     */
    public static function settings(array $config)
    {
        $rc   = isset($config['REVENUECAT']) ? (array) $config['REVENUECAT'] : [];
        $sync = isset($rc['sync']) ? (array) $rc['sync'] : [];
        $ent  = [];

        foreach ((array) ($rc['entitlements'] ?? ['pro']) as $e) {
            $e = trim((string) $e);

            if ($e !== '') {
                $ent[] = $e;
            }
        }

        return [
            'api_key'          => trim((string) ($rc['api_key'] ?? '')),
            'entitlements'     => $ent ?: ['pro'],
            'allow_sandbox'    => !empty($rc['allow_sandbox']),
            'per_user_seconds' => max(60, (int) ($sync['per_user_seconds'] ?? 300)),
            'global_per_hour'  => max(1, (int) ($sync['global_per_hour'] ?? 300)),
            'timeout'          => min(10, max(1, (int) ($sync['timeout'] ?? 4))),
            'max_subjects'     => min(5, max(1, (int) ($sync['max_subjects'] ?? 3))),
        ];
    }

    public function isConfigured()
    {
        return $this->settings['api_key'] !== '';
    }

    // ===================================================================== saf kararlar ===

    /** Saf: istek adresi. Kimlik yol parçası olarak kodlanır (`apple|…` → `apple%7C…`). */
    public static function subscriberUrl($appUserId)
    {
        return self::API_BASE . rawurlencode((string) $appUserId);
    }

    /** Saf: RevenueCat zaman damgası (ISO 8601) → epoch; boş / geçersiz → null. */
    public static function parseTime($value)
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        $t = strtotime($value);

        return $t === false ? null : (int) $t;
    }

    /**
     * Saf: bu kimlik sorgulanır mı? Anonim RevenueCat kimlikleri ve boş değerler sorgulanmaz
     * (GET ucu olmayan müşteriyi OLUŞTURUR; yalnız uygulamanın zaten kullandığı kimlikler gider).
     */
    public static function isQueryableSubject($subject)
    {
        $s = trim((string) $subject);

        return $s !== '' && strlen($s) <= 191 && strpos($s, '$RCAnonymousID:') !== 0;
    }

    /**
     * Saf: RevenueCat `subscriber` nesnesinden karar.
     *
     * Etkin = istenen haklardan birinin bitişi yok (ömür boyu) ya da bitiş / ek süre gelecekte.
     * İade edilmiş abonelik ve (izin yoksa) deneme ortamı alımı hak vermez.
     *
     * @param   array     $subscriber      RevenueCat yanıtındaki `subscriber`
     * @param   string[]  $entitlementIds  Pro sayılan hak adları
     * @param   bool      $allowSandbox    Deneme ortamı (sandbox) alımı Pro versin mi
     * @param   int       $now             epoch
     *
     * @return  array{eligible:bool,reason:string,entitlement:string,product_id:string,expires_at:?string,environment:string,store:string,period_type:string}
     */
    public static function decide(array $subscriber, array $entitlementIds, $allowSandbox, $now)
    {
        $out = [
            'eligible' => false, 'reason' => 'no_entitlement', 'entitlement' => '', 'product_id' => '',
            'expires_at' => null, 'environment' => '', 'store' => '', 'period_type' => '',
        ];

        $entitlements  = isset($subscriber['entitlements']) && is_array($subscriber['entitlements']) ? $subscriber['entitlements'] : [];
        $subscriptions = isset($subscriber['subscriptions']) && is_array($subscriber['subscriptions']) ? $subscriber['subscriptions'] : [];
        $now           = (int) $now;

        foreach ($entitlementIds as $id) {
            if (!isset($entitlements[$id]) || !is_array($entitlements[$id])) {
                continue;
            }

            $e       = $entitlements[$id];
            $product = (string) ($e['product_identifier'] ?? '');
            $expires = self::parseTime($e['expires_date'] ?? null);
            $grace   = self::parseTime($e['grace_period_expires_date'] ?? null);
            $until   = $grace !== null && ($expires === null || $grace > $expires) ? $grace : $expires;
            $hasDate = array_key_exists('expires_date', $e) && $e['expires_date'] !== null && $e['expires_date'] !== '';

            // Tarih alanı dolu ama okunamıyorsa hak verilmez (bilinmeyen biçim "ömür boyu" sayılmaz).
            if ($hasDate && $expires === null) {
                $out = ['reason' => 'bad_date', 'entitlement' => (string) $id, 'product_id' => $product] + $out;
                continue;
            }

            $sub         = $product !== '' && isset($subscriptions[$product]) && is_array($subscriptions[$product]) ? $subscriptions[$product] : null;
            $environment = $sub === null || !array_key_exists('is_sandbox', $sub) ? 'UNKNOWN' : (!empty($sub['is_sandbox']) ? 'SANDBOX' : 'PRODUCTION');
            $row         = [
                'entitlement' => (string) $id,
                'product_id'  => $product,
                'expires_at'  => $until === null ? null : gmdate('Y-m-d H:i:s', $until),
                'environment' => $environment,
                'store'       => $sub !== null ? (string) ($sub['store'] ?? '') : '',
                'period_type' => $sub !== null ? (string) ($sub['period_type'] ?? '') : '',
            ];

            if ($until !== null && $until <= $now) {
                $out = ['eligible' => false, 'reason' => 'expired'] + $row + $out;
                continue;
            }

            if ($sub !== null && !empty($sub['refunded_at'])) {
                $out = ['eligible' => false, 'reason' => 'refunded'] + $row + $out;
                continue;
            }

            if (!$allowSandbox && $environment !== 'PRODUCTION') {
                $out = ['eligible' => false, 'reason' => $environment === 'SANDBOX' ? 'sandbox' : 'sandbox_unknown'] + $row + $out;
                continue;
            }

            return ['eligible' => true, 'reason' => 'active'] + $row + $out;
        }

        return $out;
    }

    /** Saf: kayıt kimliği. Aynı kullanıcı + ürün + bitiş için tek satır (yinelenen eşitleme satır çoğaltmaz). */
    public static function eventId($userId, $productId, $expiresAt)
    {
        return 'sync:' . (int) $userId . ':' . substr(sha1((string) $productId . '|' . (string) $expiresAt), 0, 16);
    }

    /** Saf: kayda yazılan gövde. Kimlik, e-posta ya da RevenueCat'in ham yanıtı girmez. */
    public static function eventPayload(array $decision, $at)
    {
        return (string) json_encode([
            'source'      => 'rest-sync',
            'entitlement' => (string) ($decision['entitlement'] ?? ''),
            'product_id'  => (string) ($decision['product_id'] ?? ''),
            'store'       => (string) ($decision['store'] ?? ''),
            'period_type' => (string) ($decision['period_type'] ?? ''),
            'environment' => (string) ($decision['environment'] ?? ''),
            'expires_at'  => $decision['expires_at'] ?? null,
            'synced_at'   => (string) $at,
        ]);
    }

    /**
     * Saf: pencere planı — kişi başına ve genel sayaçlar (checkWindowLimit'e verilecek).
     *
     * @return  array<int,array{key:string,window:string,max:int}>
     */
    public static function limitPlan($userId, $now, array $settings)
    {
        $now = (int) $now;

        return [
            ['key' => 'u:' . (int) $userId, 'window' => 'p' . (int) floor($now / $settings['per_user_seconds']), 'max' => 1],
            ['key' => 'all', 'window' => 'h' . gmdate('YmdH', $now), 'max' => (int) $settings['global_per_hour']],
        ];
    }

    // ============================================================================ akış ===

    /**
     * RevenueCat'ten müşteri kaydını okur.
     *
     * @return  array{status:int,subscriber:?array,error:string}  200 / 201 dışında `subscriber` null
     */
    public function fetchSubscriber($appUserId)
    {
        $res = call_user_func(
            $this->http,
            self::subscriberUrl($appUserId),
            ['Authorization: Bearer ' . $this->settings['api_key'], 'Accept: application/json'],
            $this->settings['timeout']
        );

        $status = (int) ($res['status'] ?? 0);

        if ($status !== 200 && $status !== 201) {
            // Yanıt gövdesi günlüğe girmez (kimlik içerebilir); yalnız durum kodu.
            return ['status' => $status, 'subscriber' => null, 'error' => 'http ' . $status];
        }

        $data = json_decode((string) ($res['body'] ?? ''), true);

        if (!is_array($data) || !isset($data['subscriber']) || !is_array($data['subscriber'])) {
            return ['status' => $status, 'subscriber' => null, 'error' => 'bad json'];
        }

        return ['status' => $status, 'subscriber' => $data['subscriber'], 'error' => ''];
    }

    /**
     * Kullanıcının mağaza hakkını RevenueCat'e sorar; etkinse Pro verir.
     *
     * @param   int       $userId  Joomla kullanıcı kimliği
     * @param   int|null  $now     epoch (test)
     *
     * @return  array{result:string,changed:bool,reason:string}
     *          result: off · throttled · no_identity · not_entitled · granted · error
     */
    public function syncUser($userId, $now = null)
    {
        $now = $now === null ? time() : (int) $now;
        $uid = (int) $userId;

        if ($uid <= 0 || !$this->isConfigured()) {
            return ['result' => 'off', 'changed' => false, 'reason' => $uid <= 0 ? 'no_user' : 'no_key'];
        }

        foreach (self::limitPlan($uid, $now, $this->settings) as $w) {
            if (!call_user_func($this->limiter, self::LIMIT_GROUP, $w['key'], $w['window'], $w['max'])) {
                return ['result' => 'throttled', 'changed' => false, 'reason' => $w['key'] === 'all' ? 'global' : 'user'];
            }
        }

        $subjects = [];

        foreach ((array) $this->store->subjects($uid, $this->settings['max_subjects']) as $s) {
            if (self::isQueryableSubject($s) && !in_array((string) $s, $subjects, true)) {
                $subjects[] = (string) $s;
            }
        }

        if (!$subjects) {
            return ['result' => 'no_identity', 'changed' => false, 'reason' => ''];
        }

        $error  = '';
        $reason = 'no_entitlement';

        foreach (array_slice($subjects, 0, $this->settings['max_subjects']) as $subject) {
            $f = $this->fetchSubscriber($subject);

            if ($f['subscriber'] === null) {
                $error = $f['error'];
                continue;
            }

            $d = self::decide($f['subscriber'], $this->settings['entitlements'], $this->settings['allow_sandbox'], $now);

            if (!$d['eligible']) {
                $reason = $d['reason'];
                continue;
            }

            $changed = (bool) $this->membership->grantPro($uid);
            $at      = gmdate('Y-m-d H:i:s', $now);

            $this->store->recordGrant([
                'event_id'    => self::eventId($uid, $d['product_id'], $d['expires_at']),
                'app_user_id' => $subject,
                'user_id'     => $uid,
                'product_id'  => $d['product_id'],
                'environment' => $d['environment'],
                'action'      => $changed ? 'grant_sync' : 'grant_sync_noop',
                'expires_at'  => $d['expires_at'],
                'payload'     => self::eventPayload($d, $at),
                'created_at'  => $at,
            ]);

            self::log('granted', 'user=' . $uid . ' changed=' . ($changed ? '1' : '0') . ' product=' . $d['product_id']
                . ' env=' . $d['environment'] . ' period=' . $d['period_type'] . ' until=' . (string) $d['expires_at']);

            return ['result' => 'granted', 'changed' => $changed, 'reason' => 'active'];
        }

        if ($error !== '') {
            self::log('error', 'user=' . $uid . ' ' . $error);

            return ['result' => 'error', 'changed' => false, 'reason' => $error];
        }

        return ['result' => 'not_entitled', 'changed' => false, 'reason' => $reason];
    }

    // ------------------------------------------------------------ varsayılan G/Ç ---

    /** @internal varsayılan HTTP istemcisi (yalnız GET; yönlendirme izlenmez; TLS doğrulaması açık) */
    public function curlGet($url, array $headers, $timeout)
    {
        try {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_HTTPGET        => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_TIMEOUT        => (int) $timeout,
                CURLOPT_CONNECTTIMEOUT => min(3, (int) $timeout),
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
            ]);
            $raw    = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

            return ['status' => $raw === false ? 0 : $status, 'body' => $raw === false ? '' : (string) $raw];
        } catch (\Throwable $e) {
            return ['status' => 0, 'body' => ''];
        }
    }

    /** Teşhis günlüğü (BillingController ile aynı kanal; kimlik ve e-posta yazılmaz). */
    private static function log($branch, $message)
    {
        try {
            Factory::getContainer()->get('logger')->info('[NumisTR-Billing] branch="store-sync-' . $branch . '" msg="' . $message . '"');
        } catch (\Throwable $e) {
            // no-op
        }
    }
}

/**
 * Eşitlemenin veri katmanı (testte sahtesi verilir).
 *
 * @since  1.32.0
 */
interface NumisTRStoreSyncStoreInterface
{
    /** @return string[]  Kullanıcının Auth0 kimlikleri (en son görülen önce) */
    public function subjects($userId, $limit);

    /** Hak verme kaydı (`numistr_billing_events`; aynı event_id yinelenirse güncellenir). */
    public function recordGrant(array $row);
}

/**
 * Varsayılan veri katmanı: Joomla veritabanı.
 *
 * @since  1.32.0
 */
class NumisTRStoreSyncStore implements NumisTRStoreSyncStoreInterface
{
    public function subjects($userId, $limit)
    {
        try {
            $db = Factory::getDbo();
            $db->setQuery(
                'SELECT ' . $db->quoteName('subject') . ' FROM ' . $db->quoteName('numistr_auth_identities')
                . ' WHERE ' . $db->quoteName('user_id') . ' = ' . (int) $userId
                . ' ORDER BY ' . $db->quoteName('last_seen_at') . ' DESC',
                0,
                max(1, (int) $limit)
            );

            return array_map('strval', (array) $db->loadColumn());
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function recordGrant(array $row)
    {
        try {
            $db = Factory::getDbo();
            $db->setQuery(
                'INSERT INTO ' . $db->quoteName('numistr_billing_events') . ' ('
                . $db->quoteName('event_id') . ', ' . $db->quoteName('event_type') . ', ' . $db->quoteName('app_user_id') . ', '
                . $db->quoteName('user_id') . ', ' . $db->quoteName('product_id') . ', ' . $db->quoteName('environment') . ', '
                . $db->quoteName('action') . ', ' . $db->quoteName('expires_at') . ', ' . $db->quoteName('payload') . ', '
                . $db->quoteName('created_at') . ') VALUES ('
                . $db->quote((string) $row['event_id']) . ', ' . $db->quote('SYNC') . ', ' . $db->quote((string) $row['app_user_id']) . ', '
                . (int) $row['user_id'] . ', ' . $db->quote((string) $row['product_id']) . ', ' . $db->quote((string) $row['environment']) . ', '
                . $db->quote((string) $row['action']) . ', ' . ($row['expires_at'] === null ? 'NULL' : $db->quote((string) $row['expires_at'])) . ', '
                . $db->quote((string) $row['payload']) . ', ' . $db->quote((string) $row['created_at'])
                . ') ON DUPLICATE KEY UPDATE '
                . $db->quoteName('user_id') . ' = ' . (int) $row['user_id'] . ', '
                . $db->quoteName('expires_at') . ' = ' . ($row['expires_at'] === null ? 'NULL' : $db->quote((string) $row['expires_at']))
            )->execute();
        } catch (\Throwable $e) {
            // kayıt yazılamazsa hak kararı değişmez
        }
    }
}
