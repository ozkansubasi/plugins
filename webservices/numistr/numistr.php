<?php
defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Session\Session;
use Joomla\CMS\User\User;

// Helper sınıflarını yükle (temel)
require_once __DIR__ . '/helpers/AuthHelper.php';
require_once __DIR__ . '/helpers/ImageSignHelper.php';

// JWT doğrulayıcı (Auth0 imza kontrolü) — yoksa AuthHelper log_only'ye düşer
if (file_exists(__DIR__ . '/helpers/JwtHelper.php')) {
    require_once __DIR__ . '/helpers/JwtHelper.php';
}

require_once __DIR__ . '/helpers/DatabaseHelper.php';
require_once __DIR__ . '/helpers/ResponseHelper.php';
require_once __DIR__ . '/helpers/RateLimiter.php';
require_once __DIR__ . '/helpers/TickerHelper.php';
require_once __DIR__ . '/helpers/ConfigParams.php';

// Görsel lisans kapısı (1.20.0) — numistr.php ve RecognitionController kullanır; yoksa davranış eskisi gibi.
if (file_exists(__DIR__ . '/helpers/ImageLicenseHelper.php')) {
    require_once __DIR__ . '/helpers/ImageLicenseHelper.php';
}

// Blog figür kısa kodu (1.24.2) — yazı ucunda figür kurar, özetlerden siler; yoksa davranış eskisi gibi.
if (file_exists(__DIR__ . '/helpers/ArticleFigureHelper.php')) {
    require_once __DIR__ . '/helpers/ArticleFigureHelper.php';
}

// Locations helper (optional - locations feature not fully deployed yet)
if (file_exists(__DIR__ . '/helpers/LocationsHelper.php')) {
    require_once __DIR__ . '/helpers/LocationsHelper.php';
}

// ---- Recognition helpers (optional - loaded on demand) ----
// Load only if files exist
if (file_exists(__DIR__ . '/helpers/QuotaHelper.php')) {
    require_once __DIR__ . '/helpers/QuotaHelper.php';
}
if (file_exists(__DIR__ . '/helpers/AnonTrialHelper.php')) {
    require_once __DIR__ . '/helpers/AnonTrialHelper.php';
}
// Auth0 Management API istemcisi (1.20.0) — VerificationResendHelper ve AccountDeletionHelper'dan ÖNCE.
if (file_exists(__DIR__ . '/helpers/Auth0ManagementClient.php')) {
    require_once __DIR__ . '/helpers/Auth0ManagementClient.php';
}
if (file_exists(__DIR__ . '/helpers/VerificationResendHelper.php')) {
    require_once __DIR__ . '/helpers/VerificationResendHelper.php';
}
// Hesap silme (1.20.0) — Auth0ManagementClient olmadan yüklenmez (kısmi deploy /v1'i düşürmesin).
if (file_exists(__DIR__ . '/helpers/WebHandoffHelper.php')) {
    require_once __DIR__ . '/helpers/WebHandoffHelper.php';
}
if (class_exists('Auth0ManagementClient') && file_exists(__DIR__ . '/helpers/AccountDeletionHelper.php')) {
    require_once __DIR__ . '/helpers/AccountDeletionHelper.php';
}
if (file_exists(__DIR__ . '/helpers/AiServiceHelper.php')) {
    require_once __DIR__ . '/helpers/AiServiceHelper.php';
}
if (file_exists(__DIR__ . '/controllers/RecognitionController.php')) {
    require_once __DIR__ . '/controllers/RecognitionController.php';
}
if (file_exists(__DIR__ . '/helpers/UniversityApplicationHelper.php')) {
    require_once __DIR__ . '/helpers/UniversityApplicationHelper.php';
}

// ---- Billing (RevenueCat webhook) - optional ----
if (file_exists(__DIR__ . '/helpers/MembershipHelper.php')) {
    require_once __DIR__ . '/helpers/MembershipHelper.php';
}
if (file_exists(__DIR__ . '/controllers/BillingController.php')) {
    require_once __DIR__ . '/controllers/BillingController.php';
}
// 1.32.0 (M50): mağaza hakkını RevenueCat'e sorarak eşitleme — MembershipHelper olmadan yüklenmez
// (kısmi deploy /v1'i düşürmesin).
if (class_exists('NumisTRMembershipHelper') && file_exists(__DIR__ . '/helpers/StoreSyncHelper.php')) {
    require_once __DIR__ . '/helpers/StoreSyncHelper.php';
}

// ---- Gorsel tamamlama hatti (yonetici uclari) - optional, all-or-nothing ----
if (file_exists(__DIR__ . '/helpers/GalleryAdminHelper.php')
    && file_exists(__DIR__ . '/controllers/GalleryAdminController.php')) {
    require_once __DIR__ . '/helpers/GalleryAdminHelper.php';
    require_once __DIR__ . '/controllers/GalleryAdminController.php';
}

// ---- Blog yazma (yonetici ucu, 1.23.0) - optional, all-or-nothing ----
if (file_exists(__DIR__ . '/helpers/BlogAdminHelper.php')
    && file_exists(__DIR__ . '/controllers/BlogAdminController.php')) {
    require_once __DIR__ . '/helpers/BlogAdminHelper.php';
    require_once __DIR__ . '/controllers/BlogAdminController.php';
}

// ---- AI dizini esitlemesi (yonetici ucu, 1.22.0) - optional, all-or-nothing ----
if (file_exists(__DIR__ . '/helpers/AiCatalogHelper.php')
    && file_exists(__DIR__ . '/controllers/AiSyncController.php')) {
    require_once __DIR__ . '/helpers/AiCatalogHelper.php';
    require_once __DIR__ . '/controllers/AiSyncController.php';
}

// ---- Katalog motif aramasi (ic uc, 1.15.0) - optional, all-or-nothing ----
if (file_exists(__DIR__ . '/helpers/MotifSearchHelper.php')
    && file_exists(__DIR__ . '/controllers/CatalogSearchController.php')) {
    require_once __DIR__ . '/helpers/MotifSearchHelper.php';
    require_once __DIR__ . '/controllers/CatalogSearchController.php';
}

// ---- Site aramasi (/v1/search, 1.26.0) - optional ----
if (file_exists(__DIR__ . '/helpers/SiteSearchHelper.php')) {
    require_once __DIR__ . '/helpers/SiteSearchHelper.php';
}

// ---- Sayfa videolari (1.30.0) - optional: yoksa yazi / yerlesim ucu videosuz doner ----
if (file_exists(__DIR__ . '/helpers/VideoHelper.php')) {
    require_once __DIR__ . '/helpers/VideoHelper.php';
}

// ---- Ilgili yazilar + gunun hikayesinin sikkesi (1.31.0) - optional: yoksa uclar bos liste / coin null ----
if (file_exists(__DIR__ . '/helpers/RelatedArticlesHelper.php')) {
    require_once __DIR__ . '/helpers/RelatedArticlesHelper.php';
}

// ---- Hikaye kartlari (1.35.0) - optional: yoksa /v1/stories bos liste, featured hikayesiz doner ----
if (file_exists(__DIR__ . '/helpers/StoryHelper.php')) {
    require_once __DIR__ . '/helpers/StoryHelper.php';
}

// ---- AI Assistant (ADR-003, Phase 1) - optional, all-or-nothing ----
// The controller is only loaded when every helper it depends on is present,
// so a partial upload can never take the rest of /v1 down (2026-07-08 lesson).
$numistrAssistantFiles = [
    __DIR__ . '/helpers/Assistant/AssistantSettings.php',
    __DIR__ . '/helpers/Assistant/LLMClient.php',
    __DIR__ . '/helpers/Assistant/AssistantQuota.php',
    __DIR__ . '/helpers/Assistant/AssistantAbuse.php',
    __DIR__ . '/helpers/Assistant/AssistantTools.php',
    __DIR__ . '/helpers/Assistant/AssistantCoreKb.php',
    __DIR__ . '/helpers/Assistant/AssistantGlossary.php',
    __DIR__ . '/controllers/AssistantController.php',
];
$numistrAssistantReady = file_exists(__DIR__ . '/config/assistant.php');

foreach ($numistrAssistantFiles as $numistrAssistantFile) {
    if (!file_exists($numistrAssistantFile)) {
        $numistrAssistantReady = false;
        break;
    }
}

if ($numistrAssistantReady) {
    foreach ($numistrAssistantFiles as $numistrAssistantFile) {
        require_once $numistrAssistantFile;
    }
}
unset($numistrAssistantFiles, $numistrAssistantFile, $numistrAssistantReady);

class PlgWebservicesNumistr extends CMSPlugin
{
    private $config;
    private $authHelper;
    private $dbHelper;
    private $responseHelper;
    private $rateLimiter;

    public function __construct(&$subject, $config = [])
    {
        parent::__construct($subject, $config);
        
        // Config dosyasını yükle
        $this->config = require __DIR__ . '/config/constants.php';

        // Paneldeki "Safe Cap" sabiti ezer (1.16.4; önceden alan hiçbir yere bağlı değildi)
        $this->config['SAFE_CAP'] = NumisTRConfigParams::safeCap(
            $this->params->get('safe_cap'),
            (int) $this->config['SAFE_CAP']
        );
        
        // Helper'ları başlat
        $this->authHelper = new NumisTRAuthHelper($this->config);
        $this->dbHelper = new NumisTRDatabaseHelper($this->config);
        $this->responseHelper = new NumisTRResponseHelper();
        NumisTRResponseHelper::$debug = !empty($this->config['DEBUG_MODE']);
        $this->rateLimiter = new NumisTRRateLimiter($this->config);
    }

    /**
     * Teşhis için basit log helper
     */
    private function dbg(string $branch, string $uri): void
    {
        try {
            $logger = Factory::getContainer()->get('logger');
            $logger->info('[NumisTR] uri="' . $uri . '" branch="' . $branch . '"');
        } catch (\Throwable $e) {
            // no-op
        }
    }

    /**
     * Protected endpoint için auth zorunluluğu kontrolü
     */
    private function requireAuth(): User
    {
        $user = $this->authHelper->authenticateUser();

        if ($user === null) {
            // 1.19.0: e-postası doğrulanmamış Auth0 hesabı ayrı kodla bildirilir; uygulama
            // doğrulama panelini gösterir (yoklama isteğine gerek kalmaz). Diğer durumlar aynı.
            $failure = $this->authHelper->getLastFailure();
            $this->responseHelper->sendError(
                401,
                'Unauthorized',
                'Valid API token required. Use: Authorization: Bearer {token}',
                $failure !== '' ? ['error_code' => $failure] : []
            );
            exit;
        }

        return $user;
    }

    /**
     * Rate limit kontrolü yap
     */
    /**
     * Rate limit oznesi: kimlik dogrulanmis istemcide jeton parmak izi, aksi halde IP.
     *
     * Neden jetonu DOGRULAMIYORUZ: burada amac kimlik degil, ayni istemciyi ayni
     * kovaya koymak. JWT dogrulamasi her katalog istegine maliyet ekler; jetonun
     * kendisi zaten kararli bir tanimlayicidir. Mobil operatorlerde binlerce
     * kullanici tek IP'nin arkasinda oldugu icin (CGNAT) yalniz IP'ye bakmak
     * mesru kullanicilari birbirinin kotasindan yerdi.
     */
    private function rateSubject(): string
    {
        $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if ($auth !== '' && stripos($auth, 'bearer ') === 0) {
            return 'tok:' . sha1(substr($auth, 7));
        }

        return 'ip:' . sha1($_SERVER['REMOTE_ADDR'] ?? '');
    }

    /**
     * @param string $errorCode Verilirse 429 gövdesine error_code + retry_after eklenir (1.20.0; ör. RATE_LIMITED).
     *                          Boşsa yanıt eskisiyle birebir aynı.
     */
    private function checkRateLimit(string $endpoint, ?int $maxRequests = null, string $errorCode = ''): void
    {
        if ($maxRequests === null) {
            $maxRequests = $this->config['RATE_LIMITS']['default'] ?? 60;
        }

        // Gunluk tavan (ADR-005): dakika bazli sinir sabirli bir kaziyiciyi
        // durdurmaz — dakikada 60 istekle gunde 86.400 istek yapilabilir.
        $dailyMax = (int) ($this->config['RATE_LIMITS']['daily_per_subject'] ?? 0);

        if ($dailyMax > 0 && !$this->rateLimiter->checkDailyLimit($this->rateSubject(), $dailyMax)) {
            $this->dbg('rate-daily-block', $endpoint);
            $this->responseHelper->sendError(
                429,
                'Too Many Requests',
                'Daily request limit reached (' . $dailyMax . '). Bulk extraction is not permitted; see the terms of use.',
                $errorCode !== '' ? ['error_code' => $errorCode, 'retry_after' => 86400 - (time() % 86400)] : []
            );
            exit;
        }

        if (!$this->rateLimiter->checkLimit($endpoint, $maxRequests)) {
            $remaining = $this->rateLimiter->getRemainingRequests($endpoint, $maxRequests);
            $this->responseHelper->sendError(
                429,
                'Too Many Requests',
                'Rate limit exceeded. Please try again later. Limit: ' . $maxRequests . '/minute',
                $errorCode !== '' ? ['error_code' => $errorCode, 'retry_after' => 60 - (time() % 60)] : []
            );
            exit;
        }
    }

    /**
     * Site uygulamasi koprusu (com_ajax) — ADR-003 Faz 2b, parca 7.
     *
     * Widget dogrudan /api/index.php'yi cagirdiginda istek Joomla API
     * uygulamasina duser; orada site oturum cerezi kimlik sayilmaz, yani
     * siteye giris yapmis kullanici asistanda ANONIM gorunur (dogrulandi:
     * /api/index.php/v1/user/profile giris yapmisken de 401 donuyor).
     *
     * Bu kopru istegi SITE uygulamasinda karsilar; orada oturum vardir, bu
     * yuzden AssistantController::resolveIdentity() uye/Pro kimligini
     * kendiliginden cozer. Kota/abuse/pre-filter zinciri ayni controller
     * icinde calistigi icin atlanmaz.
     *
     * URL: /index.php?option=com_ajax&group=webservices&plugin=numistr&format=json&task=...
     * NOT: group=webservices SART — webservices eklenti grubu site
     * uygulamasinda kendiliginden yuklenmez.
     */
    public function onAjaxNumistr()
    {
        $app    = Factory::getApplication();
        $task   = strtolower(trim((string) $app->input->getCmd('task', '')));
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        if (!class_exists('AssistantController')) {
            $this->responseHelper->sendError(503, 'Service Unavailable', 'Assistant not deployed');
            return;
        }

        $this->dbg('ajax-' . ($task !== '' ? $task : 'empty'), (string) ($_SERVER['REQUEST_URI'] ?? ''));

        switch ($task) {
            case 'assistant.chat':
                // CSRF: yalnizca JSON govde kabul edilir. Basit (form) cross-site
                // POST'lar boylece elenir; JSON istegi CORS on-kontrolu tetikler ve
                // ACAO "*" oldugu icin tarayici kimlik bilgisi (cerez) gondermez.
                if ($method !== 'POST') {
                    $this->responseHelper->sendError(405, 'Method Not Allowed', 'Use POST with JSON body');
                    return;
                }

                if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') === false) {
                    $this->responseHelper->sendError(415, 'Unsupported Media Type', 'Content-Type: application/json required');
                    return;
                }

                AssistantController::chat();
                return;

            case 'assistant.conversation':
                $id = (int) $app->input->getInt('id', 0);

                if ($id <= 0) {
                    $this->responseHelper->sendError(400, 'Bad Request', 'id required');
                    return;
                }

                AssistantController::conversation($id);
                return;

            case 'assistant.recognize':
                // multipart/form-data — JSON zorunlulugu burada gecerli degil.
                // CSRF: uc kimlik gerektirir ve tarama kotasi tuketir; cross-site
                // form POST'unu engellemek icin Joomla oturum jetonu istenir.
                if ($method !== 'POST') {
                    $this->responseHelper->sendError(405, 'Method Not Allowed', 'Use POST');
                    return;
                }

                // NOT: Session::checkToken() kullanilmaz — oturumu YENI olan
                // istemcide (curl, suresi dolmus oturum) Joomla ana sayfaya
                // YONLENDIRIR; widget o zaman JSON yerine HTML alir ve kullaniciya
                // anlamsiz bir hata gosterir. Jetonu elle karsilastirip temiz bir
                // 403 JSON donuyoruz (widget bunu "sayfayi yenileyin" mesajina cevirir).
                $token = Session::getFormToken();

                if (!$app->input->post->get($token, false, 'alnum') && !$app->input->get->get($token, false, 'alnum')) {
                    $this->responseHelper->sendError(403, 'Forbidden', 'Invalid or expired CSRF token');
                    return;
                }

                AssistantController::recognize();
                return;

            case 'assistant.conversations':
                AssistantController::conversations();
                return;

            case 'assistant.conversation.archive':
                $id = (int) $app->input->getInt('id', 0);

                if ($id <= 0) {
                    $this->responseHelper->sendError(400, 'Bad Request', 'id required');
                    return;
                }

                AssistantController::archiveConversation($id);
                return;

            case 'assistant.health':
                AssistantController::health();
                return;
        }

        $this->responseHelper->sendError(400, 'Bad Request', 'Unknown task');
    }

    /**
     * Ana route handler
     */
    public function onBeforeApiRoute($event): void
    {
        $app = Factory::getApplication();
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $this->dbg('entry', $uri);
		
		// ---- Recognition
		if (strpos($uri, '/v1/recognize') !== false) {
		  RecognitionController::recognize();
		  return;
		}

        // ===================== BILLING: /v1/billing/revenuecat ==============
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/billing/revenuecat(?:[/?#;]|$)~', $uri)) {
            $this->dbg('billing-revenuecat', $uri);

            if (!class_exists('BillingController')) {
                $this->responseHelper->sendError(503, 'Service Unavailable', 'Billing controller not deployed');
                return;
            }

            BillingController::revenueCatWebhook();
            return;
        }

        // ===================== GALLERY ADMIN: /v1/admin/gallery/* ==========
        // HMAC imzali (secrets.php gallery_admin_secret); sir yoksa 503.
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/admin/gallery/(targets|publish|rollback)(?:[/?#;]|$)~', $uri, $m)) {
            $this->dbg('gallery-admin-' . $m[1], $uri);

            if (!class_exists('GalleryAdminController')) {
                $this->responseHelper->sendError(503, 'Service Unavailable', 'Gallery admin not deployed');
                return;
            }

            GalleryAdminController::handle($m[1]);
            return;
        }

        // ===================== AI SYNC: /v1/admin/ai/catalog | hierarchy ===
        // HMAC imzali (secrets.php ai_sync_secret; galeri sirrindan AYRI); sir yoksa 503.
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/admin/ai/(catalog|hierarchy)(?:[/?#;]|$)~', $uri, $m)) {
            $this->dbg('ai-sync-' . $m[1], $uri);

            if (!class_exists('AiSyncController')) {
                $this->responseHelper->sendError(503, 'Service Unavailable', 'AI sync not deployed');
                return;
            }

            AiSyncController::handle($m[1]);
            return;
        }

        // ===================== BLOG ADMIN: /v1/admin/blog/article =========
        // HMAC imzali (secrets.php blog_admin_secret; galeri/AI sirlarindan AYRI); sir yoksa 503.
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/admin/blog/(article)(?:[/?#;]|$)~', $uri, $m)) {
            $this->dbg('blog-admin-' . $m[1], $uri);

            if (!class_exists('BlogAdminController')) {
                $this->responseHelper->sendError(503, 'Service Unavailable', 'Blog admin not deployed');
                return;
            }

            BlogAdminController::handle($m[1]);
            return;
        }

        // ===================== AI ASSISTANT: /v1/assistant/* ================
        // Must stay BEFORE the generic /v1/variants handlers.
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/assistant/(chat|health|export|recognize|conversations)(?:/(\d+))?(?:/(archive))?(?:[/?#;]|$)~', $uri, $m)) {
            $this->dbg('assistant-' . $m[1], $uri);

            if (!class_exists('AssistantController')) {
                $this->responseHelper->sendError(503, 'Service Unavailable', 'Assistant not deployed');
                return;
            }

            $convId  = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;
            $archive = isset($m[3]) && $m[3] === 'archive';

            if ($m[1] === 'chat') {
                AssistantController::chat();
            } elseif ($m[1] === 'recognize') {
                AssistantController::recognize();
            } elseif ($m[1] === 'health') {
                AssistantController::health();
            } elseif ($m[1] === 'export') {
                AssistantController::export();
            } elseif ($convId > 0 && $archive) {
                AssistantController::archiveConversation($convId);
            } elseif ($convId > 0) {
                AssistantController::conversation($convId);
            } else {
                AssistantController::conversations();
            }

            return;
        }

        // ===================== TICKER: /v1/ticker ===========================
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/ticker(?:[/?#;]|$)~', $uri)) {
            $this->handleTicker($uri);
            return;
        }

        // ===================== PING ========================================
        if (strpos($uri, '/v1/ping') !== false) {
            $this->dbg('ping', $uri);
            $this->responseHelper->sendJson(['ok' => true, 'pong' => time()]);
            return;
        }

        // ===================== USER PROFILE: /v1/user/profile ==============
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/user/profile(?:[/?#;]|$)~', $uri)) {
            $this->handleUserProfile($uri);
            return;
        }

        // ===================== USER SUBSCRIPTION: /v1/user/subscription ====
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/user/subscription(?:[/?#;]|$)~', $uri)) {
            $this->handleUserSubscription($uri);
            return;
        }

        // ===================== WEB HANDOFF: POST /v1/user/web-handoff (1.28.0) ==
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/user/web-handoff(?:[/?#;]|$)~', $uri)) {
            $this->handleWebHandoff($uri);
            return;
        }

        // ===================== USER DELETE: POST /v1/user/delete (1.20.0) ==
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/user/delete(?:[/?#;]|$)~', $uri)) {
            $this->handleUserDelete($uri);
            return;
        }

        // ===================== REGIONS LIST: /v1/regions ===================
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/regions(?:[/?#;]|$)~', $uri)) {
            $this->handleRegions($uri);
            return;
        }

        // ===================== LOCATIONS IMPORT (admin): POST /v1/locations/import =
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/locations/import(?:[/?#;]|$)~', $uri)) {
            $this->handleLocationsImport($uri);
            return;
        }

        // ===================== LOCATION ARTICLES: /v1/locations/{loc_id}/articles (1.31.0) =====
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/locations/([^/?#;]+)/articles(?:[/?#;]|$)~', $uri, $m)) {
            $this->handleLocationArticles($uri, $m[1]);
            return;
        }

        // ===================== LOCATION DETAIL: /v1/locations/{loc_id} =====
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/locations/([^/?#;]+)(?:[/?#;]|$)~', $uri, $m)) {
            $this->handleLocationDetail($uri, $m[1]);
            return;
        }

        // ===================== LOCATIONS BBOX LIST: /v1/locations ==========
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/locations(?:[/?#;]|$)~', $uri)) {
            $this->handleLocations($uri);
            return;
        }

        // ===================== MATERIALS LIST: /v1/materials ===============
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/materials(?:[/?#;]|$)~', $uri)) {
            $this->handleMaterials($uri);
            return;
        }

        // ===================== STATISTICS: /v1/stats =======================
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/stats(?:[/?#;]|$)~', $uri)) {
            $this->handleStats($uri);
            return;
        }

        // ===================== MOTIF COUNT (ic): /v1/variants/motif-count ==
        // X-NumisTR-KB korumali; /KB fizibilite kapisi + icerik hatti (1.15.0).
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/variants/motif-count(?:[/?#;]|$)~', $uri)) {
            $this->dbg('variants-motif-count', $uri);
            if (!class_exists('CatalogSearchController')) {
                $this->responseHelper->sendError(503, 'Service Unavailable', 'Motif search not deployed');
                return;
            }
            $this->checkRateLimit('facets', $this->config['RATE_LIMITS']['facets'] ?? 60);
            CatalogSearchController::motifCount();
            return;
        }

        // ===================== FACETS: /v1/variants/facets =================
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/variants/facets(?:[/?#;]|$)~', $uri)) {
            $this->handleVariantsFacets($uri);
            return;
        }

        // ===================== SITE SEARCH: /v1/search (1.26.0) ============
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/search(?:[/?#;]|$)~', $uri)) {
            $this->handleSiteSearch($uri);
            return;
        }

        // ===================== SUGGEST MINTS: /v1/suggest/mints ============
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/suggest/mints(?:[/?#;]|$)~', $uri)) {
            $this->handleSuggestMints($uri);
            return;
        }

        // ===================== SUGGEST AUTHORITIES: /v1/suggest/authorities =
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/suggest/authorities(?:[/?#;]|$)~', $uri)) {
            $this->handleSuggestAuthorities($uri);
            return;
        }

        // ===================== SCAN QUOTA: /v1/user/scan-quota =============
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/user/scan-quota(?:[/?#;]|$)~', $uri)) {
            $this->handleScanQuota($uri);
            return;
        }

        // ===================== ANON TRIAL QUOTA: /v1/anon/scan-quota (M17) ==
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/anon/scan-quota(?:[/?#;]|$)~', $uri)) {
            $this->handleAnonScanQuota($uri);
            return;
        }

        // ===================== RESEND VERIFICATION: POST /v1/auth/resend-verification (A23) ==
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/auth/resend-verification(?:[/?#;]|$)~', $uri)) {
            $this->handleResendVerification($uri);
            return;
        }

        // ===================== UNIVERSITY APPLICATION: /v1/university-application ======
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/university-application(?:[/?#;]|$)~', $uri)) {
            $this->handleUniversityApplication($uri);
            return;
        }

        // ===================== STORIES: /v1/stories (1.35.0) ===============
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/stories(?:[/?#;]|$)~', $uri)) {
            $this->handleStories($uri);
            return;
        }

        // ===================== ARTICLES: /v1/articles ======================
        // Featured article (daily rotation)
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/articles/featured(?:[/?#;]|$)~', $uri)) {
            $this->handleArticlesFeatured($uri);
            return;
        }

        // Blog categories
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/articles/categories(?:[/?#;]|$)~', $uri)) {
            $this->handleArticlesCategories($uri);
            return;
        }

        // Article detail
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/articles/([^/?#;]+)(?:[/?#;]|$)~', $uri, $m)) {
            $this->handleArticleDetail($uri, (int)$m[1]);
            return;
        }

        // Article list (paginated, optional category filter)
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/articles(?:[?#;]|$)~', $uri)) {
            $this->handleArticlesList($uri);
            return;
        }

        // ===================== RELATED ARTICLES: /v1/variants/{id}/articles (1.31.0) ============
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/variants/(\d+)/articles(?:[/?#;]|$)~', $uri, $m)) {
            $this->handleVariantArticles($uri, (int)$m[1]);
            return;
        }

        // ===================== IMAGES: /v1/variants/{id}/images ============
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/variants/([^/?#;]+)/images(?:[/?#;]|$)~', $uri, $m)) {
            $this->handleVariantImages($uri, (int)$m[1]);
            return;
        }

        // ===================== ITEM: /v1/variants/{key} ====================
        if (preg_match('~(?:/api)?(?:/index\.php)?/v1/variants/([^/?#;]+)~', $uri, $m)) {
            $this->handleVariantItem($uri, $m[1]);
            return;
        }

        // ===================== LIST: /v1/variants ==========================
        if ($this->isVariantsIndex($uri)) {
            $this->handleVariantsList($uri);
            return;
        }

        // ===================== NOT FOUND ===================================
        $this->dbg('none', $uri);
        $this->responseHelper->sendError(404, 'Endpoint not found');
    }

    // ========================================================================
    // ENDPOINT HANDLERS
    // ========================================================================

    /**
     * GET /v1/user/profile
     */
    private function handleUserProfile(string $uri): void
    {
        $this->dbg('user-profile', $uri);
        
        $user = $this->requireAuth();
        
        try {
            $isPro = $this->authHelper->hasProSubscription($user);
            
            $payload = [
                'data' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'name' => $user->name,
                    'email' => $user->email,
                    'subscription' => [
                        'type' => $isPro ? 'pro' : 'free',
                        'is_pro' => $isPro,
                    ],
                    'registered' => $user->registerDate,
                    'last_visit' => $user->lastvisitDate,
                ]
            ];

            $this->responseHelper->sendJson($payload, true); // A21: kullaniciya ozel yanit, paylasimli onbellege girmez

        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }

    /**
     * GET /v1/user/subscription
     */
    private function handleUserSubscription(string $uri): void
    {
        $this->dbg('user-subscription', $uri);
        
        $user = $this->requireAuth();
        
        try {
            $isPro = $this->authHelper->hasProSubscription($user);

            // 1.32.0 (M50): girişten önce yapılan mağaza satın alması webhook'ta hesaba bağlanamaz
            // (anonim RevenueCat kimliği). Sunucuda Pro görünmüyorsa RevenueCat'e sorulur; etkin hak
            // varsa Pro verilir. Yalnız hak verir; hata / zaman aşımı yanıtı ve hakları değiştirmez.
            if (!$isPro) {
                $isPro = $this->syncStoreEntitlement((int) $user->id);
            }

            // Kaynak + bitiş tarihi. Pro yetkisi Joomla GRUP üyeliğinden geliyor ve
            // grupta tarih yok; web (iyzico) aboneliğinin tarihi
            // numistr_subscriptions.current_period_end'de duruyor. Mağaza (App Store /
            // Play) aboneliklerinin tarihi RevenueCat tarafında, burada YOK -> null.
            // Üniversite grubundan gelen ücretsiz Pro'da da satır yoktur -> null.
            $sub = $isPro ? $this->findWebSubscription((int) $user->id) : null;

            $payload = [
                'data' => [
                    'type' => $isPro ? 'pro' : 'free',
                    'is_pro' => $isPro,
                    'source' => $sub['source'] ?? null,
                    'plan' => $sub['plan'] ?? null,
                    'status' => $sub['status'] ?? null,
                    'expires_at' => $sub['expires_at'] ?? null,
                    // ADR-006: bayraklar paywall'daki kademe sözleriyle BİREBİR aynı dili
                    // konuşur. Eski set (unlimited_access / download_images /
                    // advanced_filters / favorites) hiçbir istemci tarafından okunmuyordu
                    // ve paywall'la örtüşmüyordu — iki taraf farklı bir ürün tarif ediyordu.
                    // 'favorites' => $isPro ÖZELLİKLE yanlıştı: favoriler ücretsiz kademede
                    // de var, yalnızca 10 ile sınırlı.
                    'features' => [
                        'high_capacity_recognition' => $isPro,
                        'unlimited_favorites' => $isPro,
                        'unlimited_collections' => $isPro,
                        'ai_assistant_pro' => $isPro,
                        'high_res_images' => $isPro,
                        'offline_access' => $isPro,
                    ],
                    // Ücretsiz kademe tavanları; istemci bunları sabit kodlamak yerine
                    // okuyabilsin diye açıkça yayımlanıyor (-1 = sınırsız).
                    'limits' => [
                        'favorites' => $isPro ? -1 : 10,
                        'collections' => $isPro ? -1 : 1,
                    ]
                ]
            ];

            $this->responseHelper->sendJson($payload, true); // A21: kullaniciya ozel yanit, paylasimli onbellege girmez

        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }

    /**
     * 1.32.0 (M50): mağaza hakkını RevenueCat'ten sorar; etkinse Pro verir.
     * Ayrıntı ve sınırlar: NumisTRStoreSyncHelper.
     *
     * @return bool  Bu istekte Pro verildiyse (ya da hak etkin bulunduysa) true
     */
    private function syncStoreEntitlement(int $userId): bool
    {
        if ($userId <= 0 || !class_exists('NumisTRStoreSyncHelper')) {
            return false;
        }

        try {
            $sync = new NumisTRStoreSyncHelper($this->config);

            if (!$sync->isConfigured()) {
                return false;
            }

            $res = $sync->syncUser($userId);

            return ($res['result'] ?? '') === 'granted';
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Kullanıcının web (iyzico) aboneliğinden kaynak/plan/durum/bitiş tarihi.
     *
     * Neden `status` ile süzülmüyor: iyzico İPTALLERDE webhook göndermiyor
     * (destek teyidi 27.08.2026), bu yüzden `status` tek başına güvenilir değil ve
     * kira (lease) modelinde asıl doğruluk kaynağı `current_period_end`. İptal edilmiş
     * ama dönemi bitmemiş abonelik hâlâ geçerlidir; en güncel dönem sonu döndürülür.
     *
     * Tarih geçmişte olabilir (housekeeping cron'u henüz süpürmemişse): burada
     * gizlenmiyor, olduğu gibi + `status` ile veriliyor; gösterme kararı istemcinin.
     *
     * @return array{source:string,plan:string,status:string,expires_at:?string}|null
     */
    private function findWebSubscription(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        try {
            $db = Factory::getDbo();
            $query = $db->getQuery(true)
                ->select($db->quoteName(['source', 'plan', 'status', 'current_period_end']))
                ->from($db->quoteName('numistr_subscriptions'))
                ->where($db->quoteName('user_id') . ' = ' . (int) $userId)
                ->order($db->quoteName('current_period_end') . ' DESC');

            $db->setQuery($query, 0, 1);
            $row = $db->loadAssoc();

            if (!$row) {
                return null;
            }

            $end = $row['current_period_end'] ?? null;

            return [
                'source' => (string) ($row['source'] ?? ''),
                'plan' => (string) ($row['plan'] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
                'expires_at' => ($end && $end !== $db->getNullDate()) ? (string) $end : null,
            ];
        } catch (\Throwable $e) {
            // Tablo yoksa (kurulmamış) ya da sorgu hata verirse uç çökmez: Pro bilgisi
            // zaten grup üyeliğinden geliyor, tarih yalnızca süslemedir.
            $this->dbg('user-subscription-lookup', $e->getMessage());

            return null;
        }
    }

    /**
     * GET /v1/regions
     */
    private function handleRegions(string $uri): void
    {
        $this->dbg('regions', $uri);
        
        try {
            $db = Factory::getDbo();
            
            $allowedCatIds = $this->dbHelper->getAllowedCatIds($db, $this->config['ROOT_CAT_ID']);
            if (empty($allowedCatIds)) {
                $this->responseHelper->sendJson(['data' => []]);
                return;
            }

            $query = $db->getQuery(true)
                ->select([
                    $db->quoteName('id'),
                    $db->quoteName('title'),
                    $db->quoteName('alias'),
                    $db->quoteName('description'),
                ])
                ->from($db->quoteName('#__categories'))
                ->where($db->quoteName('id') . ' IN (' . implode(',', $allowedCatIds) . ')')
                ->where($db->quoteName('id') . ' != ' . (int)$this->config['ROOT_CAT_ID'])
                ->where($db->quoteName('published') . ' = 1')
                ->order($db->quoteName('lft') . ' ASC');

            $db->setQuery($query);
            $regions = $db->loadAssocList() ?: [];

            $data = array_map(function($r) {
                return [
                    'id' => (int)$r['id'],
                    'name' => $r['title'],
                    'code' => $r['alias'],
                    'description' => strip_tags($r['description'] ?? ''),
                ];
            }, $regions);

            $this->responseHelper->sendJson(['data' => $data]);

        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }

    /**
     * GET /v1/locations
     * Lightweight map pins inside a bounding box.
     *
     * Params (either style):
     *   - bbox=swLat,swLng,neLat,neLng
     *   - ne_lat, ne_lng, sw_lat, sw_lng   (legacy get_points.php compatible)
     *   - lang=tr|en (default tr), limit (max 5000), only_coins=1, region={code}
     */
    private function handleLocations(string $uri): void
    {
        $this->dbg('locations-list', $uri);

        $this->checkRateLimit('locations', $this->config['RATE_LIMITS']['default'] ?? 60);

        try {
            $app  = Factory::getApplication();
            $lang = ($app->input->getString('lang', 'tr') === 'en') ? 'en' : 'tr';

            // Parse bbox (comma form takes precedence, else ne_/sw_ params)
            $swLat = $swLng = $neLat = $neLng = null;
            $bbox = trim((string)$app->input->getString('bbox', ''));
            if ($bbox !== '') {
                $p = array_map('trim', explode(',', $bbox));
                if (count($p) === 4) {
                    [$swLat, $swLng, $neLat, $neLng] = [(float)$p[0], (float)$p[1], (float)$p[2], (float)$p[3]];
                }
            } else {
                $neLat = (float)$app->input->get('ne_lat', 0, 'FLOAT');
                $neLng = (float)$app->input->get('ne_lng', 0, 'FLOAT');
                $swLat = (float)$app->input->get('sw_lat', 0, 'FLOAT');
                $swLng = (float)$app->input->get('sw_lng', 0, 'FLOAT');
            }

            if (!$swLat || !$swLng || !$neLat || !$neLng) {
                $this->responseHelper->sendError(400, 'Bad Request', 'bbox required: bbox=swLat,swLng,neLat,neLng (or ne_/sw_ params)');
                return;
            }
            // Normalize swapped corners
            if ($swLat > $neLat) { [$swLat, $neLat] = [$neLat, $swLat]; }
            if ($swLng > $neLng) { [$swLng, $neLng] = [$neLng, $swLng]; }

            $opts = [
                'limit'      => (int)$app->input->get('limit', 2000, 'INT'),
                'only_coins' => filter_var($app->input->getString('only_coins', '0'), FILTER_VALIDATE_BOOLEAN),
                'region'     => trim((string)$app->input->getString('region', '')),
            ];

            $helper = new NumisTRLocationsHelper($this->config);
            $pins = $helper->getByBbox($swLat, $swLng, $neLat, $neLng, $lang, $opts);

            $this->responseHelper->sendJson([
                'data' => $pins,
                'meta' => ['count' => count($pins), 'lang' => $lang],
            ]);

        } catch (\Throwable $e) {
            $this->dbg('locations-error', $e->getMessage());
            $this->responseHelper->sendError(500, 'Internal server error', !empty($this->config['DEBUG_MODE']) ? $e->getMessage() : 'Unable to fetch locations');
        }
    }

    /**
     * GET /v1/locations/{loc_id}
     * Full content for a single ancient settlement (e.g. LOC-0017), language-aware.
     */
    private function handleLocationDetail(string $uri, string $locId): void
    {
        $this->dbg('locations-detail', $uri);

        $this->checkRateLimit('locations', $this->config['RATE_LIMITS']['default'] ?? 60);

        try {
            $app  = Factory::getApplication();
            $lang = ($app->input->getString('lang', 'tr') === 'en') ? 'en' : 'tr';

            $locId = strtoupper(trim($locId));
            if (!preg_match('/^LOC-\d{1,6}$/', $locId)) {
                $this->responseHelper->sendError(400, 'Bad Request', 'Invalid location id (expected LOC-NNNN)');
                return;
            }

            $helper = new NumisTRLocationsHelper($this->config);
            $detail = $helper->getDetail($locId, $lang);

            if ($detail === null) {
                $this->responseHelper->sendError(404, 'Resource not found');
                return;
            }

            // 1.30.0: yerleşimin site makalesine bağlı YouTube videoları (il kancalı kısa videoların çoğu yerleşim sayfasına bağlı)
            $detail['videos'] = class_exists('NumisTRVideos') && !empty($detail['article_id'])
                ? NumisTRVideos::forArticle((int)$detail['article_id'], $lang, rtrim(Uri::root(), '/'))
                : [];

            $this->responseHelper->sendJson(['data' => $detail]);

        } catch (\Throwable $e) {
            $this->dbg('location-detail-error', $e->getMessage());
            $this->responseHelper->sendError(500, 'Internal server error', !empty($this->config['DEBUG_MODE']) ? $e->getMessage() : 'Unable to fetch location');
        }
    }

    /**
     * GET /v1/locations/{loc_id}/articles?lang=tr|en&limit=3  (1.31.0, uygulama harita bilgi ekranı)
     * Yerleşimin hikâyeleri: yerleşimin darphanelerine (eşleme tablosu) yer etiketiyle bağlı blog yazıları
     * (sitedeki "Kentten söz eden yazılar" ile aynı bağ; sıra mod_numistr_ilgili 1.4.1). Bağ yoksa boş dizi.
     */
    private function handleLocationArticles(string $uri, string $locId): void
    {
        $this->dbg('locations-articles', $uri);

        $this->checkRateLimit('locations', $this->config['RATE_LIMITS']['default'] ?? 60);

        try {
            $app   = Factory::getApplication();
            $lang  = ($app->input->getString('lang', 'tr') === 'en') ? 'en' : 'tr';
            $locId = strtoupper(trim($locId));

            if (!preg_match('/^LOC-\d{1,6}$/', $locId)) {
                $this->responseHelper->sendError(400, 'Bad Request', 'Invalid location id (expected LOC-NNNN)');
                return;
            }

            $db = Factory::getDbo();
            $tr = $db->setQuery($db->getQuery(true)
                ->select($db->quoteName('article_id_tr'))
                ->from($db->quoteName('locations'))
                ->where($db->quoteName('loc_id') . ' = ' . $db->quote($locId)))->loadResult();

            if ($tr === null) {
                $this->responseHelper->sendError(404, 'Resource not found');
                return;
            }

            $items = class_exists('NumisTRRelatedArticles')
                ? NumisTRRelatedArticles::forLocation((int)$tr, $lang, NumisTRRelatedArticles::sinir($app->input->getInt('limit', 3)))
                : [];

            $this->responseHelper->sendJson(['data' => $items]);
        } catch (\Throwable $e) {
            $this->dbg('location-articles-error', $e->getMessage());
            $this->responseHelper->sendError(500, 'Internal server error', !empty($this->config['DEBUG_MODE']) ? $e->getMessage() : 'Unable to fetch articles');
        }
    }

    /**
     * POST /v1/locations/import   (admin only — Super User token)
     * Batch upsert of ancient-settlement rows by loc_id.
     * Body (JSON): { "rows": [ { "loc_id": "LOC-0017", "name_tr": "...", ... }, ... ] }
     * Used by the n8n consolidation workflow to push TR+EN content into `locations`.
     */
    private function handleLocationsImport(string $uri): void
    {
        $this->dbg('locations-import', $uri);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->responseHelper->sendError(405, 'Method Not Allowed', 'Use POST');
            return;
        }

        $user = $this->requireAuth();
        if (!$user->authorise('core.admin')) {
            $this->responseHelper->sendError(403, 'Forbidden', 'Admin privileges required');
            return;
        }

        try {
            $raw  = file_get_contents('php://input') ?: '';
            $body = json_decode($raw, true);
            $rows = $body['rows'] ?? (is_array($body) ? $body : null);

            if (!is_array($rows) || empty($rows)) {
                $this->responseHelper->sendError(400, 'Bad Request', 'JSON body must contain a non-empty "rows" array');
                return;
            }
            if (count($rows) > 200) {
                $this->responseHelper->sendError(400, 'Bad Request', 'Max 200 rows per batch');
                return;
            }

            $helper = new NumisTRLocationsHelper($this->config);
            $inserted = 0; $updated = 0; $errors = [];

            foreach ($rows as $i => $row) {
                try {
                    $res = $helper->upsert((array)$row);
                    if ($res === 'inserted') { $inserted++; } else { $updated++; }
                } catch (\Throwable $e) {
                    $errors[] = ['index' => $i, 'loc_id' => $row['loc_id'] ?? null, 'error' => $e->getMessage()];
                }
            }

            $this->responseHelper->sendJson([
                'data' => [
                    'inserted' => $inserted,
                    'updated'  => $updated,
                    'failed'   => count($errors),
                    'errors'   => $errors,
                ],
            ]);

        } catch (\Throwable $e) {
            $this->dbg('locations-import-error', $e->getMessage());
            $this->responseHelper->sendError(500, 'Internal server error', !empty($this->config['DEBUG_MODE']) ? $e->getMessage() : 'Import failed');
        }
    }

    /**
     * GET /v1/materials
     */
    private function handleMaterials(string $uri): void
    {
        $this->dbg('materials', $uri);
        $this->responseHelper->sendJson(['data' => $this->config['MATERIALS_LIST']]);
    }

    /**
     * GET /v1/stats
     */
    private function handleStats(string $uri): void
    {
        $this->dbg('stats', $uri);
        
        // Rate limiting - Stats endpoint için özel limit
        $this->checkRateLimit('stats', $this->config['RATE_LIMITS']['stats']);
        
        try {
            // Cache kontrol
            $cacheKey = 'stats_data';
            $cache = Factory::getCache('numistr_api', 'callback');
            $cache->setLifeTime($this->config['CACHE']['ttl_stats']);
            
            $payload = $cache->get(function() {
                $db = Factory::getDbo();
                
                $allowedCatIds = $this->dbHelper->getAllowedCatIds($db, $this->config['ROOT_CAT_ID']);
                if (empty($allowedCatIds)) {
                    return ['data' => [
                        'total_variants' => 0,
                        'total_regions' => 0,
                        'total_mints' => 0,
                        'total_images' => 0,
                    ]];
                }
                
                $allowedCatIdsSql = implode(',', array_map('intval', $allowedCatIds));

                // Total variants
                $query = $db->getQuery(true)
                    ->select('COUNT(*)')
                    ->from($db->quoteName('#__content'))
                    ->where($db->quoteName('catid') . ' IN (' . $allowedCatIdsSql . ')')
                    ->where($db->quoteName('state') . ' = 1');
                $db->setQuery($query);
                $totalVariants = (int)$db->loadResult();

                // Total regions
                $totalRegions = count($allowedCatIds) - 1;

                // Total mints
                $fvTableName = $this->dbHelper->resolveFieldsValuesTable($db);
                $mintFieldId = $this->dbHelper->fid('mint_name');
                
                $mintSql = "
                    SELECT COUNT(DISTINCT 
                        LOWER(
                            COALESCE(
                                NULLIF(TRIM(v.mint_name), ''),
                                NULLIF(TRIM(fv.value), '')
                            )
                        )
                    ) 
                    FROM " . $db->quoteName('o_numistr_variants_public', 'v') . "
                    INNER JOIN " . $db->quoteName('#__content', 'ct') . " 
                        ON ct.id = v.article_id
                    LEFT JOIN " . $db->quoteName($fvTableName, 'fv') . "
                        ON fv.item_id = CAST(v.article_id AS CHAR) COLLATE utf8mb4_unicode_ci
                        AND fv.field_id = " . (int)$mintFieldId . "
                    WHERE ct.catid IN (" . $allowedCatIdsSql . ")
                        AND ct.state = 1
                        AND (
                            (v.mint_name IS NOT NULL AND v.mint_name != '')
                            OR (fv.value IS NOT NULL AND fv.value != '')
                        )
                ";
                $db->setQuery($mintSql);
                $totalMints = (int)$db->loadResult();

                // Total images
                $query = $db->getQuery(true)
                    ->select('COUNT(*)')
                    ->from($db->quoteName('coins_images'));
                $db->setQuery($query);
                $totalImages = (int)$db->loadResult();

                return [
                    'data' => [
                        'total_variants' => $totalVariants,
                        'total_regions' => $totalRegions,
                        'total_mints' => $totalMints,
                        'total_images' => $totalImages,
                    ]
                ];
            }, [], $cacheKey);

            $this->responseHelper->sendJson($payload);

        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }

    /**
     * GET /v1/ticker
     * News ticker endpoint for mint names and regional content
     *
     * Query Parameters:
     *   - category: Category alias (default: 'darphane-isimleri')
     *   - region: Region code filter (default: 'all')
     *   - limit: Number of items (default: 50, max: 200)
     *   - random: Randomize order (default: true)
     */
    private function handleTicker(string $uri): void
    {
        $this->dbg('ticker', $uri);

        // Rate limiting - Ticker endpoint için özel limit
        $this->checkRateLimit('ticker', $this->config['RATE_LIMITS']['default']);

        try {
            // Query parametrelerini al
            // category_id varsa onu kullan, yoksa varsayılan 46 (Ticker Info kategorisi)
            $categoryId = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 46;
            $categoryAlias = $_GET['category'] ?? null;
            $region = $_GET['region'] ?? 'all';
            $language = $_GET['language'] ?? '*'; // Language filter: tr-TR, en-GB, or * for all
            $limit = min((int) ($_GET['limit'] ?? 50), 200); // Max 200 items
            $random = isset($_GET['random']) ? filter_var($_GET['random'], FILTER_VALIDATE_BOOLEAN) : true;
            $debug = isset($_GET['debug']) ? filter_var($_GET['debug'], FILTER_VALIDATE_BOOLEAN) : false;

            // TickerHelper'ı başlat
            $tickerHelper = new NumisTRTickerHelper($this->config);

            // Ticker items'ları getir
            $items = $tickerHelper->getTickerItems([
                'category_id' => $categoryId,
                'category_alias' => $categoryAlias,
                'region' => $region,
                'language' => $language,
                'limit' => $limit,
                'random' => $random,
                'cache' => 86400, // 24 h: ticker makaleleri nadiren değişir, soğuk önbellek istemcide bekleme demek
                'debug' => $debug
            ]);

            // Response formatla
            $response = [
                'data' => [
                    'items' => $items,
                    'count' => count($items),
                    'region' => $region,
                    'language' => $language,
                    'category' => $categoryAlias,
                    'randomized' => $random
                ],
                'meta' => [
                    'total_available' => count($items),
                    'limit_applied' => $limit
                ]
            ];

            $this->responseHelper->sendJson($response);

        } catch (\Throwable $e) {
            $this->dbg('ticker-error', $e->getMessage());
            $this->responseHelper->sendError(
                500,
                'Ticker error',
                !empty($this->config['DEBUG_MODE']) ? $e->getMessage() : 'Unable to fetch ticker data'
            );
        }
    }

    /**
     * GET /v1/variants
     */
    private function handleVariantsList(string $uri): void
    {
        $this->dbg('variants-index', $uri);
        // 1.25.0 (M36): 429'da error_code + retry_after (+ Retry-After başlığı); uygulama kısa bekleyip yeniden dener.
        $this->checkRateLimit('catalog', $this->config['RATE_LIMITS']['catalog'] ?? 60, 'RATE_LIMITED');
        
        try {
            $app = Factory::getApplication();
            $db = Factory::getDbo();
            $vTbl = $db->quoteName('o_numistr_variants_public', 'v');
            $cTbl = $db->quoteName('#__content', 'ct');

            // Parametreler
            $perPage = max(1, min((int)$app->input->get('per_page', 20), 32));
            $page = max(1, (int)$app->input->get('page', 1));
            $offset = ($page - 1) * $perPage;

            $modeParam = strtolower((string)$app->input->get('mode', ''));
            $onlyParam = strtolower((string)$app->input->get('only', ''));
            $countOnly = ($modeParam === 'count' || $onlyParam === 'count');

            $sortParam = strtolower((string)$app->input->get('sort', 'uid_asc'));

            // Filtreler
            $filter = (array)$app->input->get('filter', [], 'ARRAY');
            $regionF = isset($filter['region']) ? trim((string)$filter['region']) : '';
            $materialF = isset($filter['material']) ? trim((string)$filter['material']) : '';
            $mintF = isset($filter['mint']) ? trim((string)$filter['mint']) : '';
            $authorityF = isset($filter['authority']) ? trim((string)$filter['authority']) : '';
            $yearFromF = isset($filter['year_from']) ? (int)$filter['year_from'] : null;
            $yearToF = isset($filter['year_to']) ? (int)$filter['year_to'] : null;
            $hasImagesFStr = isset($filter['has_images']) ? strtolower((string)$filter['has_images']) : '';
            $hasImagesF = in_array($hasImagesFStr, ['1','true','yes'], true);

            // Guardrails
			if (!$countOnly) {
				if ($materialF !== '' && $mintF === '' && $authorityF === '' && $regionF === '' && $yearFromF === null && $yearToF === null) {
					$this->responseHelper->sendError(400, 'Query too broad', 'filter[material] tek başına kullanılamaz. Lütfen bölge, darphane veya yıl ekleyin.');
					return;
				}
				// Region tek başına artık izin veriliyor - bu blok silindi
			}

            // İzin verilen kategoriler
            $allowedCatIds = $this->dbHelper->getAllowedCatIds($db, $this->config['ROOT_CAT_ID']);
            if (empty($allowedCatIds)) {
                $this->responseHelper->sendJson(['data'=>[], 'meta'=>['total'=>0,'page'=>1,'per_page'=>$perPage], 'links'=>['next'=>null,'prev'=>null]]);
                return;
            }
            $allowedCatIdsSql = implode(',', array_map('intval', $allowedCatIds));

            // Fields table
            $fvTableName = $this->dbHelper->resolveFieldsValuesTable($db);
            $fvTbl = function(string $alias) use ($db, $fvTableName) {
                return $db->quoteName($fvTableName, $alias);
            };

            // Field IDs
            $matFieldId = $this->dbHelper->fid('material');
            $mintFieldId = $this->dbHelper->fid('mint_name');
            $authFieldId = $this->dbHelper->fid('authority_name');

            // Base query
            $qBase = $db->getQuery(true)
                ->from($vTbl)
                ->join('INNER', $cTbl . ' ON ' . $db->quoteName('ct.id') . ' = ' . $db->quoteName('v.article_id')
                    . ' AND ' . $db->quoteName('ct.catid') . ' IN (' . $allowedCatIdsSql . ')'
                    . ' AND ' . $db->quoteName('ct.state') . ' = 1');

            // COUNT
            $qCount = clone $qBase;
            $qCount->clear('select')->select('COUNT(*)');

            // SELECT
            $q = clone $qBase;
            $q->clear('select')->select('v.*');

            // Joins
            if ($materialF !== '' && $matFieldId !== null) {
                $q->select($db->quoteName('fv_mat.value', 'material_value'))
                  ->join('LEFT', $fvTbl('fv_mat') . ' ON ' . $db->quoteName('fv_mat.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci' 
                    . ' AND ' . $db->quoteName('fv_mat.field_id') . ' = ' . (int)$matFieldId);
                $qCount->join('LEFT', $fvTbl('fv_mat') . ' ON ' . $db->quoteName('fv_mat.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci' 
                    . ' AND ' . $db->quoteName('fv_mat.field_id') . ' = ' . (int)$matFieldId);
            } else { 
                $q->select('NULL AS ' . $db->quoteName('material_value')); 
            }

            if ($mintF !== '' && $mintFieldId !== null) {
                $q->select($db->quoteName('fv_mint.value', 'mint_value'))
                  ->join('LEFT', $fvTbl('fv_mint') . ' ON ' . $db->quoteName('fv_mint.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci' 
                    . ' AND ' . $db->quoteName('fv_mint.field_id') . ' = ' . (int)$mintFieldId);
                $qCount->join('LEFT', $fvTbl('fv_mint') . ' ON ' . $db->quoteName('fv_mint.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci' 
                    . ' AND ' . $db->quoteName('fv_mint.field_id') . ' = ' . (int)$mintFieldId);
            } else { 
                $q->select('NULL AS ' . $db->quoteName('mint_value')); 
            }

            if ($authorityF !== '' && $authFieldId !== null) {
                $q->select($db->quoteName('fv_auth.value', 'authority_value'))
                  ->join('LEFT', $fvTbl('fv_auth') . ' ON ' . $db->quoteName('fv_auth.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci' 
                    . ' AND ' . $db->quoteName('fv_auth.field_id') . ' = ' . (int)$authFieldId);
                $qCount->join('LEFT', $fvTbl('fv_auth') . ' ON ' . $db->quoteName('fv_auth.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci' 
                    . ' AND ' . $db->quoteName('fv_auth.field_id') . ' = ' . (int)$authFieldId);
            } else { 
                $q->select('NULL AS ' . $db->quoteName('authority_value')); 
            }

            // Tarih: gorunumdeki date_from/date_to sutunlari BOS; yil ozel alanlarda (start_date/end_date).
            // Yalniz yil filtresi varken JOIN edilir (liste sorgusunu gereksiz agirlastirmamak icin).
            $dateFids = ['from' => null, 'to' => null];
            if ($yearFromF !== null || $yearToF !== null) {
                $dateFids = $this->joinDateFields($db, [$q, $qCount], $fvTbl);
            }

            // Filtreler uygula
            $this->applyVariantFilters($db, $q, $qCount, [
                'material' => $materialF,
                'mint' => $mintF,
                'authority' => $authorityF,
                'region' => $regionF,
                'year_from' => $yearFromF,
                'year_to' => $yearToF,
                'has_images' => $hasImagesF,
                'date_fids' => $dateFids,
            ], $matFieldId, $mintFieldId, $authFieldId);

            // Total
            $db->setQuery($qCount);
            $total = (int)$db->loadResult();

            if ($countOnly) {
                $this->responseHelper->sendJson([
                    'data' => [],
                    'meta' => ['total' => $total, 'page' => 1, 'per_page' => 0, 'total_pages' => 0, 'mode' => 'count'],
                    'links' => ['next'=>null,'prev'=>null,'first'=>null,'last'=>null],
                ]);
                return;
            }

            $hasNarrower = ($mintF !== '' || $authorityF !== '' || $yearFromF !== null || $yearToF !== null);
            if ($total > $this->config['SAFE_CAP'] && !$hasNarrower) {
                $this->responseHelper->sendError(422, 'Result too large', 'Sonuç kümesi çok geniş (' . $total . ').');
                return;
            }

            // Sıralama
            $orderClause = $this->buildOrderClause($db, $sortParam);
            $q->order($orderClause)->setLimit($perPage, $offset);
            $db->setQuery($q);
            $rows = $db->loadAssocList() ?: [];
            $rows = $this->attachListThumbs($db, $rows);

            $totalPages = (int)ceil($total / $perPage);
            $next = ($offset + $perPage < $total) ? $page + 1 : null;
            $prev = ($page > 1) ? $page - 1 : null;

            $this->responseHelper->sendJson([
                'data' => $rows,
                'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage, 'total_pages' => $totalPages, 'sort' => $sortParam],
                'links' => [
                    'first' => '/v1/variants?page=1&per_page=' . $perPage,
                    'prev' => $prev ? '/v1/variants?page=' . $prev . '&per_page=' . $perPage : null,
                    'next' => $next ? '/v1/variants?page=' . $next . '&per_page=' . $perPage : null,
                    'last' => '/v1/variants?page=' . $totalPages . '&per_page=' . $perPage,
                ],
            ]);

        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }

    /**
     * GET /v1/variants/facets
     */
    private function handleVariantsFacets(string $uri): void
    {
        $this->dbg('variants-facets', $uri);
        $this->checkRateLimit('facets', $this->config['RATE_LIMITS']['facets'] ?? 60);
        
        try {
            $app = Factory::getApplication();
            $db = Factory::getDbo();
            $vTbl = $db->quoteName('o_numistr_variants_public', 'v');
            $cTbl = $db->quoteName('#__content', 'ct');

            $filter = (array)$app->input->get('filter', [], 'ARRAY');
            $regionF = isset($filter['region']) ? trim((string)$filter['region']) : '';
            $materialF = isset($filter['material']) ? trim((string)$filter['material']) : '';
            $mintF = isset($filter['mint']) ? trim((string)$filter['mint']) : '';
            $authorityF = isset($filter['authority']) ? trim((string)$filter['authority']) : '';
            $yearFromF = isset($filter['year_from']) ? (int)$filter['year_from'] : null;
            $yearToF = isset($filter['year_to']) ? (int)$filter['year_to'] : null;

            $facetLimit = max(1, min((int)$app->input->get('facet_limit', 15), 100));
            $yearsBucket = max(1, min((int)$app->input->get('years_bucket', 50), 500));

            $allowedCatIds = $this->dbHelper->getAllowedCatIds($db, $this->config['ROOT_CAT_ID']);
            if (empty($allowedCatIds)) {
                $this->responseHelper->sendJson(['meta'=>['total'=>0], 'facets'=>['mint'=>[], 'authority'=>[], 'material'=>[], 'years'=>[]]]);
                return;
            }
            $allowedCatIdsSql = implode(',', array_map('intval', $allowedCatIds));

            $fvTableName = $this->dbHelper->resolveFieldsValuesTable($db);
            $fvTbl = function(string $alias) use ($db, $fvTableName) {
                return $db->quoteName($fvTableName, $alias);
            };
            $matFieldId = $this->dbHelper->fid('material');
            $mintFieldId = $this->dbHelper->fid('mint_name');
            $authFieldId = $this->dbHelper->fid('authority_name');

            $qBase = $db->getQuery(true)
                ->from($vTbl)
                ->join('INNER', $cTbl . ' ON ' . $db->quoteName('ct.id') . ' = ' . $db->quoteName('v.article_id')
                    . ' AND ' . $db->quoteName('ct.catid') . ' IN (' . $allowedCatIdsSql . ')'
                    . ' AND ' . $db->quoteName('ct.state') . ' = 1');

            if ($matFieldId !== null) {
                $qBase->join('LEFT', $fvTbl('fv_mat') . ' ON ' . $db->quoteName('fv_mat.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci' 
                    . ' AND ' . $db->quoteName('fv_mat.field_id') . ' = ' . (int)$matFieldId);
            }
            if ($mintFieldId !== null) {
                $qBase->join('LEFT', $fvTbl('fv_mint') . ' ON ' . $db->quoteName('fv_mint.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci' 
                    . ' AND ' . $db->quoteName('fv_mint.field_id') . ' = ' . (int)$mintFieldId);
            }
            if ($authFieldId !== null) {
                $qBase->join('LEFT', $fvTbl('fv_auth') . ' ON ' . $db->quoteName('fv_auth.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci' 
                    . ' AND ' . $db->quoteName('fv_auth.field_id') . ' = ' . (int)$authFieldId);
            }

            // Tarih ozel alanlari: yil faseti ve yil filtresi ikisi de bunlara dayanir.
            $dateFids = $this->joinDateFields($db, [$qBase], $fvTbl);

            $qCount = clone $qBase;
            $qCount->clear('select')->select('COUNT(*)');

            $this->applyFacetFilters($db, $qBase, $qCount, [
                'material' => $materialF,
                'mint' => $mintF,
                'authority' => $authorityF,
                'region' => $regionF,
                'year_from' => $yearFromF,
                'year_to' => $yearToF,
                'date_fids' => $dateFids,
            ], $matFieldId, $mintFieldId, $authFieldId);

            $db->setQuery($qCount);
            $total = (int)$db->loadResult();

            $facets = [
                'mint' => $this->getFacetMint($db, $qBase, $mintFieldId, $facetLimit),
                'authority' => $this->getFacetAuthority($db, $qBase, $authFieldId, $facetLimit),
                'material' => $this->getFacetMaterial($db, $qBase, $matFieldId, $facetLimit),
                'years' => $this->getFacetYears($db, $qBase, $yearsBucket, $dateFids),
            ];

            $this->responseHelper->sendJson(['meta'=>['total'=>$total, 'years_bucket'=>$yearsBucket], 'facets'=>$facets]);

        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }

    /**
     * GET /v1/search?q=&lang=tr|en&type=all|coins|settlements|articles&offset= (1.26.0)
     *
     * Site araması: sikke (darphane > hükümdar > başlık > ön/arka yüz betimi), antik yerleşim, blog yazısı.
     * Toplam sayı dönmez (konumlandırma kuralı), yalnız has_more + next_offset. type=all: 8 sikke, 3 yerleşim,
     * 3 yazı; tek tür: 12. Sonuç 10 dk önbellekte; hız sınırı 'search' kovası.
     */
    private function handleSiteSearch(string $uri): void
    {
        $this->dbg('site-search', $uri);
        if (!class_exists('NumisTRSiteSearch')) {
            $this->responseHelper->sendError(503, 'Service Unavailable', 'Site search not deployed');
            return;
        }
        $this->checkRateLimit('search', $this->config['RATE_LIMITS']['search'] ?? 30);

        try {
            $app = Factory::getApplication();
            $norm = NumisTRSiteSearch::normalize((string) $app->input->getString('q', ''));
            $lang = $app->input->getCmd('lang', 'tr') === 'en' ? 'en' : 'tr';
            $type = (string) $app->input->getCmd('type', 'all');
            if (!in_array($type, ['all', 'coins', 'settlements', 'articles'], true)) {
                $type = 'all';
            }
            $offset = $type === 'all' ? 0 : max(0, min((int) $app->input->getInt('offset', 0), NumisTRSiteSearch::MAX_OFFSET));
            $none = ['items' => [], 'has_more' => false, 'next_offset' => null];

            if ($norm === null) {
                $this->responseHelper->sendJson(['data' => [
                    'q' => '', 'lang' => $lang, 'type' => $type,
                    'coins' => $none, 'settlements' => $none, 'articles' => $none,
                ]]);
                return;
            }

            $build = function () use ($norm, $lang, $type, $offset, $none) {
                $db = Factory::getDbo();
                $base = rtrim(Uri::root(), '/');
                $search = new NumisTRSiteSearch($db, $this->config, $this->dbHelper, $base);
                $limits = $type === 'all'
                    ? ['coins' => 8, 'settlements' => 3, 'articles' => 3]
                    : [$type => 12];
                $out = ['q' => $norm['raw'], 'lang' => $lang, 'type' => $type,
                    'coins' => $none, 'settlements' => $none, 'articles' => $none];

                if (isset($limits['coins'])) {
                    $r = $search->coins($lang, $norm, $offset, $limits['coins']);
                    $rows = $this->attachListThumbs($db, $r['rows']);
                    $items = [];
                    foreach ($rows as $row) {
                        $id = (int) $row['article_id'];
                        $item = NumisTRSiteSearch::formatCoin(
                            $row, $lang, $base,
                            $this->dbHelper->normalizeMaterialKey((string) ($row['material'] ?? '')),
                            $r['kinds'][$id] ?? 'title'
                        );
                        $item['thumb_url'] = $row['thumb_url'] ?? null;
                        $items[] = $item;
                    }
                    $out['coins'] = ['items' => $items, 'has_more' => $r['has_more'],
                        'next_offset' => $r['has_more'] ? $offset + $limits['coins'] : null];
                }
                foreach (['settlements', 'articles'] as $k) {
                    if (isset($limits[$k])) {
                        $r = $search->$k($lang, $norm, $offset, $limits[$k]);
                        $out[$k] = $r + ['next_offset' => $r['has_more'] ? $offset + $limits[$k] : null];
                    }
                }

                return ['data' => $out];
            };

            $cacheId = 'site_search_' . md5(json_encode([$norm['lower'], $lang, $type, $offset]));
            if (!empty($this->config['CACHE']['enabled'])) {
                $cache = Factory::getCache('numistr_api', 'callback');
                $cache->setLifeTime((int) ($this->config['CACHE']['ttl_search'] ?? 600));
                $payload = $cache->get($build, [], $cacheId);
            } else {
                $payload = $build();
            }

            $this->responseHelper->sendJson($payload);
        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e, 'Internal Server Error');
        }
    }

    /**
     * GET /v1/suggest/mints
     */
    private function handleSuggestMints(string $uri): void
    {
        $this->dbg('suggest-mints', $uri);
        $this->checkRateLimit('search', $this->config['RATE_LIMITS']['search'] ?? 60);
        
        try {
            $app = Factory::getApplication();
            $qStr = trim((string)$app->input->get('q', ''));
            $limit = max(1, min((int)$app->input->get('limit', 10), 20));
            
            if (mb_strlen($qStr, 'UTF-8') < 2) {
                $this->responseHelper->sendJson(['data'=>[]]);
                return;
            }

            $db = Factory::getDbo();
            $allowedCatIds = $this->dbHelper->getAllowedCatIds($db, $this->config['ROOT_CAT_ID']);
            if (empty($allowedCatIds)) {
                $this->responseHelper->sendJson(['data'=>[]]);
                return;
            }
            $allowedCatIdsSql = implode(',', array_map('intval', $allowedCatIds));

            $vTbl = $db->quoteName('o_numistr_variants_public', 'v');
            $cTbl = $db->quoteName('#__content', 'ct');
            $fvTableName = $this->dbHelper->resolveFieldsValuesTable($db);
            $fvTbl = function(string $alias) use ($db, $fvTableName) {
                return $db->quoteName($fvTableName, $alias);
            };
            $mintFieldId = $this->dbHelper->fid('mint_name');

            $qLike = '%' . mb_strtolower($qStr, 'UTF-8') . '%';
            $nameExpr = ($mintFieldId !== null)
                ? 'LOWER(COALESCE(' . $db->quoteName('v.mint_name') . ', ' . $db->quoteName('fv_mint.value') . '))'
                : 'LOWER(' . $db->quoteName('v.mint_name') . ')';

            $q = $db->getQuery(true)
                ->select($nameExpr . ' AS name')
                ->select('COUNT(*) AS cnt')
                ->from($vTbl)
                ->join('INNER', $cTbl . ' ON ' . $db->quoteName('ct.id') . ' = ' . $db->quoteName('v.article_id')
                    . ' AND ' . $db->quoteName('ct.catid') . ' IN (' . $allowedCatIdsSql . ')'
                    . ' AND ' . $db->quoteName('ct.state') . ' = 1');
            
            if ($mintFieldId !== null) {
                $q->join('LEFT', $fvTbl('fv_mint') . ' ON ' . $db->quoteName('fv_mint.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci'
                    . ' AND ' . $db->quoteName('fv_mint.field_id') . ' = ' . (int)$mintFieldId);
            }
            
            $q->where('(' . $nameExpr . ' LIKE ' . $db->quote($qLike) . ')')
              ->where('(' . $nameExpr . ' IS NOT NULL AND ' . $nameExpr . " <> '')")
              ->group('name')
              ->order('cnt DESC, name ASC')
              ->setLimit($limit);

            $db->setQuery($q);
            $rows = $db->loadAssocList() ?: [];
            
            $this->responseHelper->sendJson(['data' => array_map(function($r) {
                return ['name'=>$r['name']];
            }, $rows)]);

        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e, 'Internal Server Error');
        }
    }

    /**
     * GET /v1/suggest/authorities
     */
    private function handleSuggestAuthorities(string $uri): void
    {
        $this->dbg('suggest-authorities', $uri);
        $this->checkRateLimit('search', $this->config['RATE_LIMITS']['search'] ?? 60);
        
        try {
            $app = Factory::getApplication();
            $qStr = trim((string)$app->input->get('q', ''));
            $limit = max(1, min((int)$app->input->get('limit', 10), 20));
            
            if (mb_strlen($qStr, 'UTF-8') < 2) {
                $this->responseHelper->sendJson(['data'=>[]]);
                return;
            }

            $db = Factory::getDbo();
            $allowedCatIds = $this->dbHelper->getAllowedCatIds($db, $this->config['ROOT_CAT_ID']);
            if (empty($allowedCatIds)) {
                $this->responseHelper->sendJson(['data'=>[]]);
                return;
            }
            $allowedCatIdsSql = implode(',', array_map('intval', $allowedCatIds));

            $vTbl = $db->quoteName('o_numistr_variants_public', 'v');
            $cTbl = $db->quoteName('#__content', 'ct');
            $fvTableName = $this->dbHelper->resolveFieldsValuesTable($db);
            $fvTbl = function(string $alias) use ($db, $fvTableName) {
                return $db->quoteName($fvTableName, $alias);
            };
            $authFieldId = $this->dbHelper->fid('authority_name');

            $qLike = '%' . mb_strtolower($qStr, 'UTF-8') . '%';
            $nameExpr = ($authFieldId !== null)
                ? 'LOWER(' . $db->quoteName('fv_auth.value') . ')'
                : 'LOWER(' . $db->quoteName('v.authority_name') . ')';

            $q = $db->getQuery(true)
                ->select($nameExpr . ' AS name')
                ->select('COUNT(*) AS cnt')
                ->from($vTbl)
                ->join('INNER', $cTbl . ' ON ' . $db->quoteName('ct.id') . ' = ' . $db->quoteName('v.article_id')
                    . ' AND ' . $db->quoteName('ct.catid') . ' IN (' . $allowedCatIdsSql . ')'
                    . ' AND ' . $db->quoteName('ct.state') . ' = 1');
            
            if ($authFieldId !== null) {
                $q->join('LEFT', $fvTbl('fv_auth') . ' ON ' . $db->quoteName('fv_auth.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci'
                    . ' AND ' . $db->quoteName('fv_auth.field_id') . ' = ' . (int)$authFieldId);
            }
            
            $q->where('(' . $nameExpr . ' LIKE ' . $db->quote($qLike) . ')')
              ->where('(' . $nameExpr . ' IS NOT NULL AND ' . $nameExpr . " <> '')")
              ->group('name')
              ->order('cnt DESC, name ASC')
              ->setLimit($limit);

            $db->setQuery($q);
            $rows = $db->loadAssocList() ?: [];
            
            $this->responseHelper->sendJson(['data' => array_map(function($r) {
                return ['name'=>$r['name']];
            }, $rows)]);

        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e, 'Internal Server Error');
        }
    }

    /**
     * GET /v1/variants/{id}/images
     */
    /**
     * GET /v1/variants/{id}/articles?lang=tr|en&limit=3  (1.31.0, uygulama Kaynak sekmesi)
     * Sikkenin hikâyeleri: darphane yer etiketi ya da hükümdar etiketiyle bağlı blog yazıları. Kural mod_numistr_ilgili
     * 1.4.1 ile aynı: dönem süzgeci, sıra, Price tipi İskender. Öğeler /v1/articles listesiyle aynı biçim. Bağ yoksa boş dizi.
     */
    private function handleVariantArticles(string $uri, int $variantId): void
    {
        $this->dbg('variants-articles', $uri);
        $this->checkRateLimit('catalog_images', $this->config['RATE_LIMITS']['catalog_images'] ?? 600, 'RATE_LIMITED');

        try {
            $app   = Factory::getApplication();
            $lang  = ($app->input->getString('lang', 'tr') === 'en') ? 'en' : 'tr';
            $items = class_exists('NumisTRRelatedArticles')
                ? NumisTRRelatedArticles::forCoin($variantId, $lang, NumisTRRelatedArticles::sinir($app->input->getInt('limit', 3)))
                : [];

            $this->responseHelper->sendJson(['data' => $items]);
        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }

    private function handleVariantImages(string $uri, int $variantId): void
    {
        $this->dbg('variants-images', $uri);
        // Kendi kovası (1.24.4): liste sayfası başına 20 küçük görsel isteği liste
        // isteğinin dakika sınırını tüketmesin. Günlük tavan ortak kalır.
        $this->checkRateLimit('catalog_images', $this->config['RATE_LIMITS']['catalog_images'] ?? 600, 'RATE_LIMITED');
        
        try {
            $app = Factory::getApplication();
            $db = Factory::getDbo();
            $vTbl = $db->quoteName('o_numistr_variants_public', 'v');
            $cTbl = $db->quoteName('#__content', 'ct');

            $allowedCatIds = $this->dbHelper->getAllowedCatIds($db, $this->config['ROOT_CAT_ID']);
            if (empty($allowedCatIds)) {
                $this->responseHelper->sendError(404, 'Resource not found');
                return;
            }
            $allowedCatIdsSql = implode(',', array_map('intval', $allowedCatIds));

            $qv = $db->getQuery(true)
                ->select('1')
                ->from($vTbl)
                ->join('INNER', $cTbl . ' ON ' . $db->quoteName('ct.id') . ' = ' . $db->quoteName('v.article_id')
                    . ' AND ' . $db->quoteName('ct.catid') . ' IN (' . $allowedCatIdsSql . ')'
                    . ' AND ' . $db->quoteName('ct.state') . ' = 1')
                ->where($db->quoteName('v.article_id') . ' = ' . (int)$variantId)
                ->setLimit(1);
            $db->setQuery($qv);
            $exists = (int)$db->loadResult();
            
            if ($exists !== 1) {
                $this->responseHelper->sendError(404, 'Resource not found');
                return;
            }

            $wm = (int)$app->input->get('wm', 1);
            $abs = (int)$app->input->get('abs', 0);

            $data = $this->getVariantImages($db, $variantId, $wm, $abs, $this->hdUserId());
            $this->responseHelper->sendJson(['data' => $data]);

        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }

    /**
     * GET /v1/variants/{key}
     * ✅ DÜZELTME YAPILDI - Tüm custom fields eklendi
     */
    private function handleVariantItem(string $uri, string $token): void
    {
        $this->dbg('variants-item', $uri);
        $this->checkRateLimit('catalog', $this->config['RATE_LIMITS']['catalog'] ?? 60, 'RATE_LIMITED');
        
        try {
            $app = Factory::getApplication();
            $db = Factory::getDbo();
            $vTbl = $db->quoteName('o_numistr_variants_public', 'v');
            $cTbl = $db->quoteName('#__content', 'ct');

            $includeList = array_filter(array_map('trim', explode(',', $app->input->getString('include',''))));
            $includeRaw = in_array('raw', $includeList, true);
            $includeFlds = in_array('fields', $includeList, true);
            $includeImgs = in_array('images', $includeList, true);

            $wmPref = (int)$app->input->get('wm', 1);
            $absUrl = (int)$app->input->get('abs', 0);

            $allowedCatIds = $this->dbHelper->getAllowedCatIds($db, $this->config['ROOT_CAT_ID']);
            if (empty($allowedCatIds)) {
                $this->responseHelper->sendError(404, 'Resource not found');
                return;
            }
            $allowedCatIdsSql = implode(',', array_map('intval', $allowedCatIds));

            $fvTableName = $this->dbHelper->resolveFieldsValuesTable($db);
            
            // ✅ TÜM FIELD ID'LERI - DOĞRU İSİMLERLE
            $matFieldId = $this->dbHelper->fid('material');
            $mintFieldId = $this->dbHelper->fid('mint_name');
            $authFieldId = $this->dbHelper->fid('authority_name');
            $dateFromFieldId = $this->dbHelper->fid('start_date');       // ✅ Düzeltildi
            $dateToFieldId = $this->dbHelper->fid('end_date');           // ✅ Düzeltildi
            $obverseTrFieldId = $this->dbHelper->fid('obverse_desc_tr'); // ✅ Türkçe
            $reverseTrFieldId = $this->dbHelper->fid('reverse_desc_tr'); // ✅ Türkçe
            $obverseEnFieldId = $this->dbHelper->fid('obverse_desc');     // ✅ İngilizce
            $reverseEnFieldId = $this->dbHelper->fid('reverse_desc');     // ✅ İngilizce
            $coordsFieldId = $this->dbHelper->fid('coordinates');        // ✅ Tek field

            $q = $db->getQuery(true)
                ->select('v.*')
                ->from($vTbl)
                ->join('INNER', $cTbl . ' ON ' . $db->quoteName('ct.id') . ' = ' . $db->quoteName('v.article_id')
                    . ' AND ' . $db->quoteName('ct.catid') . ' IN (' . $allowedCatIdsSql . ')'
                    . ' AND ' . $db->quoteName('ct.state') . ' = 1');

            // ✅ TÜM CUSTOM FIELDS JOIN
            if ($matFieldId !== null) {
                $q->select($db->quoteName('fv_mat.value', 'material_value'))
                  ->join('LEFT', $db->quoteName($fvTableName, 'fv_mat')
                      . ' ON ' . $db->quoteName('fv_mat.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci'
                      . ' AND ' . $db->quoteName('fv_mat.field_id') . ' = ' . (int)$matFieldId);
            } else {
                $q->select('NULL AS ' . $db->quoteName('material_value'));
            }

            if ($mintFieldId !== null) {
                $q->select($db->quoteName('fv_mint.value', 'mint_value'))
                  ->join('LEFT', $db->quoteName($fvTableName, 'fv_mint')
                      . ' ON ' . $db->quoteName('fv_mint.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci'
                      . ' AND ' . $db->quoteName('fv_mint.field_id') . ' = ' . (int)$mintFieldId);
            } else {
                $q->select('NULL AS ' . $db->quoteName('mint_value'));
            }

            if ($authFieldId !== null) {
                $q->select($db->quoteName('fv_auth.value', 'authority_value'))
                  ->join('LEFT', $db->quoteName($fvTableName, 'fv_auth')
                      . ' ON ' . $db->quoteName('fv_auth.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci'
                      . ' AND ' . $db->quoteName('fv_auth.field_id') . ' = ' . (int)$authFieldId);
            } else {
                $q->select('NULL AS ' . $db->quoteName('authority_value'));
            }

            if ($dateFromFieldId !== null) {
                $q->select($db->quoteName('fv_dfrom.value', 'date_from_value'))
                  ->join('LEFT', $db->quoteName($fvTableName, 'fv_dfrom')
                      . ' ON ' . $db->quoteName('fv_dfrom.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci'
                      . ' AND ' . $db->quoteName('fv_dfrom.field_id') . ' = ' . (int)$dateFromFieldId);
            } else {
                $q->select('NULL AS ' . $db->quoteName('date_from_value'));
            }

            if ($dateToFieldId !== null) {
                $q->select($db->quoteName('fv_dto.value', 'date_to_value'))
                  ->join('LEFT', $db->quoteName($fvTableName, 'fv_dto')
                      . ' ON ' . $db->quoteName('fv_dto.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci'
                      . ' AND ' . $db->quoteName('fv_dto.field_id') . ' = ' . (int)$dateToFieldId);
            } else {
                $q->select('NULL AS ' . $db->quoteName('date_to_value'));
            }

            // ✅ Obverse TR
            if ($obverseTrFieldId !== null) {
                $q->select($db->quoteName('fv_obv_tr.value', 'obverse_tr_value'))
                  ->join('LEFT', $db->quoteName($fvTableName, 'fv_obv_tr')
                      . ' ON ' . $db->quoteName('fv_obv_tr.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci'
                      . ' AND ' . $db->quoteName('fv_obv_tr.field_id') . ' = ' . (int)$obverseTrFieldId);
            } else {
                $q->select('NULL AS ' . $db->quoteName('obverse_tr_value'));
            }

            // ✅ Reverse TR
            if ($reverseTrFieldId !== null) {
                $q->select($db->quoteName('fv_rev_tr.value', 'reverse_tr_value'))
                  ->join('LEFT', $db->quoteName($fvTableName, 'fv_rev_tr')
                      . ' ON ' . $db->quoteName('fv_rev_tr.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci'
                      . ' AND ' . $db->quoteName('fv_rev_tr.field_id') . ' = ' . (int)$reverseTrFieldId);
            } else {
                $q->select('NULL AS ' . $db->quoteName('reverse_tr_value'));
            }

            // ✅ Obverse EN
            if ($obverseEnFieldId !== null) {
                $q->select($db->quoteName('fv_obv_en.value', 'obverse_en_value'))
                  ->join('LEFT', $db->quoteName($fvTableName, 'fv_obv_en')
                      . ' ON ' . $db->quoteName('fv_obv_en.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci'
                      . ' AND ' . $db->quoteName('fv_obv_en.field_id') . ' = ' . (int)$obverseEnFieldId);
            } else {
                $q->select('NULL AS ' . $db->quoteName('obverse_en_value'));
            }

            // ✅ Reverse EN
            if ($reverseEnFieldId !== null) {
                $q->select($db->quoteName('fv_rev_en.value', 'reverse_en_value'))
                  ->join('LEFT', $db->quoteName($fvTableName, 'fv_rev_en')
                      . ' ON ' . $db->quoteName('fv_rev_en.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci'
                      . ' AND ' . $db->quoteName('fv_rev_en.field_id') . ' = ' . (int)$reverseEnFieldId);
            } else {
                $q->select('NULL AS ' . $db->quoteName('reverse_en_value'));
            }

            if ($coordsFieldId !== null) {
                $q->select($db->quoteName('fv_coords.value', 'coordinates_value'))
                  ->join('LEFT', $db->quoteName($fvTableName, 'fv_coords')
                      . ' ON ' . $db->quoteName('fv_coords.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci'
                      . ' AND ' . $db->quoteName('fv_coords.field_id') . ' = ' . (int)$coordsFieldId);
            } else {
                $q->select('NULL AS ' . $db->quoteName('coordinates_value'));
            }

            $conds = [];
            if (ctype_digit($token)) {
                $conds[] = $db->quoteName('v.article_id') . ' = ' . (int)$token;
                $uid = 'ntr:var:' . str_pad((string)(int)$token, 8, '0', STR_PAD_LEFT);
                $conds[] = 'BINARY ' . $db->quoteName('v.uid') . ' = ' . $db->quote($uid);
                $conds[] = 'BINARY ' . $db->quoteName('v.slug') . ' = ' . $db->quote($token);
            } else {
                if (strpos($token, ':') !== false) {
                    $conds[] = 'BINARY ' . $db->quoteName('v.uid') . ' = ' . $db->quote($token);
                } else {
                    $conds[] = 'BINARY ' . $db->quoteName('v.slug') . ' = ' . $db->quote($token);
                }
            }
            $q->where('(' . implode(' OR ', array_unique($conds)) . ')')->setLimit(1);

            $db->setQuery($q);
            $r = $db->loadAssoc();
            
            if (!$r) {
                $this->responseHelper->sendError(404, 'Resource not found');
                return;
            }

            $title = (!empty($r['title_tr']) ? $r['title_tr'] : null)
                ?? (!empty($r['title_en']) ? $r['title_en'] : null)
                ?? ($r['slug'] ?? null);

            $materialSrc = $r['metal'] ?? null;
            if (($materialSrc === null || $materialSrc === '') && array_key_exists('material_value', $r)) {
                $materialSrc = $r['material_value'];
            }

            // ✅ Helper function - string to int/float
            $toInt = function($val) {
                if ($val === null || $val === '') return null;
                return (int)$val;
            };
            $toFloat = function($val) {
                if ($val === null || $val === '') return null;
                return (float)$val;
            };

            // ✅ Helper function - coordinates parse (lat,lng formatında)
            $parseCoords = function($coordsStr) {
                if ($coordsStr === null || $coordsStr === '') return [null, null];
                $parts = array_map('trim', explode(',', $coordsStr));
                if (count($parts) === 2) {
                    return [(float)$parts[0], (float)$parts[1]];
                }
                return [null, null];
            };

            [$latitude, $longitude] = $parseCoords($r['coordinates_value'] ?? null);

            // ✅ TÜM ALANLAR - CUSTOM FIELDS'TAN
            $payload = [
                'uid' => $r['uid'] ?? null,
                'slug' => $r['slug'] ?? null,
                'title' => $title,
                'region' => $r['region_code'] ?? null,
                'material' => $this->dbHelper->normalizeMaterialKey((string)$materialSrc),
                'date_from' => $toInt($r['date_from_value'] ?? $r['date_from']),
                'date_to' => $toInt($r['date_to_value'] ?? $r['date_to']),
                'authority' => $r['authority_value'] ?? $r['authority_name'] ?? null,
                'mint' => $r['mint_value'] ?? $r['mint_name'] ?? null,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'obverse_desc_tr' => $r['obverse_tr_value'] ?? $r['obverse_desc_tr'] ?? null,
                'obverse_desc' => $r['obverse_en_value'] ?? $r['obverse_desc'] ?? null,
                'reverse_desc_tr' => $r['reverse_tr_value'] ?? $r['reverse_desc_tr'] ?? null,
                'reverse_desc' => $r['reverse_en_value'] ?? $r['reverse_desc'] ?? null,
                'weight' => $r['weight_nominal'] ?? null,
                'diameter' => $r['diameter_nominal'] ?? null,
            ];
            
            if ($includeRaw) { $payload['_raw'] = $r; }
            if ($includeFlds) { $payload['_fields'] = ['material_source' => $materialSrc]; }

            if ($includeImgs) {
                $variantId = (int)($r['article_id'] ?? 0);
                $payload['images'] = $variantId > 0 ? $this->getVariantImages($db, $variantId, $wmPref, $absUrl, $this->hdUserId()) : [];
            }

            $this->responseHelper->sendJson(['data' => $payload]);

        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }

    // ========================================================================
    // HELPER METHODS
    // ========================================================================

    private function isVariantsIndex(string $uri): bool
    {
        return (bool)preg_match('~(?:/api)?(?:/index\.php)?/v1/variants(?:[/?#;]|$)~', $uri)
            && !preg_match('~(?:/api)?(?:/index\.php)?/v1/variants/[^/]+~', $uri);
    }

    private function applyVariantFilters($db, $q, $qCount, array $filters, $matFieldId, $mintFieldId, $authFieldId): void
    {
        if ($filters['material'] !== '') {
            $normKey = $this->dbHelper->normalizeMaterialKey($filters['material']);
            if ($normKey !== null) {
                $variants = $this->dbHelper->dbMaterialVariantsFor($normKey);
                $ins = array_map(function($m) use ($db) {
                    return $db->quote(mb_strtolower($m, 'UTF-8'));
                }, $variants);
                $viewMetalCheck = 'LOWER(' . $db->quoteName('v.metal') . ') IN (' . implode(',', $ins) . ')';
                
                if ($matFieldId !== null) {
                    $fieldMetalCheck = 'LOWER(' . $db->quoteName('fv_mat.value') . ') IN (' . implode(',', $ins) . ')';
                    $q->where('(' . $viewMetalCheck . ' OR ' . $fieldMetalCheck . ')');
                    $qCount->where('(' . $viewMetalCheck . ' OR ' . $fieldMetalCheck . ')');
                } else {
                    $q->where($viewMetalCheck);
                    $qCount->where($viewMetalCheck);
                }
            }
        }

        if ($filters['mint'] !== '') {
            $hasWild = (strpos($filters['mint'], '%') !== false || strpos($filters['mint'], '_') !== false);
            
            if ($hasWild) {
                $mintLike = '%' . mb_strtolower($filters['mint'], 'UTF-8') . '%';
                $viewMintCheck = 'LOWER(' . $db->quoteName('v.mint_name') . ') LIKE ' . $db->quote($mintLike);
                
                if ($mintFieldId !== null) {
                    $fieldMintCheck = 'LOWER(' . $db->quoteName('fv_mint.value') . ') LIKE ' . $db->quote($mintLike);
                    $q->where('(' . $viewMintCheck . ' OR ' . $fieldMintCheck . ')');
                    $qCount->where('(' . $viewMintCheck . ' OR ' . $fieldMintCheck . ')');
                } else {
                    $q->where($viewMintCheck);
                    $qCount->where($viewMintCheck);
                }
            } else {
                $mintEq = $db->quote($filters['mint']);
                $viewMintCheck = $db->quoteName('v.mint_name') . ' = ' . $mintEq;
                
                if ($mintFieldId !== null) {
                    $fieldMintCheck = $db->quoteName('fv_mint.value') . ' = ' . $mintEq;
                    $q->where('(' . $viewMintCheck . ' OR ' . $fieldMintCheck . ')');
                    $qCount->where('(' . $viewMintCheck . ' OR ' . $fieldMintCheck . ')');
                } else {
                    $q->where($viewMintCheck);
                    $qCount->where($viewMintCheck);
                }
            }
        }

        if ($filters['authority'] !== '' && $authFieldId !== null) {
            $authLike = '%' . mb_strtolower($filters['authority'], 'UTF-8') . '%';
            $expr = 'LOWER(' . $db->quoteName('fv_auth.value') . ')';
            $q->where($expr . ' LIKE ' . $db->quote($authLike));
            $qCount->where($expr . ' LIKE ' . $db->quote($authLike));
        }

        if ($filters['region'] !== '') {
            $q->where($db->quoteName('v.region_code') . ' = ' . $db->quote($filters['region']));
            $qCount->where($db->quoteName('v.region_code') . ' = ' . $db->quote($filters['region']));
        }

        $yearWhere = $this->yearOverlapWhere($db, $filters);
        if ($yearWhere !== null) {
            $q->where($yearWhere);
            $qCount->where($yearWhere);
        }

        if ($filters['has_images']) {
            // 1.20.0: "görseli var" = API'nin gösterebildiği (lisansı doğrulanmış) görseli var; yalnız
            // doğrulanmamış görseli olan sikke filtrede çıkmaz (images ucu onun için boş liste döner).
            $licenseSql = (class_exists('NumisTRImageLicense') && NumisTRImageLicense::enabled($this->config))
                ? ' AND ' . NumisTRImageLicense::sqlVisible($db, 'ci') : '';
            // 1.21.1 (G12): kaynağı erişilemeyen görsel "görseli var" saymaz
            $availSql = class_exists('NumisTRImageLicense') ? ' AND ' . NumisTRImageLicense::sqlAvailable($db, 'ci') : '';
            $existsSql = 'EXISTS (SELECT 1 FROM ' . $db->quoteName('coins_images', 'ci')
                . ' WHERE ' . $db->quoteName('ci.coin_id') . ' = ' . $db->quoteName('v.article_id') . $licenseSql . $availSql . ')';
            $q->where($existsSql);
            $qCount->where($existsSql);
        }
    }

    private function applyFacetFilters($db, $qBase, $qCount, array $filters, $matFieldId, $mintFieldId, $authFieldId): void
    {
        if ($filters['material'] !== '') {
            $normKey = $this->dbHelper->normalizeMaterialKey($filters['material']);
            if ($normKey !== null) {
                $variants = $this->dbHelper->dbMaterialVariantsFor($normKey);
                $ins = array_map(function($m) use ($db) {
                    return $db->quote(mb_strtolower($m, 'UTF-8'));
                }, $variants);
                $coalesceMat = ($matFieldId !== null)
                    ? 'LOWER(COALESCE(' . $db->quoteName('v.metal') . ', ' . $db->quoteName('fv_mat.value') . '))'
                    : 'LOWER(' . $db->quoteName('v.metal') . ')';
                $qBase->where($coalesceMat . ' IN (' . implode(',', $ins) . ')');
                $qCount->where($coalesceMat . ' IN (' . implode(',', $ins) . ')');
            }
        }

        if ($filters['mint'] !== '') {
            $hasWild = (strpos($filters['mint'], '%') !== false || strpos($filters['mint'], '_') !== false);
            if ($hasWild) {
                $mintLike = '%' . mb_strtolower($filters['mint'], 'UTF-8') . '%';
                $coalesceMint = ($mintFieldId !== null)
                    ? 'LOWER(COALESCE(' . $db->quoteName('v.mint_name') . ', ' . $db->quoteName('fv_mint.value') . '))'
                    : 'LOWER(' . $db->quoteName('v.mint_name') . ')';
                $qBase->where($coalesceMint . ' LIKE ' . $db->quote($mintLike));
                $qCount->where($coalesceMint . ' LIKE ' . $db->quote($mintLike));
            } else {
                $mintEq = $db->quote($filters['mint']);
                if ($mintFieldId !== null) {
                    $qBase->where('(' . $db->quoteName('v.mint_name') . ' = ' . $mintEq 
                        . ' OR ' . $db->quoteName('fv_mint.value') . ' = ' . $mintEq . ')');
                    $qCount->where('(' . $db->quoteName('v.mint_name') . ' = ' . $mintEq 
                        . ' OR ' . $db->quoteName('fv_mint.value') . ' = ' . $mintEq . ')');
                } else {
                    $qBase->where($db->quoteName('v.mint_name') . ' = ' . $mintEq);
                    $qCount->where($db->quoteName('v.mint_name') . ' = ' . $mintEq);
                }
            }
        }

        if ($filters['authority'] !== '' && $authFieldId !== null) {
            $authLike = '%' . mb_strtolower($filters['authority'], 'UTF-8') . '%';
            $qBase->where('LOWER(' . $db->quoteName('fv_auth.value') . ') LIKE ' . $db->quote($authLike));
            $qCount->where('LOWER(' . $db->quoteName('fv_auth.value') . ') LIKE ' . $db->quote($authLike));
        }

        if ($filters['region'] !== '') {
            $qBase->where($db->quoteName('v.region_code') . ' = ' . $db->quote($filters['region']));
            $qCount->where($db->quoteName('v.region_code') . ' = ' . $db->quote($filters['region']));
        }

        $yearWhere = $this->yearOverlapWhere($db, $filters);
        if ($yearWhere !== null) {
            $qBase->where($yearWhere);
            $qCount->where($yearWhere);
        }
    }

    private function buildOrderClause($db, string $sortParam): string
    {
        switch ($sortParam) {
            case 'updated_at_desc':
                return $db->quoteName('v.updated_at') . ' DESC, ' . $db->quoteName('v.uid') . ' ASC';
            case 'updated_at_asc':
                return $db->quoteName('v.updated_at') . ' ASC, ' . $db->quoteName('v.uid') . ' ASC';
            case 'uid_desc':
                return $db->quoteName('v.uid') . ' DESC';
            case 'uid_asc':
            default:
                return $db->quoteName('v.uid') . ' ASC';
        }
    }

    private function getFacetMint($db, $qBase, $mintFieldId, int $limit): array
    {
        $coalesceMint = ($mintFieldId !== null)
            ? 'COALESCE(' . $db->quoteName('v.mint_name') . ', ' . $db->quoteName('fv_mint.value') . ')'
            : $db->quoteName('v.mint_name');
        
        $qMint = clone $qBase;
        $qMint->clear('select')
              ->select('LOWER(' . $coalesceMint . ') AS name')
              ->select('COUNT(*) AS cnt')
              ->where('(' . $coalesceMint . ' IS NOT NULL AND ' . $coalesceMint . " <> '')")
              ->group('LOWER(' . $coalesceMint . ')')
              ->order('cnt DESC, name ASC')
              ->setLimit($limit);
        
        $db->setQuery($qMint);
        $rows = $db->loadAssocList() ?: [];
        return array_map(function($r) {
            return ['name'=>$r['name'], 'count'=>(int)$r['cnt']];
        }, $rows);
    }

    private function getFacetAuthority($db, $qBase, $authFieldId, int $limit): array
    {
        $authExpr = ($authFieldId !== null) ? $db->quoteName('fv_auth.value') : 'NULL';
        
        $qAuth = clone $qBase;
        $qAuth->clear('select')
              ->select('LOWER(' . $authExpr . ') AS name')
              ->select('COUNT(*) AS cnt')
              ->where('(' . $authExpr . ' IS NOT NULL AND ' . $authExpr . " <> '')")
              ->group('LOWER(' . $authExpr . ')')
              ->order('cnt DESC, name ASC')
              ->setLimit($limit);
        
        $db->setQuery($qAuth);
        $rows = $db->loadAssocList() ?: [];
        return array_map(function($r) {
            return ['name'=>$r['name'], 'count'=>(int)$r['cnt']];
        }, $rows);
    }

    private function getFacetMaterial($db, $qBase, $matFieldId, int $limit): array
    {
        $coalesceMat = ($matFieldId !== null)
            ? 'LOWER(COALESCE(' . $db->quoteName('v.metal') . ', ' . $db->quoteName('fv_mat.value') . '))'
            : 'LOWER(' . $db->quoteName('v.metal') . ')';
        
        $qMat = clone $qBase;
        $qMat->clear('select')
             ->select($coalesceMat . ' AS name')
             ->select('COUNT(*) AS cnt')
             ->where('(' . $coalesceMat . ' IS NOT NULL AND ' . $coalesceMat . " <> '')")
             ->group($coalesceMat)
             ->order('cnt DESC, name ASC')
             ->setLimit($limit);
        
        $db->setQuery($qMat);
        $rows = $db->loadAssocList() ?: [];
        return array_map(function($r) {
            return ['name'=>$r['name'], 'count'=>(int)$r['cnt']];
        }, $rows);
    }

    /**
     * Tarih ozel alanlarini (start_date / end_date) verilen sorgulara LEFT JOIN eder.
     * o_numistr_variants_public gorunumundeki date_from/date_to sutunlari bos geliyor
     * (olcum 2026-09-23: /v1/variants listesinde hepsi null, /v1/variants/{id} ozel alandan
     * dolu donuyor). Bu yuzden yil filtresi IS NULL dalindan her kaydi geciriyordu.
     *
     * @return array{from: ?int, to: ?int} JOIN edilen alan kimlikleri (alan yoksa null)
     */
    private function joinDateFields($db, array $queries, callable $fvTbl): array
    {
        $fids = ['from' => $this->dbHelper->fid('start_date'), 'to' => $this->dbHelper->fid('end_date')];
        foreach (['from' => 'fv_dfrom', 'to' => 'fv_dto'] as $k => $alias) {
            if ($fids[$k] === null) {
                continue;
            }
            $on = $db->quoteName($alias . '.item_id') . ' = CAST(' . $db->quoteName('v.article_id') . ' AS CHAR) COLLATE utf8mb4_unicode_ci'
                . ' AND ' . $db->quoteName($alias . '.field_id') . ' = ' . (int)$fids[$k];
            foreach ($queries as $query) {
                $query->join('LEFT', $fvTbl($alias) . ' ON ' . $on);
            }
        }
        return $fids;
    }

    /**
     * Etkin baslangic / bitis yili: once gorunum sutunu, bos ise ozel alan.
     * Ozel alan yalniz tamsayi bicimindeyse sayiya cevrilir (bozuk metin 0 olup MO/MS
     * sinirini sessizce kaydirmasin). Tek uc biliniyorsa oteki uc ona esitlenir.
     *
     * @return array{0: string, 1: string} [baslangic ifadesi, bitis ifadesi]
     */
    private function effectiveYearExprs($db, array $dateFids): array
    {
        $col = function (string $viewCol, ?int $fid, string $alias) use ($db): string {
            $expr = $db->quoteName($viewCol);
            if ($fid !== null) {
                $val = $db->quoteName($alias . '.value');
                $expr = 'COALESCE(' . $expr . ', CASE WHEN ' . $val . " REGEXP '^-?[0-9]+$' THEN CAST(" . $val . ' AS SIGNED) END)';
            }
            return $expr;
        };
        $from = $col('v.date_from', $dateFids['from'] ?? null, 'fv_dfrom');
        $to = $col('v.date_to', $dateFids['to'] ?? null, 'fv_dto');
        return ['COALESCE(' . $from . ', ' . $to . ')', 'COALESCE(' . $to . ', ' . $from . ')'];
    }

    /**
     * Yil araligi cakisma kosulu. Tarihsiz kayit ARTIK GECMEZ: "MO 650-480 sikkeleri"
     * sorusuna tarihi bilinmeyen sikke cevap degildir (eskiden IS NULL dali hepsini geciriyordu;
     * MO 650-480 ve MS 9000-9001 ikisi de 10.057 donuyordu).
     */
    private function yearOverlapWhere($db, array $filters): ?string
    {
        if ($filters['year_from'] === null && $filters['year_to'] === null) {
            return null;
        }
        $yf = (int)($filters['year_from'] ?? $filters['year_to']);
        $yt = (int)($filters['year_to'] ?? $filters['year_from']);
        if ($yf > $yt) {
            [$yf, $yt] = [$yt, $yf];
        }
        [$effFrom, $effTo] = $this->effectiveYearExprs($db, $filters['date_fids'] ?? ['from' => null, 'to' => null]);
        return '(' . $effFrom . ' IS NOT NULL AND ' . $effTo . ' >= ' . $yf . ' AND ' . $effFrom . ' <= ' . $yt . ')';
    }

    private function getFacetYears($db, $qBase, int $yearsBucket, array $dateFids = ['from' => null, 'to' => null]): array
    {
        [$effFrom, $effTo] = $this->effectiveYearExprs($db, $dateFids);
        $yExpr = 'COALESCE(' . $effFrom . ', ' . $effTo . ')';
        $bucketStartExpr = 'FLOOR(' . $yExpr . ' / ' . (int)$yearsBucket . ') * ' . (int)$yearsBucket;
        
        $qYears = clone $qBase;
        $qYears->clear('select')
               ->select($bucketStartExpr . ' AS bucket_start')
               ->select('COUNT(*) AS cnt')
               ->where('(' . $yExpr . ' IS NOT NULL)')
               ->group('bucket_start')
               ->order('bucket_start ASC');
        
        $db->setQuery($qYears);
        $yearsRows = $db->loadAssocList() ?: [];
        
        return array_map(function($r) use ($yearsBucket) {
            $start = (int)$r['bucket_start'];
            $end = $start + $yearsBucket - 1;
            return ['bucket' => $start . '..' . $end, 'count' => (int)$r['cnt']];
        }, $yearsRows);
    }

    private function buildImageUrl(int $imageId, ?int $wm = null, int $abs = 0): string
    {
        $qs = ['option'=>'com_numistr','view'=>'gorsel','id'=>$imageId];
        if ($wm !== null) { $qs['wm'] = (int)$wm; }
        $path = '/index.php?' . http_build_query($qs);
        if ($abs === 1) {
            $root = rtrim(Uri::root(), '/');
            return $root . $path;
        }
        return $path;
    }

    /**
     * ADR-006 Faz 2 — İsteği yapan kullanıcı Pro ise ve imza sırrı tanımlıysa kullanıcı id'si,
     * aksi hâlde 0. Token yoksa/geçersizse authenticateUser() null döner (401 BASMAZ), bu yüzden
     * herkese açık images uçlarında güvenle çağrılır: anonim istek eskisi gibi çalışır, url_hd=null.
     */
    private function hdUserId(): int
    {
        try {
            $secret = (string) ($this->config['IMAGE_HD']['secret'] ?? '');
            if ($secret === '') {
                return 0;
            }
            $user = $this->authHelper->authenticateUser();
            if ($user && (int) $user->id > 0 && $this->authHelper->hasProSubscription($user)) {
                return (int) $user->id;
            }
        } catch (\Throwable $e) {
            $this->dbg('hd-user', $e->getMessage());
        }
        return 0;
    }

    /** view=gorsel&wm=2 + u/exp/sig — bileşen imzayı doğrular (numistr_hd_verify). */
    private function buildHdImageUrl(int $imageId, int $userId, int $abs = 0): string
    {
        $cfg = $this->config['IMAGE_HD'] ?? [];
        $qs = ['option' => 'com_numistr', 'view' => 'gorsel', 'format' => 'raw', 'id' => $imageId]
            + NumisTRImageSign::query($imageId, $userId, (int) ($cfg['ttl'] ?? 900), (string) $cfg['secret']);
        $path = '/index.php?' . http_build_query($qs);
        return $abs === 1 ? rtrim(Uri::root(), '/') . $path : $path;
    }

    /**
     * 1.25.0 (M36, 13 Kas 2026) — liste satırlarına küçük görsel: `thumb_url` (480 px önizleme, filigransız, mutlak;
     * görsel ucundaki `url_raw` ile aynı) + `thumb_remote_url`. Seçim getVariantImages ile aynı kurallar
     * (NumisTRImageLicense::firstVisiblePerCoin). Sayfa başına iki toplu sorgu; uygulama sikke başına görsel isteği atmaz.
     * Eklemeli alan: eski uygulama sürümleri yok sayar. Sorgu başarısızsa alanlar null, liste yine döner.
     */
    private function attachListThumbs($db, array $rows): array
    {
        $ids = [];
        foreach ($rows as $r) {
            $id = (int)($r['article_id'] ?? 0);
            if ($id > 0) { $ids[$id] = true; }
        }

        $picks = [];
        if ($ids && class_exists('NumisTRImageLicense')) {
            try {
                $idSql = implode(',', array_keys($ids));
                $q = $db->getQuery(true)
                    ->select([
                        $db->quoteName('ci.coin_id'),
                        $db->quoteName('ci.image_id'),
                        $db->quoteName('ci.remote_url'),
                        $db->quoteName('ci.license'),
                        $db->quoteName('ci.license_ok'),
                        $db->quoteName('ci.source_unavailable'),
                    ])
                    ->from($db->quoteName('coins_images', 'ci'))
                    ->where($db->quoteName('ci.coin_id') . ' IN (' . $idSql . ')')
                    ->order([$db->quoteName('ci.coin_id') . ' ASC', $db->quoteName('ci.ordering') . ' ASC']);
                $db->setQuery($q);
                $imgRows = $db->loadAssocList() ?: [];

                $customUrls = [];
                $q2 = $db->getQuery(true)
                    ->select([$db->quoteName('v.item_id'), $db->quoteName('v.value')])
                    ->from($db->quoteName('#__fields', 'f'))
                    ->join('INNER', $db->quoteName('#__fields_values', 'v') . ' ON ' . $db->quoteName('v.field_id') . ' = ' . $db->quoteName('f.id'))
                    ->where($db->quoteName('f.name') . ' = ' . $db->quote('sikke-gorsel-url'))
                    ->where($db->quoteName('v.item_id') . ' IN (' . implode(',', array_map([$db, 'quote'], array_map('strval', array_keys($ids)))) . ')');
                $db->setQuery($q2);
                foreach (($db->loadAssocList() ?: []) as $cv) {
                    $u = trim((string)($cv['value'] ?? ''));
                    // getVariantImages ile aynı süzgeç
                    if ($u !== '' && preg_match('~^https?://~i', $u) && stripos($u, 'option=com_numistr') === false) {
                        $customUrls[(int)$cv['item_id']] = $u;
                    }
                }

                $picks = NumisTRImageLicense::firstVisiblePerCoin(
                    $imgRows, $customUrls, NumisTRImageLicense::enabled($this->config)
                );
            } catch (\Throwable $e) {
                $picks = [];
            }
        }

        foreach ($rows as $i => $r) {
            $p = $picks[(int)($r['article_id'] ?? 0)] ?? null;
            $rows[$i]['thumb_url'] = $p ? $this->buildImageUrl((int)$p['image_id'], 0, 1) : null;
            $rows[$i]['thumb_remote_url'] = $p ? $p['remote_url'] : null;
        }

        return $rows;
    }

    private function getVariantImages($db, int $variantId, int $wmPref = 1, int $abs = 0, int $hdUserId = 0): array
    {
        $imgTbl = $db->quoteName('coins_images', 'ci');
        $q = $db->getQuery(true)
            ->select([
                $db->quoteName('ci.image_id'),
                $db->quoteName('ci.coin_id'),
                $db->quoteName('ci.image_type'),
                $db->quoteName('ci.weight'),
                $db->quoteName('ci.diameter'),
                $db->quoteName('ci.ordering'),
                $db->quoteName('ci.remote_url'),
                $db->quoteName('ci.source_credit'),
                $db->quoteName('ci.license'),
                $db->quoteName('ci.license_ok'),
                $db->quoteName('ci.source_unavailable'),
            ])
            ->from($imgTbl)
            ->where($db->quoteName('ci.coin_id') . ' = ' . (int)$variantId)
            ->order($db->quoteName('ci.ordering') . ' ASC');
        $db->setQuery($q);
        $rows = $db->loadAssocList() ?: [];

        // Web sitesi mantığı: sikke-gorsel-url custom field'inden doğru URL'i al
        $customImageUrl = null;
        try {
            $q2 = $db->getQuery(true)
                ->select($db->quoteName('v.value'))
                ->from($db->quoteName('#__fields', 'f'))
                ->join('INNER', $db->quoteName('#__fields_values', 'v') . ' ON ' . $db->quoteName('v.field_id') . ' = ' . $db->quoteName('f.id'))
                ->where($db->quoteName('f.name') . ' = ' . $db->quote('sikke-gorsel-url'))
                ->where($db->quoteName('v.item_id') . ' = ' . (int)$variantId)
                ->setLimit(1);
            $db->setQuery($q2);
            $cv = trim((string)$db->loadResult());
            if ($cv !== '' && preg_match('~^https?://~i', $cv) && stripos($cv, 'option=com_numistr') === false) {
                $customImageUrl = $cv;
            }
        } catch (\Throwable $e) {
            // Hata varsa sessizce devam et
        }

        // 1.20.0: lisansı doğrulanmamış görsel yanıta girmez (serbest + NC kalır). Hepsi gizliyse boş liste.
        $hideUnverified = class_exists('NumisTRImageLicense') && NumisTRImageLicense::enabled($this->config);

        $data = [];
        foreach ($rows as $idx => $r) {
            $imageId = (int)($r['image_id'] ?? 0);
            if ($imageId <= 0) { continue; }
            if ($hideUnverified && !NumisTRImageLicense::isVisible($r['license'] ?? null, $r['license_ok'] ?? null)) {
                continue; // $idx özgün sıra: sikke-gorsel-url yalnız ilk görsel GÖRÜNÜRSE ona bağlanır
            }
            if (class_exists('NumisTRImageLicense') && !NumisTRImageLicense::isAvailable($r['source_unavailable'] ?? 0)) {
                continue; // 1.21.1 (G12): kaynağı erişilemeyen görsel (kırık) yanıta girmez; aynı $idx kuralı
            }

            // İlk görselde sikke-gorsel-url varsa remote_url olarak kullan (web sitesi mantığı)
            $remoteUrl = $r['remote_url'] ?? null;
            if ($idx === 0 && !empty($customImageUrl)) {
                $remoteUrl = $customImageUrl;
            }

            $item = [
                'image_id' => $imageId,
                'variant_id' => (int)($r['coin_id'] ?? $variantId),
                'type' => $r['image_type'] ?? null,
                'weight' => $r['weight'] ?? null,
                'diameter' => $r['diameter'] ?? null,
                'ordering' => isset($r['ordering']) ? (int)$r['ordering'] : null,
                'url' => $this->buildImageUrl($imageId, $wmPref, $abs),
                'url_raw' => $this->buildImageUrl($imageId, 0, $abs),
                // ADR-006 Faz 2: yalnız Pro + geçerli Bearer + sunucuda sır varsa; süreli imzalı URL.
                // ADR-008 rev. 2026-09-25: yalnız serbest lisanslı görselde. NC / doğrulanmamış görsel
                // herkese filigransız ve aynı verilir (bileşen), Pro'ya ayrı bir sürümü yoktur.
                'url_hd' => ($hdUserId > 0 && (int) ($r['license_ok'] ?? 0) === 1)
                    ? $this->buildHdImageUrl($imageId, $hdUserId, $abs) : null,
                'remote_url' => $remoteUrl,
                // ADR-008: kaynak atfi. CC BY gibi lisanslarda ZORUNLU, kamu malinda nezaket.
                'credit' => ($r['source_credit'] ?? '') !== '' ? $r['source_credit'] : null,
                'license' => ($r['license'] ?? '') !== '' ? $r['license'] : null,
                'license_commercial_ok' => isset($r['license_ok']) ? (bool) $r['license_ok'] : null,
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * POST /v1/recognize
     * AI-powered coin recognition with quota management
     * Proxies to AI Service and manages scan quotas
     *
     * ⚠️ DEAD CODE — hiçbir yerden çağrılmıyor. /v1/recognize route'u
     * onBeforeApiRoute() içinde RecognitionController::recognize()'a gidiyor.
     * Buradaki quota sorguları eski şemaya (is_pro kolonu, prefix'siz tablo)
     * göre yazılmış; canlı davranış için RecognitionController + QuotaHelper'a bak.
     * Thumbnail zenginleştirme örneği olarak tutuluyor; ileride temizlenebilir.
     */
    private function handleRecognition(string $uri): void
    {
        $this->dbg('recognition', $uri);

        // Auth required
        $user = $this->requireAuth();

        // Rate limiting
        $this->checkRateLimit('recognition', 10); // 10 requests per minute

        try {
            $app = Factory::getApplication();
            $db = Factory::getDbo();

            // Check if image was uploaded
            $files = $app->input->files->get('image');
            if (!$files || !isset($files['tmp_name']) || !is_uploaded_file($files['tmp_name'])) {
                $this->responseHelper->sendError(400, 'Bad Request', 'Image file required');
                return;
            }

            // Validate file type
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
            $fileType = $files['type'] ?? '';
            if (!in_array($fileType, $allowedTypes, true)) {
                $this->responseHelper->sendError(400, 'Bad Request', 'Invalid image format. Only JPEG and PNG allowed.');
                return;
            }

            // Validate file size (max 10MB - increased for high-res photos)
            $fileSize = $files['size'] ?? 0;
            if ($fileSize > 10 * 1024 * 1024) {
                $this->responseHelper->sendError(400, 'Bad Request', 'Image too large. Maximum 10MB allowed.');
                return;
            }

            // Check scan quota
            $isPro = $this->authHelper->hasProSubscription($user);
            $currentMonth = date('Y-m');
            $quotaConfig = $this->config['QUOTA'] ?? ['free_limit' => 10, 'pro_limit' => -1];
            $freeLimit = (int)($quotaConfig['free_limit'] ?? 10);
            $proLimit = (int)($quotaConfig['pro_limit'] ?? -1);

            // Get or create quota record
            $quotaQuery = $db->getQuery(true)
                ->select(['user_id', 'month', 'scans_used', 'is_pro'])
                ->from($db->quoteName('numistr_scan_quota'))
                ->where($db->quoteName('user_id') . ' = ' . (int)$user->id)
                ->where($db->quoteName('month') . ' = ' . $db->quote($currentMonth));

            $db->setQuery($quotaQuery);
            $quotaRecord = $db->loadAssoc();

            if (!$quotaRecord) {
                // Create new quota record
                $insertQuery = $db->getQuery(true)
                    ->insert($db->quoteName('numistr_scan_quota'))
                    ->columns([$db->quoteName('user_id'), $db->quoteName('month'), $db->quoteName('scans_used'), $db->quoteName('is_pro')])
                    ->values((int)$user->id . ', ' . $db->quote($currentMonth) . ', 0, ' . (int)$isPro);
                $db->setQuery($insertQuery);
                $db->execute();

                $scansUsed = 0;
            } else {
                $scansUsed = (int)$quotaRecord['scans_used'];
            }

            // Check quota limit
            $scanLimit = $isPro ? ($proLimit === -1 ? 999999 : $proLimit) : $freeLimit;
            $remaining = $scanLimit - $scansUsed;

            if ($remaining <= 0 && !$isPro) {
                $this->responseHelper->sendError(429, 'Quota Exceeded', 'Monthly scan limit reached. Upgrade to Pro for high-capacity recognition.');
                return;
            }

            // === PROXY TO AI SERVICE ===
            $aiConfig = $this->config['AI_SERVICE'] ?? [];
            $aiServiceUrl = $aiConfig['url'] ?? 'https://ai.numistr.org';
            $aiTimeout = $aiConfig['timeout'] ?? 30;
            $verifySsl = $aiConfig['verify_ssl'] ?? true;

            // Read image file
            $imageData = file_get_contents($files['tmp_name']);
            if ($imageData === false) {
                $this->responseHelper->sendError(500, 'Internal Error', 'Failed to read uploaded image');
                return;
            }

            // Check for optional reverse image
            $reverseFiles = $app->input->files->get('reverse');
            $reverseData = null;
            if ($reverseFiles && isset($reverseFiles['tmp_name']) && is_uploaded_file($reverseFiles['tmp_name'])) {
                $reverseData = file_get_contents($reverseFiles['tmp_name']);
            }

            // Build multipart request to AI Service
            $boundary = 'NumisTR' . uniqid();
            $body = '';

            // Add obverse image
            $body .= "--{$boundary}\r\n";
            $body .= "Content-Disposition: form-data; name=\"image\"; filename=\"obverse.jpg\"\r\n";
            $body .= "Content-Type: image/jpeg\r\n\r\n";
            $body .= $imageData . "\r\n";

            // Add reverse image if provided
            if ($reverseData) {
                $body .= "--{$boundary}\r\n";
                $body .= "Content-Disposition: form-data; name=\"reverse\"; filename=\"reverse.jpg\"\r\n";
                $body .= "Content-Type: image/jpeg\r\n\r\n";
                $body .= $reverseData . "\r\n";
            }

            $body .= "--{$boundary}--\r\n";

            // Make request to AI Service
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $aiServiceUrl . '/recognize',
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: multipart/form-data; boundary=' . $boundary,
                    'Accept: application/json',
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $aiTimeout,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => $verifySsl,
                CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
            ]);

            $aiResponse = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);

            // Handle AI Service errors
            if ($aiResponse === false || !empty($curlError)) {
                $this->dbg('ai-service-error', $curlError);
                $this->responseHelper->sendError(503, 'AI Service Unavailable', 'Recognition service temporarily unavailable. Please try again later.');
                return;
            }

            if ($httpCode !== 200) {
                $this->dbg('ai-service-http-error', "HTTP {$httpCode}: {$aiResponse}");
                $this->responseHelper->sendError(502, 'AI Service Error', 'Recognition failed. Please try again.');
                return;
            }

            // Parse AI response
            $aiResult = json_decode($aiResponse, true);
            if (!$aiResult) {
                $this->responseHelper->sendError(502, 'AI Service Error', 'Invalid response from recognition service.');
                return;
            }

            // === SUCCESS - INCREMENT QUOTA ===
            $updateQuery = $db->getQuery(true)
                ->update($db->quoteName('numistr_scan_quota'))
                ->set($db->quoteName('scans_used') . ' = ' . $db->quoteName('scans_used') . ' + 1')
                ->where($db->quoteName('user_id') . ' = ' . (int)$user->id)
                ->where($db->quoteName('month') . ' = ' . $db->quote($currentMonth));
            $db->setQuery($updateQuery);
            $db->execute();

            // Enrich AI results with Joomla data (thumbnail URLs)
            $matches = $aiResult['matches'] ?? [];
            foreach ($matches as &$match) {
                $articleId = (int)($match['variant_id'] ?? $match['article_id'] ?? 0);
                if ($articleId > 0) {
                    // Get thumbnail URL from Joomla
                    $images = $this->getVariantImages($db, $articleId, 0, 1);
                    $match['thumbnail_url'] = !empty($images) ? $images[0]['url'] : null;
                    $match['article_id'] = $articleId;
                }
            }
            unset($match);

            // Calculate reset date
            $resetDate = date('Y-m-01', strtotime('first day of next month'));

            // Build final response with quota info
            $payload = [
                'matches' => $matches,
                'processing_time_ms' => $aiResult['processing_time_ms'] ?? null,
                'ocr_text' => $aiResult['ocr_text'] ?? null,
                'quota' => [
                    'scans_used' => $scansUsed + 1,
                    'scan_limit' => $isPro ? -1 : $freeLimit,
                    'remaining' => $isPro ? -1 : max(0, $remaining - 1),
                    'is_pro' => $isPro,
                    'reset_date' => $resetDate,
                ],
            ];

            $this->responseHelper->sendJson($payload);

        } catch (\Throwable $e) {
            $this->dbg('recognition-exception', $e->getMessage());
            $this->responseHelper->sendServerError($e);
        }
    }

    /**
     * GET /v1/anon/scan-quota — M17 oturumsuz deneme hakki (X-Device-Id basligi).
     * Oturum gerekmez; yalnizca okur, hak dusmez. Anahtarlar /v1/user/scan-quota ile ayni
     * (istemci ayni ayristiriciyi kullanir) + enabled ve tier. Deneme kapaliysa ya da sayim
     * yapilamiyorsa enabled=false, remaining=0: istemci giris penceresini gosterir.
     */
    private function handleAnonScanQuota(string $uri): void
    {
        $this->dbg('anon-scan-quota', $uri);

        if (!class_exists('AnonTrialHelper')) {
            $this->responseHelper->sendError(503, 'Service Unavailable', 'Anonymous trial not installed');
            return;
        }

        $deviceHash = AnonTrialHelper::deviceHash($_SERVER['HTTP_X_DEVICE_ID'] ?? '');

        if ($deviceHash === null) {
            $this->responseHelper->sendError(400, 'Bad Request', 'X-Device-Id header required');
            return;
        }

        $trial   = new AnonTrialHelper(null, $this->config);
        $enabled = $trial->getSettings()['enabled'];
        $used    = $enabled ? $trial->used($deviceHash) : null;
        $quota   = $trial->quota($used);
        $usable  = $enabled && $used !== null;

        $this->responseHelper->sendJson([
            'enabled'    => $usable,
            'scans_used' => $quota['used'],
            'scan_limit' => $quota['limit'],
            'remaining'  => $usable ? $quota['remaining'] : 0,
            'is_pro'     => false,
            'reset_date' => null,
            'tier'       => 'anonymous',
        ], true);
    }

    /**
     * POST /v1/auth/resend-verification — A23 (1.19.0): e-posta doğrulama iletisini yeniden gönder.
     *
     * Gövde yok. Kimlik YALNIZ `Authorization: Bearer <Auth0 ID token>`; imza her zaman doğrulanır
     * (AUTH0.mode'dan bağımsız — burada bir eylem tetikleniyor). Joomla hesabı gerekmez: doğrulanmamış
     * e-postaya hesap açılmadığı için bu kullanıcının Joomla hesabı zaten yoktur.
     *
     * Yanıtlar: 200 {sent:true, retry_after} · 200 {sent:false, code:ALREADY_VERIFIED} ·
     * 400 NOT_APPLICABLE (sosyal giriş) · 401 INVALID_TOKEN · 429 RESEND_RATE_LIMITED (+Retry-After) ·
     * 502 RESEND_FAILED · 503 RESEND_UNAVAILABLE. Hata kodu `errors[0].error_code`'da.
     */
    private function handleResendVerification(string $uri): void
    {
        $this->dbg('auth-resend-verification', $uri);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->responseHelper->sendError(405, 'Method Not Allowed', 'Only POST method is allowed');
            return;
        }

        if (!class_exists('VerificationResendHelper') || !class_exists('Auth0ManagementClient') || !class_exists('NumisTRJwtVerifier')) {
            $this->responseHelper->sendError(503, 'Service Unavailable', 'Resend not installed', ['error_code' => 'RESEND_UNAVAILABLE']);
            return;
        }

        // Kaba istek sınırı; asıl tavanlar (kişi başına dakikada 1 / günde 5, genel saatte 30) yardımcıda.
        $this->checkRateLimit('auth-resend', 10);

        $claims = null;
        $auth   = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if (preg_match('/^Bearer\s+(\S+)$/i', trim($auth), $m)) {
            $verifier = new NumisTRJwtVerifier($this->config['AUTH0'] ?? []);
            $claims   = $verifier->verify($m[1]);

            if ($claims === null) {
                $this->dbg('auth-resend-jwt-failed', $verifier->getLastError());
            }
        }

        $helper = new VerificationResendHelper($this->config);
        $res    = $helper->resend($claims);

        if ($helper->getLastError() !== '') {
            $this->dbg('auth-resend-auth0-error', $helper->getLastError());
        }

        if ($res['status'] === 200) {
            $this->responseHelper->sendJson($res['body'], true);
            return;
        }

        $titles = [400 => 'Bad Request', 401 => 'Unauthorized', 429 => 'Too Many Requests', 502 => 'Bad Gateway', 503 => 'Service Unavailable'];

        $this->responseHelper->sendError(
            $res['status'],
            $titles[$res['status']] ?? 'Error',
            null,
            ['error_code' => $res['code'], 'retry_after' => $res['retry_after']]
        );
    }

    /**
     * POST /v1/user/web-handoff — 1.28.0: uygulamada girişli kullanıcıyı sitede de girişli açmak için tek kullanımlık
     * geçiş adresi. Gövde (isteğe bağlı) `{"return": "/tr/hesabim", "lang": "tr"}`. Kimlik: requireAuth() (Bearer).
     *
     * Yanıtlar: 200 {data:{url, expires_in}} (no-store) · 405 METHOD_NOT_ALLOWED · 401 · 429 RATE_LIMITED (+retry_after) ·
     * 503 HANDOFF_UNAVAILABLE (yardımcı ya da tablo yok; uygulama düz adrese düşer). Akış ve güvenlik: WebHandoffHelper.
     */
    private function handleWebHandoff(string $uri): void
    {
        $this->dbg('user-web-handoff', $uri);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->responseHelper->sendError(405, 'Method Not Allowed', 'Only POST method is allowed', ['error_code' => 'METHOD_NOT_ALLOWED']);
            return;
        }

        if (!class_exists('WebHandoffHelper')) {
            $this->responseHelper->sendError(503, 'Service Unavailable', 'Web handoff not installed', ['error_code' => 'HANDOFF_UNAVAILABLE']);
            return;
        }

        $settings = WebHandoffHelper::settings($this->config);
        $this->checkRateLimit('user-web-handoff', $settings['ip_per_minute'], 'RATE_LIMITED');

        $user = $this->requireAuth();
        $body = WebHandoffHelper::parseBody((string) file_get_contents('php://input'));

        try {
            $res = WebHandoffHelper::issue(
                Factory::getDbo(),
                $settings,
                (int) $user->id,
                WebHandoffHelper::safeReturn($body['return'], $body['lang']),
                time(),
                WebHandoffHelper::lang($body['lang'])
            );
        } catch (\Throwable $e) {
            $this->dbg('user-web-handoff-failed', $e->getMessage());
            $this->responseHelper->sendError(503, 'Service Unavailable', 'Web handoff unavailable', ['error_code' => 'HANDOFF_UNAVAILABLE']);
            return;
        }

        if ($res['status'] === 200) {
            $this->responseHelper->sendJson(['data' => $res['body']], true);
            return;
        }

        $this->responseHelper->sendError(
            $res['status'],
            $res['status'] === 429 ? 'Too Many Requests' : 'Unauthorized',
            null,
            ['error_code' => $res['code'], 'retry_after' => $res['retry_after'] ?? null]
        );
    }

    /**
     * POST /v1/user/delete — 1.20.0: uygulama içi hesap silme (App Store 5.1.1(v)). Silme HEMEN yapılır.
     *
     * Gövde `{"confirm": true}`. Kimlik YALNIZ `Authorization: Bearer <Auth0 ID token>`; imza her zaman doğrulanır.
     * requireAuth() kullanılmaz: o yol hesap açar ve doğrulanmamış e-postada 401 verir — doğrulanmamış `auth0|`
     * kullanıcısı da (Joomla hesabı olmadan) silinebilmeli. Akış ve sıra: AccountDeletionHelper.
     *
     * Yanıtlar: 200 {data:{deleted:true, auth0_users_deleted:int, web_subscription_canceled:bool|null}} (no-store) ·
     * 405 METHOD_NOT_ALLOWED · 400 CONFIRM_REQUIRED · 401 UNAUTHORIZED · 403 ACCOUNT_PROTECTED ·
     * 429 RATE_LIMITED (+retry_after) · 502 AUTH0_DELETE_FAILED (Joomla'da hiçbir şey silinmedi) ·
     * 503 DELETE_UNAVAILABLE · 500 DELETE_FAILED. Hata kodu `errors[0].error_code`'da.
     */
    private function handleUserDelete(string $uri): void
    {
        $this->dbg('user-delete', $uri);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->responseHelper->sendError(405, 'Method Not Allowed', 'Only POST method is allowed', ['error_code' => 'METHOD_NOT_ALLOWED']);
            return;
        }

        if (!class_exists('AccountDeletionHelper') || !class_exists('Auth0ManagementClient') || !class_exists('NumisTRJwtVerifier')) {
            $this->responseHelper->sendError(503, 'Service Unavailable', 'Account deletion not installed', ['error_code' => 'DELETE_UNAVAILABLE']);
            return;
        }

        $settings = AccountDeletionHelper::settings($this->config);

        // Kaba IP sınırı; kişi başına saatlik tavan yardımcıda (sha256(sub)).
        $this->checkRateLimit('user-delete', $settings['ip_per_minute'], 'RATE_LIMITED');

        // Gövde YALNIZ onay için okunur; kimlik asla gövdeden alınmaz.
        if (!AccountDeletionHelper::confirmed((string) file_get_contents('php://input'))) {
            $this->responseHelper->sendError(400, 'Bad Request', 'Body must be {"confirm": true}', ['error_code' => 'CONFIRM_REQUIRED']);
            return;
        }

        $claims = null;
        $auth   = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if (preg_match('/^Bearer\s+(\S+)$/i', trim($auth), $m)) {
            $verifier = new NumisTRJwtVerifier($this->config['AUTH0'] ?? []);
            $claims   = $verifier->verify($m[1]);

            if ($claims === null) {
                $this->dbg('user-delete-jwt-failed', $verifier->getLastError());
            }
        }

        $helper = new AccountDeletionHelper($this->config);
        $res    = $helper->run($claims);

        // 401 dışındaki her sonuç günlüğe (e-posta yazılmaz): administrator/logs/numistr_user_delete.php
        if ($res['status'] !== 401) {
            AccountDeletionHelper::writeLog($res['log'], $res['error']);
        }

        if ($res['status'] === 200) {
            $this->responseHelper->sendJson(['data' => $res['body']], true);
            return;
        }

        $titles = [401 => 'Unauthorized', 403 => 'Forbidden', 429 => 'Too Many Requests', 500 => 'Internal Server Error', 502 => 'Bad Gateway', 503 => 'Service Unavailable'];

        $this->responseHelper->sendError(
            $res['status'],
            $titles[$res['status']] ?? 'Error',
            null,
            ['error_code' => $res['code'], 'retry_after' => $res['retry_after']]
        );
    }

    /**
     * GET /v1/user/scan-quota
     * Returns user's current scan quota status
     */
    private function handleScanQuota(string $uri): void
    {
        $this->dbg('scan-quota', $uri);

        // Auth required
        $user = $this->requireAuth();

        try {
            $db = Factory::getDbo();
            $isPro = $this->authHelper->hasProSubscription($user);
            $currentMonth = date('Y-m');

            // Get quota config from constants
            $quotaConfig = $this->config['QUOTA'] ?? ['free_limit' => 10, 'pro_limit' => -1];
            $freeLimit = (int)($quotaConfig['free_limit'] ?? 10);
            $proLimit = (int)($quotaConfig['pro_limit'] ?? -1);

            // Get quota record (is_pro her zaman grup üyeliğinden hesaplanır; tablodaki
            // is_pro kolonu yalnızca aylık geçmiş kaydıdır, karar için kullanılmaz)
            $quotaQuery = $db->getQuery(true)
                ->select($db->quoteName('scans_used'))
                ->from($db->quoteName('numistr_scan_quota'))
                ->where($db->quoteName('user_id') . ' = ' . (int)$user->id)
                ->where($db->quoteName('month') . ' = ' . $db->quote($currentMonth));

            $db->setQuery($quotaQuery);
            $quotaRecord = $db->loadAssoc();

            $scansUsed = $quotaRecord ? (int)$quotaRecord['scans_used'] : 0;
            $scanLimit = $isPro ? $proLimit : $freeLimit;
            $remaining = $isPro ? -1 : max(0, $freeLimit - $scansUsed);

            // Calculate reset date (first day of next month)
            $resetDate = date('Y-m-01', strtotime('first day of next month'));

            $payload = [
                'scans_used' => $scansUsed,
                'scan_limit' => $scanLimit, // -1 means unlimited
                'remaining' => $remaining,  // -1 means unlimited
                'is_pro' => $isPro,
                'reset_date' => $resetDate,
            ];

            $this->responseHelper->sendJson($payload, true); // A21: kullaniciya ozel yanit, paylasimli onbellege girmez

        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }

    /**
     * POST /v1/university-application
     * Handles university student pro subscription applications
     */
    private function handleUniversityApplication(string $uri): void
    {
        $this->dbg('university-application', $uri);

        // Only POST method allowed
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method !== 'POST') {
            $this->responseHelper->sendError(405, 'Method Not Allowed', 'Only POST method is allowed');
            return;
        }

        // Rate limit: 5 applications per hour per IP
        $this->checkRateLimit('university-application', 5);

        try {
            $result = UniversityApplicationHelper::processApplication();

            if ($result['success']) {
                $this->responseHelper->sendJson([
                    'success' => true,
                    'message' => $result['message'],
                    'data' => [
                        'application_id' => $result['application_id']
                    ]
                ]);
            } else {
                $this->responseHelper->sendError(
                    400,
                    $result['error'],
                    $result['message']
                );
            }

        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }

    /** TR blog kök kategorisi; diğer dillerin kökü buna ilişkilendirmeyle bağlı. */
    private const BLOG_ROOT_CAT_ID = 8;

    /**
     * İstenen dildeki blog kök kategorisi (`?lang=tr|en|…`).
     *
     * Dil verilmezse ya da o dilde ilişkili blog kategorisi yoksa TR kökü döner:
     * dil göndermeyen uygulama sürümleri (≤ 0.5.2) bugünkü sonucu alır. Yeni dil
     * için kod değişmez — blog kategorisini o dilde açıp Joomla'da TR kökle
     * ilişkilendirmek (com_categories.item) yeter.
     */
    private function blogRootCatId($db): int
    {
        $lang = strtolower(trim((string) Factory::getApplication()->input->getString('lang', '')));
        if (!preg_match('/^[a-z]{2}$/', $lang)) {
            return self::BLOG_ROOT_CAT_ID;
        }

        $query = $db->getQuery(true)
            ->select($db->quoteName('cat.id'))
            ->from($db->quoteName('#__associations', 'a1'))
            ->join('INNER', $db->quoteName('#__associations', 'a2')
                . ' ON ' . $db->quoteName('a2.key') . ' = ' . $db->quoteName('a1.key')
                . ' AND ' . $db->quoteName('a2.context') . ' = ' . $db->quoteName('a1.context'))
            ->join('INNER', $db->quoteName('#__categories', 'cat')
                . ' ON ' . $db->quoteName('cat.id') . ' = ' . $db->quoteName('a2.id'))
            ->where($db->quoteName('a1.context') . ' = ' . $db->quote('com_categories.item'))
            ->where($db->quoteName('a1.id') . ' = ' . self::BLOG_ROOT_CAT_ID)
            ->where($db->quoteName('cat.language') . ' LIKE ' . $db->quote($lang . '-%'))
            ->where($db->quoteName('cat.published') . ' = 1');
        $db->setQuery($query, 0, 1);
        $id = (int) $db->loadResult();

        return $id > 0 ? $id : self::BLOG_ROOT_CAT_ID;
    }

    /**
     * GET /v1/articles?page=&limit=&category_id=
     * Yayındaki blog makalelerini sayfalı listeler (mobil blog listesi).
     * Yanıt öğeleri mobil Article modeliyle birebir:
     * id, title, intro, category, category_id, created, modified
     */
    private function handleArticlesList(string $uri): void
    {
        $this->dbg('articles-list', $uri);

        try {
            $db = Factory::getDbo();
            $app = Factory::getApplication();
            $blogCatId = $this->blogRootCatId($db); // ?lang=xx; yoksa TR kökü

            $page  = max(1, (int)$app->input->get('page', 1));
            $limit = (int)$app->input->get('limit', 20);
            $limit = max(1, min(50, $limit));
            $categoryId = (int)$app->input->get('category_id', 0);

            // Blog kategorisi + alt kategorileri
            $catQuery = $db->getQuery(true)
                ->select('id')
                ->from($db->quoteName('#__categories'))
                ->where($db->quoteName('parent_id') . ' = ' . (int)$blogCatId)
                ->where($db->quoteName('published') . ' = 1');
            $db->setQuery($catQuery);
            $subCatIds = $db->loadColumn() ?: [];
            $allCatIds = array_merge([$blogCatId], array_map('intval', $subCatIds));

            // category_id verilmişse blog ağacının içinde olmalı
            if ($categoryId > 0) {
                if (!in_array($categoryId, $allCatIds, true)) {
                    $this->responseHelper->sendJson(['data' => [], 'meta' => ['page' => $page, 'limit' => $limit, 'total' => 0]]);
                    return;
                }
                $filterCatIds = [$categoryId];
            } else {
                $filterCatIds = $allCatIds;
            }

            $catIdsSql = implode(',', array_map('intval', $filterCatIds));

            $countQuery = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__content'))
                ->where($db->quoteName('catid') . ' IN (' . $catIdsSql . ')')
                ->where($db->quoteName('state') . ' = 1');
            $db->setQuery($countQuery);
            $total = (int)$db->loadResult();

            $listQuery = $db->getQuery(true)
                ->select([
                    $db->quoteName('c.id'),
                    $db->quoteName('c.title'),
                    $db->quoteName('c.introtext'),
                    $db->quoteName('c.catid'),
                    $db->quoteName('c.created'),
                    $db->quoteName('c.modified'),
                    $db->quoteName('cat.title', 'category_name'),
                ])
                ->from($db->quoteName('#__content', 'c'))
                ->join('LEFT', $db->quoteName('#__categories', 'cat')
                    . ' ON ' . $db->quoteName('cat.id') . ' = ' . $db->quoteName('c.catid'))
                ->where($db->quoteName('c.catid') . ' IN (' . $catIdsSql . ')')
                ->where($db->quoteName('c.state') . ' = 1')
                ->order($db->quoteName('c.created') . ' DESC')
                ->setLimit($limit, ($page - 1) * $limit);
            $db->setQuery($listQuery);
            $rows = $db->loadAssocList() ?: [];

            $items = [];
            foreach ($rows as $row) {
                $introRaw = (string)($row['introtext'] ?? '');
                if (class_exists('ArticleFigureHelper')) {
                    $introRaw = ArticleFigureHelper::stripCodes($introRaw);
                }
                $intro = strip_tags($introRaw);
                $intro = mb_substr($intro, 0, 200, 'UTF-8');
                if (mb_strlen(strip_tags($introRaw), 'UTF-8') > 200) {
                    $intro .= '...';
                }

                $items[] = [
                    'id'          => (int)$row['id'],
                    'title'       => $row['title'],
                    'intro'       => $intro,
                    'category'    => $row['category_name'] ?: 'Blog',
                    'category_id' => (int)$row['catid'],
                    'created'     => $row['created'],
                    'modified'    => ($row['modified'] && $row['modified'] !== '0000-00-00 00:00:00')
                        ? $row['modified'] : null,
                ];
            }

            $this->responseHelper->sendJson([
                'data' => $items,
                'meta' => ['page' => $page, 'limit' => $limit, 'total' => $total],
            ]);
        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }

    /**
     * GET /v1/articles/featured
     * Returns daily rotating featured article from blog category (ID=8)
     */
    private function handleArticlesFeatured(string $uri): void
    {
        $this->dbg('articles-featured', $uri);

        try {
            $db = Factory::getDbo();
            $blogCatId = $this->blogRootCatId($db); // ?lang=xx; yoksa TR kökü

            // Get all subcategories of blog category
            $catQuery = $db->getQuery(true)
                ->select('id')
                ->from($db->quoteName('#__categories'))
                ->where($db->quoteName('parent_id') . ' = ' . (int)$blogCatId)
                ->where($db->quoteName('published') . ' = 1');

            $db->setQuery($catQuery);
            $subCatIds = $db->loadColumn() ?: [];

            // Include parent blog category too
            $allCatIds = array_merge([$blogCatId], $subCatIds);

            if (empty($allCatIds)) {
                $this->responseHelper->sendError(404, 'No blog categories found');
                return;
            }

            $catIdsSql = implode(',', array_map('intval', $allCatIds));
            $alanlar   = ['c.id', 'c.title', 'c.alias', 'c.introtext', 'c.fulltext', 'c.catid', 'c.created', 'c.modified'];

            // 1.31.0 GÜNÜN HİKÂYESİ: o gün (TR saati) yayımlanan blog yazısı varsa odur (sabah 07:05 planlı yayını);
            // site, sosyal medya ve uygulama aynı gün aynı hikâyeyi anlatır.
            $tz    = new \DateTimeZone('Europe/Istanbul');
            $gun   = new \DateTime('today', $tz);
            $bas   = (clone $gun)->setTimezone(new \DateTimeZone('UTC'));
            $son   = (clone $bas)->modify('+1 day');
            $simdi = Factory::getDate()->toSql();
            $db->setQuery($db->getQuery(true)
                ->select($db->quoteName($alanlar))
                ->from($db->quoteName('#__content', 'c'))
                ->where($db->quoteName('c.catid') . ' IN (' . $catIdsSql . ')')
                ->where($db->quoteName('c.state') . ' = 1')
                ->where($db->quoteName('c.publish_up') . ' >= ' . $db->quote($bas->format('Y-m-d H:i:s')))
                ->where($db->quoteName('c.publish_up') . ' < ' . $db->quote($son->format('Y-m-d H:i:s')))
                ->where($db->quoteName('c.publish_up') . ' <= ' . $db->quote($simdi))
                ->order($db->quoteName('c.publish_up') . ' DESC')
                ->setLimit(1));
            $article = $db->loadAssoc();
            $reason  = 'today';

            // 1.35.0: yeni yazı yoksa haftada iki gün kart hikâyesi olan bir yazı (NumisTRStories::GUNLER).
            $lang       = Factory::getApplication()->input->getString('lang', 'tr') === 'en' ? 'en' : 'tr';
            $hikayeler  = $this->yayindakiHikayeler($db, $lang);
            $gununKenti = !$article && $hikayeler ? NumisTRStories::gununKenti(array_keys($hikayeler), $gun) : null;

            if ($gununKenti !== null) {
                $reason = 'rotation';
                $db->setQuery($db->getQuery(true)
                    ->select($db->quoteName($alanlar))
                    ->from($db->quoteName('#__content', 'c'))
                    ->where($db->quoteName('c.id') . ' = ' . (int)$hikayeler[$gununKenti]['yazi']));
                $article = $db->loadAssoc();
            }

            if (!$article) {
                // Yoksa günlük dönüşüm: yer / hükümdar etiketli (sikkeye bağlı) yazılar arasında; hiç yoksa bütün yazılar.
                $reason   = 'rotation';
                $etiketli = 'EXISTS (SELECT 1 FROM ' . $db->quoteName('#__contentitem_tag_map', 'm')
                    . ' JOIN ' . $db->quoteName('#__tags', 't') . ' ON t.id = m.tag_id'
                    . ' JOIN ' . $db->quoteName('#__tags', 'p') . ' ON p.id = t.parent_id'
                    . " WHERE m.type_alias = 'com_content.article' AND m.content_item_id = c.id"
                    . " AND p.alias IN ('yerler', 'hukumdarlar'))";
                $kume = function ($q) use ($db, $catIdsSql) {
                    return $q->from($db->quoteName('#__content', 'c'))
                        ->where($db->quoteName('c.catid') . ' IN (' . $catIdsSql . ')')
                        ->where($db->quoteName('c.state') . ' = 1');
                };

                $db->setQuery($kume($db->getQuery(true)->select('COUNT(*)'))->where($etiketli));
                $totalArticles = (int)$db->loadResult();

                if ($totalArticles === 0) {
                    $etiketli = '1 = 1';
                    $db->setQuery($kume($db->getQuery(true)->select('COUNT(*)')));
                    $totalArticles = (int)$db->loadResult();
                }

                if ($totalArticles === 0) {
                    $this->responseHelper->sendError(404, 'No articles found');
                    return;
                }

                // Günlük dönüşüm: tarih (TR) tohumu, gün boyu aynı yazı
                $offset = crc32($gun->format('Y-m-d')) % $totalArticles;
                $db->setQuery($kume($db->getQuery(true)->select($db->quoteName($alanlar)))
                    ->where($etiketli)
                    ->order($db->quoteName('c.id') . ' ASC')
                    ->setLimit(1, $offset));
                $article = $db->loadAssoc();
            }

            if (!$article) {
                $this->responseHelper->sendError(404, 'Article not found');
                return;
            }

            // Hikâyenin sikkesi: yazıdaki ilk görselli sikke (TR katalog kimliği + 480 px küçük görsel); yoksa null.
            $coin = null;

            if (class_exists('NumisTRRelatedArticles')) {
                try {
                    $sikkeler = array_slice(NumisTRRelatedArticles::yazininSikkeleri(
                        (string)$article['introtext'] . ' ' . (string)$article['fulltext']), 0, 8);

                    if ($sikkeler) {
                        $basliklar = $db->setQuery($db->getQuery(true)
                            ->select($db->quoteName(['id', 'title']))
                            ->from($db->quoteName('#__content'))
                            ->where($db->quoteName('id') . ' IN (' . implode(',', $sikkeler) . ')'))->loadAssocList('id', 'title') ?: [];
                        $satirlar  = $this->attachListThumbs($db, array_map(function ($i) { return ['article_id' => $i]; }, $sikkeler));

                        foreach ($satirlar as $s) {
                            if (!empty($s['thumb_url'])) {
                                $coin = ['id' => (int)$s['article_id'], 'title' => (string)($basliklar[$s['article_id']] ?? ''),
                                    'thumb_url' => $s['thumb_url']];
                                break;
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    $coin = null;
                }
            }

            // Get category name
            $catNameQuery = $db->getQuery(true)
                ->select('title')
                ->from($db->quoteName('#__categories'))
                ->where($db->quoteName('id') . ' = ' . (int)$article['catid']);
            $db->setQuery($catNameQuery);
            $categoryName = $db->loadResult() ?: 'Blog';

            // Strip HTML and limit intro text to 150 characters
            $introRaw = (string)($article['introtext'] ?? '');
            if (class_exists('ArticleFigureHelper')) {
                $introRaw = ArticleFigureHelper::stripCodes($introRaw);
            }
            $intro = strip_tags($introRaw);
            $intro = mb_substr($intro, 0, 150, 'UTF-8');
            if (mb_strlen($intro, 'UTF-8') >= 150) {
                $intro .= '...';
            }

            $payload = [
                'data' => [
                    'id' => (int)$article['id'],
                    'title' => $article['title'],
                    'intro' => $intro,
                    'category' => $categoryName,
                    'category_id' => (int)$article['catid'],
                    'created' => $article['created'],
                    // 1.31.0 (eklemeli; eski uygulamalar yok sayar)
                    'reason' => $reason,
                    'coin' => $coin,
                    // 1.35.0 (eklemeli): yazının kart hikâyesi (yoksa null) ve "Tüm hikâyeler" bağlantısı için bayrak
                    'story' => $this->yazininHikayesi($db, $hikayeler, (int)$article['id']),
                    'stories_available' => (bool)$hikayeler,
                ]
            ];

            $this->responseHelper->sendJson($payload);

        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }

    /**
     * GET /v1/stories?lang=tr|en  (1.35.0, M62)
     * Yazısı yayında olan kart hikâyeleri, en yeni yazı önce. Modül ya da yardımcı yoksa boş dizi.
     */
    private function handleStories(string $uri): void
    {
        $this->dbg('stories', $uri);
        $this->checkRateLimit('stories', $this->config['RATE_LIMITS']['default'] ?? 60);

        try {
            $db    = Factory::getDbo();
            $lang  = Factory::getApplication()->input->getString('lang', 'tr') === 'en' ? 'en' : 'tr';
            $liste = $this->yayindakiHikayeler($db, $lang);
            uasort($liste, function ($a, $b) { return $b['yazi'] <=> $a['yazi']; });

            $this->responseHelper->sendJson(['data' => $this->hikayeOgeleri($db, $liste)]);
        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }

    /** Hikâye hatası günün yazısını düşürmez: boş dizi. */
    private function yayindakiHikayeler($db, string $lang): array
    {
        try {
            return class_exists('NumisTRStories') ? NumisTRStories::yayindakiler($db, $lang) : [];
        } catch (\Throwable $e) {
            $this->dbg('stories-error', $e->getMessage());
            return [];
        }
    }

    private function yazininHikayesi($db, array $hikayeler, int $yazi): ?array
    {
        try {
            return $this->hikayeOgeleri($db, array_filter($hikayeler, function ($k) use ($yazi) {
                return (int)$k['yazi'] === $yazi;
            }))[0] ?? null;
        } catch (\Throwable $e) {
            $this->dbg('stories-error', $e->getMessage());
            return null;
        }
    }

    /** [kent => kayıt] → yanıt öğeleri; görseller getVariantImages'in lisans kapısından geçer. */
    private function hikayeOgeleri($db, array $hikayeler): array
    {
        $sikkeler = array_filter(array_map('intval', array_column($hikayeler, 'variant')));
        $adlar    = $sikkeler ? ($db->setQuery($db->getQuery(true)
            ->select($db->quoteName(['id', 'title']))
            ->from($db->quoteName('#__content'))
            ->where($db->quoteName('state') . ' = 1')
            ->where($db->quoteName('id') . ' IN (' . implode(',', $sikkeler) . ')'))->loadAssocList('id', 'title') ?: []) : [];
        $sonuc = [];

        foreach ($hikayeler as $kent => $k) {
            $v       = (int)$k['variant'];
            $gorsel  = isset($adlar[$v]) ? $this->getVariantImages($db, $v, 0, 1) : [];
            $sonuc[] = NumisTRStories::oge((int)$kent, $k, $gorsel, (string)($adlar[$v] ?? ''));
        }

        return $sonuc;
    }

    /**
     * GET /v1/articles/categories
     * Returns list of blog categories
     */
    private function handleArticlesCategories(string $uri): void
    {
        $this->dbg('articles-categories', $uri);

        try {
            $db = Factory::getDbo();
            $blogCatId = $this->blogRootCatId($db); // ?lang=xx; yoksa TR kökü

            // Get all subcategories
            $query = $db->getQuery(true)
                ->select([
                    $db->quoteName('id'),
                    $db->quoteName('title'),
                    $db->quoteName('alias'),
                    $db->quoteName('description'),
                ])
                ->from($db->quoteName('#__categories'))
                ->where($db->quoteName('parent_id') . ' = ' . (int)$blogCatId)
                ->where($db->quoteName('published') . ' = 1')
                ->order($db->quoteName('lft') . ' ASC');

            $db->setQuery($query);
            $categories = $db->loadAssocList() ?: [];

            $data = array_map(function($cat) {
                return [
                    'id' => (int)$cat['id'],
                    'name' => $cat['title'],
                    'slug' => $cat['alias'],
                    'description' => strip_tags($cat['description'] ?? ''),
                ];
            }, $categories);

            $this->responseHelper->sendJson(['data' => $data]);

        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }

    /**
     * GET /v1/articles/{id}
     * Returns full article content
     */
    private function handleArticleDetail(string $uri, int $articleId): void
    {
        $this->dbg('article-detail', $uri);

        try {
            $db = Factory::getDbo();
            $blogCatId = 8;

            // Get article
            $query = $db->getQuery(true)
                ->select([
                    $db->quoteName('ct.id'),
                    $db->quoteName('ct.title'),
                    $db->quoteName('ct.alias'),
                    $db->quoteName('ct.introtext'),
                    $db->quoteName('ct.fulltext'),
                    $db->quoteName('ct.catid'),
                    $db->quoteName('ct.language'),
                    $db->quoteName('ct.created'),
                    $db->quoteName('ct.modified'),
                    $db->quoteName('cat.title', 'category_name'),
                ])
                ->from($db->quoteName('#__content', 'ct'))
                ->join('LEFT', $db->quoteName('#__categories', 'cat') . ' ON ' . $db->quoteName('cat.id') . ' = ' . $db->quoteName('ct.catid'))
                ->where($db->quoteName('ct.id') . ' = ' . (int)$articleId)
                ->where($db->quoteName('ct.state') . ' = 1');

            $db->setQuery($query);
            $article = $db->loadAssoc();

            if (!$article) {
                $this->responseHelper->sendError(404, 'Article not found');
                return;
            }

            // Verify it's a blog article
            $catCheckQuery = $db->getQuery(true)
                ->select('1')
                ->from($db->quoteName('#__categories'))
                ->where('(' . $db->quoteName('id') . ' = ' . (int)$article['catid'] .
                       ' OR ' . $db->quoteName('parent_id') . ' = ' . (int)$blogCatId . ')')
                ->where($db->quoteName('published') . ' = 1');

            $db->setQuery($catCheckQuery);
            $isBlogArticle = (int)$db->loadResult();

            if (!$isBlogArticle) {
                $this->responseHelper->sendError(404, 'Article not found');
                return;
            }

            // Combine intro and full text
            $content = trim($article['introtext'] ?? '') . "\n\n" . trim($article['fulltext'] ?? '');
            $content = trim($content);

            // B14 figür kısa kodu: plg_content_numistr ile figür kurulur, kalan kod silinir (1.24.2)
            if (class_exists('ArticleFigureHelper')) {
                $content = ArticleFigureHelper::render($content, (int)$article['id'], (string)($article['language'] ?? ''));
            }

            $payload = [
                'data' => [
                    'id' => (int)$article['id'],
                    'title' => $article['title'],
                    'content' => $content, // Full HTML content
                    'category' => $article['category_name'] ?? 'Blog',
                    'category_id' => (int)$article['catid'],
                    'created' => $article['created'],
                    'modified' => $article['modified'],
                    // 1.30.0: YouTube videoları (uygulamada küçük resim kartı → YouTube). Tablo / yardımcı yoksa boş dizi.
                    'videos' => class_exists('NumisTRVideos')
                        ? NumisTRVideos::forArticle((int)$article['id'], str_starts_with((string)($article['language'] ?? ''), 'en') ? 'en' : 'tr', rtrim(Uri::root(), '/'))
                        : [],
                ]
            ];

            $this->responseHelper->sendJson($payload);

        } catch (\Throwable $e) {
            $this->responseHelper->sendServerError($e);
        }
    }
}