<?php
/**
 * 1.32.1 — ilk girişte eşzamanlı isteklerin aynı kişi için iki hesap açması.
 *
 * 2026-12-05 23:03:09'da yeni bir Google girişinde uygulama aynı saniyede üç istek gönderdi
 * (user/scan-quota + user/subscription × 2); sunucu aynı e-postayla iki Joomla hesabı açtı
 * (948 ve 949; kullanıcı adları "x" ve "x_1"), kimlik eşlemesi sonuncuya yazıldı, öteki sahipsiz kaldı.
 * Neden: authenticateUser() "kimlik yok → e-postayla ara → yok → oluştur" adımlarını kilitsiz yürütüyordu.
 *
 * Yarış, tek süreçli sınamada üretilemez; burada kilit adının kuralları ve kodun sırası (kilit → yeniden bak →
 * oluştur → eşle → bırak) sınanır.
 */

require_once $root . '/helpers/AuthHelper.php';

$A = 'NumisTRAuthHelper';

// ------------------------------------------------------------------ kilit adı ---
$ad = $A::provisionLockName('google-oauth2|123', 'Kisi@Example.com');
check('kilit adı: önek + sha1, MySQL sınırı (64) içinde', strpos($ad, 'numistr_prov_') === 0 && strlen($ad) === 53 && strlen($ad) <= 64
    && preg_match('~^numistr_prov_[0-9a-f]{40}$~', $ad) === 1);
check('kilit adı: e-postanın büyük / küçük harfi ve boşluğu fark etmez', $A::provisionLockName('google-oauth2|123', '  kisi@example.COM ') === $ad);
check('kilit adı: aynı e-postalı iki ayrı kimlik aynı kilide girer (hesaplar e-postayla eşlenir)', $A::provisionLockName('apple|999', 'kisi@example.com') === $ad);
check('kilit adı: farklı e-posta → farklı kilit', $A::provisionLockName('google-oauth2|123', 'baska@example.com') !== $ad);
check('kilit adı: e-posta yoksa sub kullanılır', $A::provisionLockName('auth0|abc', '') === 'numistr_prov_' . sha1('auth0|abc')
    && $A::provisionLockName('auth0|abc', '   ') === $A::provisionLockName('auth0|abc', '') && $A::provisionLockName('auth0|abd', '') !== $A::provisionLockName('auth0|abc', ''));
check('kilit adında e-posta ya da kimlik açık yazmaz', strpos($ad, 'kisi') === false && strpos($ad, 'google') === false);

// ---------------------------------------------------------------- kodun sırası ---
$kaynak = (string) file_get_contents($root . '/helpers/AuthHelper.php');
$bas    = strpos($kaynak, 'public function authenticateUser()');
$son    = strpos($kaynak, 'private function decodeJwtPayloadUnverified');
$govde  = substr($kaynak, $bas, $son - $bas);

$ilkBak   = strpos($govde, "\$userId = \$sub !== '' ? \$this->findUserIdBySubject(\$sub) : 0;");
$kilit    = strpos($govde, '$this->acquireProvisionLock(self::provisionLockName($sub, $email))');
$yeniden  = strpos($govde, '$userId = $this->findUserIdBySubject($sub);');
$eposta   = strpos($govde, '// 2) Yoksa e-postadan bul');
$olustur  = strpos($govde, '$this->createUserFromJWT($data, $email)');
$esle     = strpos($govde, '$this->rememberIdentity($sub, (int) $user->id, $email)');
$birak    = strpos($govde, '$this->releaseProvisionLock();');

check('sıra: kimliğe bak → (yoksa) kilit → kimliğe YENİDEN bak → e-postayla ara → oluştur → eşle → bırak',
    $ilkBak !== false && $kilit !== false && $yeniden !== false && $eposta !== false && $olustur !== false && $esle !== false && $birak !== false
    && $ilkBak < $kilit && $kilit < $yeniden && $yeniden < $eposta && $eposta < $olustur && $olustur < $esle && $esle < $birak);
check('kilit yalnız hesap bulunamayınca alınır (her istekte değil)', preg_match('~if \(\$userId <= 0\) \{\s+\$lock = \$this->acquireProvisionLock~', $govde) === 1
    && substr_count($govde, 'acquireProvisionLock(') === 1);
check('kilit her çıkış yolunda bırakılır (finally)', preg_match('~\} finally \{\s+//[^\n]*\n\s+\$this->releaseProvisionLock\(\);\s+\}~', $govde) === 1);
check('kilit MySQL adlandırılmış kilididir; zaman aşımında kilitsiz devam eder', strpos($kaynak, "'SELECT GET_LOCK(' . \$db->quote(\$name) . ', 5)'") !== false
    && strpos($kaynak, "'SELECT RELEASE_LOCK(' . \$db->quote(\$name) . ')'") !== false && strpos($kaynak, "provision-lock-timeout") !== false);
check('bırakma iki kez çağrılsa da tek kez çalışır (ad önce temizlenir)', preg_match('~\$name\s+= \$this->provisionLock;\s+\$this->provisionLock = \'\';~', $kaynak) === 1);
