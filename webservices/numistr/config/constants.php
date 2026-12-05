<?php
defined('_JEXEC') or die;

/**
 * NumisTR API Constants
 * Tüm sabitler ve yapılandırma değerleri
 *
 * Gizli değerler (webhook secret vb.) bu dosyada DEĞİL, yanındaki
 * secrets.php dosyasında tutulur (git'e girmez, sunucuda oluşturulur).
 * Örnek şablon: config/secrets.example.php
 */
$secrets = [];

if (file_exists(__DIR__ . '/secrets.php')) {
    $loaded = include __DIR__ . '/secrets.php';

    if (is_array($loaded)) {
        $secrets = $loaded;
    }
}

return [
    // ================= Auth0 JWT doğrulama =================
    // Mobil uygulama Authorization: Bearer <ID token> gönderir.
    // ID token'ın aud claim'i Auth0 uygulamasının Client ID'sidir.
    'AUTH0' => [
        // Kabul edilen issuer'lar (Auth0 tenant URL'leri; sondaki / opsiyonel)
        'issuers' => [
            'https://dev-ja5k8sumb7005j4n.us.auth0.com/',
            // Custom domain (2026-09-05). Eskisiyle BİRLİKTE yaşar: JwtHelper JWKS URL'sini
            // token'ın kendi iss'inden türetir, bu yüzden iki issuer aynı anda geçerlidir.
            // Eskisi, mobil 0.5.2 yayılana kadar SİLİNMEZ (kapalı testteki 0.5.1 bunu kullanıyor).
            'https://login.numistr.org/',
        ],

        // Kabul edilen audience'lar (Auth0 Application Client ID'leri)
        'audiences' => [
            '5AFSce7JEdmyxBrwjwEI7IcnRnvXKF8c',
        ],

        // İzin verilen imza algoritmaları (alg=none / HS256 downgrade'e karşı beyaz liste)
        'algorithms' => ['RS256'],

        // 'enforce'  = imza geçersizse 401 (ÜRETİM AYARI)
        // 'log_only' = sadece logla, eski imzasız davranışı sürdür (kademeli geçiş için)
        'mode' => 'enforce',

        // Mevcut bir Joomla hesabına e-postayla bağlanmak için email_verified şartı
        'require_email_verified' => true,

        // Saat kayması toleransı (saniye)
        'leeway' => 60,

        // JWKS cache süresi (saniye) ve indirme timeout'u
        'jwks_ttl'     => 43200,
        'jwks_timeout' => 8,

        // Auth0 Management API M2M istemcisi (Auth0ManagementClient). Yetkiler: update:users + delete:users.
        //   A23 (1.19.0) POST /v1/auth/resend-verification → jobs/verification-email (update:users)
        //   1.20.0      POST /v1/user/delete               → DELETE /api/v2/users/{id} (delete:users)
        // Kimlik bilgileri secrets.php'de; bossa iki uc da 503 doner (ozellik kapali).
        'management' => [
            // Management API kanonik tenant adresinde calisir; custom domain (login.numistr.org) DEGIL.
            'domain'           => 'dev-ja5k8sumb7005j4n.us.auth0.com',
            'client_id'        => $secrets['auth0_m2m_client_id'] ?? '',
            'client_secret'    => $secrets['auth0_m2m_client_secret'] ?? '',
            // Iletideki baglanti bu uygulamanin ayarlariyla gelir (mobil uygulama, audiences[0]).
            'verify_client_id' => '5AFSce7JEdmyxBrwjwEI7IcnRnvXKF8c',
            'per_minute'       => 1,   // kisi basina
            'per_day'          => 5,   // kisi basina (UTC gun)
            'global_per_hour'  => 30,  // tum hesaplar; Auth0 e-posta + M2M belirtec kotasini korur
        ],
    ],

    // ================= Görsel lisans kapısı (1.20.0) =================
    // App Store "Content Rights": lisansı DOĞRULANMAMIŞ görseller (Kenom, DNB + küçük kaynaklar, ~2.100) REST API
    // yanıtlarından çıkarılır; serbest + NC (ADR-008 §3.2) kalır. Sınıflandırma tek kaynaktan: coins_images.license +
    // license_ok (NumisTRImageLicense). false = eski davranış (dosya geri almadan kapatma). Site bu kapsamda DEĞİL.
    'IMAGE_LICENSE' => [
        'hide_unverified' => true,
    ],

    // ================= Hesap silme (1.20.0, POST /v1/user/delete) =================
    // App Store 5.1.1(v). Silme hemen yapilir; akis AccountDeletionHelper'da.
    // 1.28.0: uygulama → site tek kullanımlık geçiş kodu (WebHandoffHelper, plg_system_numistrauth task=handoff)
    'WEB_HANDOFF' => [
        'site_root'     => 'https://www.numistr.org',
        'ttl'           => 120,  // sn
        'per_hour'      => 10,   // kullanıcı başına kod
        'ip_per_minute' => 20,
    ],

    'ACCOUNT_DELETION' => [
        'per_hour'      => 3,   // kisi basina (sha256(sub)), saatlik pencere; Auth0'ya giden her deneme sayilir
        'ip_per_minute' => 10,  // kaba IP siniri (CGNAT payi)
        // Uygulamadan silinemeyen gruplar. Joomla cekirdek kimlikleri: 6 Manager, 7 Administrator, 8 Super Users
        // (bunlar her zaman korunur; buraya yazilan EKLENIR). core.admin / core.login.admin yetkisi olan herkes de korunur.
        'protected_groups' => [6, 7, 8],
    ],

    // ================= RevenueCat webhook =================
    'REVENUECAT' => [
        // RevenueCat panelindeki Authorization header değeriyle birebir aynı olmalı.
        // Değer config/secrets.php içinde tutulur; boşsa endpoint 503 döner (kapalı).
        'webhook_secret' => $secrets['revenuecat_webhook_secret'] ?? '',

        // 1.32.0 (M50): hak sorgusu — RevenueCat REST API v1 `GET /subscribers/{app_user_id}`.
        // Anahtar config/secrets.php 'revenuecat_api_key'; boşsa sorgu KAPALIDIR (davranış 1.31 ile aynı).
        'api_key' => $secrets['revenuecat_api_key'] ?? '',
        // Pro sayılan RevenueCat hak adları (uygulama: RevenueCatConfig.proEntitlementId).
        'entitlements' => ['pro'],
        // Sorgu sınırları: kişi başına pencere (sn), genel saatlik tavan, istek zaman aşımı (sn),
        // bir kullanıcı için sorgulanacak en çok kimlik.
        'sync' => [
            'per_user_seconds' => 300,
            'global_per_hour'  => 120,
            'timeout'          => 4,
            'max_subjects'     => 3,
        ],

        // SANDBOX (test) satın alımları da Pro grubunu versin mi?
        // License tester'larla test ederken true olmalı.
        'allow_sandbox' => true,

        // Pro hakkı veren event türleri
        'grant_events' => [
            'INITIAL_PURCHASE',
            'RENEWAL',
            'UNCANCELLATION',
            'PRODUCT_CHANGE',
            'SUBSCRIPTION_EXTENDED',
            'NON_RENEWING_PURCHASE',
            'TRANSFER',
        ],

        // Pro hakkını kaldıran event türleri
        // NOT: CANCELLATION burada YOK — kullanıcı otomatik yenilemeyi kapattığında
        // dönem sonuna kadar Pro kalır; iptal iadeye dönmüşse cancel_reason'a bakılır.
        'revoke_events' => [
            'EXPIRATION',
            'SUBSCRIPTION_PAUSED',
        ],

        // Bu iptal sebepleri (iade/destek kaynaklı) anında hak kaybı sayılır
        'revoke_cancel_reasons' => [
            'CUSTOMER_SUPPORT',
            'BILLING_ERROR',
        ],
    ],

    // Hata yanıtlarında ayrıntılı istisna mesajı gösterilsin mi?
    // ⚠️ Canlıda DAİMA false: true olursa SQL/dosya yolu gibi iç detaylar API'ye sızar.
    // (2026-08-28: anahtar hiç tanımlı değildi → 4 catch bloğunda "Undefined array key"
    //  uyarısı basılıyor, header'lar gönderildiği için HTTP durum kodu da ayarlanamıyordu.)
    'DEBUG_MODE' => false,

    // "Sikkeler" kök kategori id
    'ROOT_CAT_ID' => 16,
    
    // Geniş sorgularda sonuç seti üst sınırı
    'SAFE_CAP' => 2000,
    
    // Pro üyelik grup ID'si (Joomla User Groups'tan)
    'PRO_GROUP_ID' => 10,

    /*
     * ADR-006 Faz 2 — Pro "filigransız görsel" (view=gorsel&wm=2) imzalı URL.
     * secret boşsa özellik KAPALI: images uçları url_hd=null döner, bileşen wm=2'yi 403'ler.
     * Değer config/secrets.php içinde: 'image_hd_secret' (en az 32 karakter rastgele).
     */
    'IMAGE_HD' => [
        'secret' => $secrets['image_hd_secret'] ?? '',
        'ttl'    => 900,   // saniye; istemci url_hd'yi bu süre içinde çekmeli
    ],

    /*
     * Görsel tamamlama hattı yönetici uçları (/v1/admin/gallery/*), HMAC-SHA256.
     * secret boş/32 karakterden kısaysa uçlar KAPALI (503).
     * Değer config/secrets.php içinde: 'gallery_admin_secret'.
     */
    'GALLERY_ADMIN' => [
        'secret'       => $secrets['gallery_admin_secret'] ?? '',
        'max_skew'     => 300,  // saniye; imza zaman damgası toleransı
        'max_articles' => 50,   // istek başına makale
    ],

    /*
     * AI dizini eşitlemesi (AI9) — /v1/admin/ai/catalog, HMAC-SHA256, salt okunur.
     * secret boş/32 karakterden kısaysa uç KAPALI (503). Galeri sırrından AYRI tutulur.
     * Değer config/secrets.php içinde: 'ai_sync_secret'.
     */
    'AI_SYNC' => [
        'secret'   => $secrets['ai_sync_secret'] ?? '',
        'max_skew' => 300,  // saniye; imza zaman damgası toleransı
    ],

    /*
     * Dönemsel içerik hattı — /v1/admin/blog/article, HMAC-SHA256 (1.23.0). Blog makalesi oluşturur/günceller.
     * secret boş/32 karakterden kısaysa uç KAPALI (503). Galeri ve AI sırlarından AYRI.
     * Değerler config/secrets.php içinde: 'blog_admin_secret', 'blog_admin_user_id' (yeni makalenin yazarı).
     */
    'BLOG_ADMIN' => [
        'secret'         => $secrets['blog_admin_secret'] ?? '',
        'max_skew'       => 300,
        'created_by'     => (int) ($secrets['blog_admin_user_id'] ?? 0),
        // Blog ağacı: 8 Blog > 35 Semboller, 36 Anadolu Atlası, 37 Numizmatik, 38 Koleksiyonerin Köşesi,
        // 39 Sikkeler, 40 Tarihsel Anlatılar. Sikke kataloğu (ROOT_CAT_ID ağacı) bilerek DIŞARIDA.
        'allowed_catids' => [35, 36, 37, 38, 39, 40, 107, 108, 109, 110, 111, 112], // TR + EN blog (1.24.0)
    ],

    // Üniversite öğrenci grup ID'si (ücretsiz Pro erişimi)
    // Joomla Admin > Users > Groups'ta oluşturulan "Universite Ogrencileri" grubunun ID'si
    // NOT: Grubu oluşturduktan sonra bu değeri güncelleyin!
    'UNIVERSITY_GROUP_ID' => null, // Grup oluşturulduktan sonra ID'yi buraya yazın (örn: 11)
    
    // Custom field ID'leri
    'FIELD_ID' => [
        // Filtrede kullanılanlar
        'material'            => 23,
        'mint_name'           => 4,
        'authority_name'      => 2,
        
        // Diğer alanlar
        'coin_id'             => 27,
        'authority_uri'       => 3,
        'mint_uri'            => 5,
        'denomination_name'   => 6,
        'denomination_uri'    => 7,
        'obverse_desc'        => 30,
        'obverse_desc_tr'     => 32,
        'reverse_desc'        => 31,
        'reverse_desc_tr'     => 33,
        'findspot_name'       => 12,
        'findspot_uri'        => 13,
        'coordinates'         => 15,
        'start_date'          => 25,
        'end_date'            => 26,
        'source_citation'     => 18,
        'image_gallery_urls'  => 35,
    ],
    
    // Malzeme kısa kodları
    // S28 (1.20.1): 'cu' eskiden 'copper'a gidiyordu; MATERIAL_VARIANTS'ta 'copper' anahtarı
    // olmadığı için `IN ()` → 500. Katalogda ayrı bakır kaydı yok; normalizeMaterialKey de
    // 'copper'ı bronze sayıyor — kısa kod da aynı yere gider. 'au' altın listesinde vardı, eşlemede yoktu.
    'MATERIAL_MAP' => [
        'ae' => 'bronze',
        'ar' => 'silver',
        'av' => 'gold',
        'au' => 'gold',
        'el' => 'electrum',
        'cu' => 'bronze',
        'pb' => 'lead',
        'fe' => 'iron',
    ],

    // Malzeme varyantları (veritabanında farklı şekillerde yazılabilir)
    'MATERIAL_VARIANTS' => [
        'billon'   => ['billon', 'biyon'],   // S28: katalogda 218 kayıt (facet), filtresi 500 veriyordu
        'bronze'   => ['bronze', 'copper', 'cu', 'bronz', 'ae'],
        'electrum' => ['electrum', 'elektrum', 'el'],
        'gold'     => ['gold', 'altın', 'altin', 'av', 'au'],
        'iron'     => ['iron', 'demir', 'fe'],
        'lead'     => ['lead', 'kurşun', 'kursun', 'pb'],
        'silver'   => ['silver', 'gümüş', 'gumus', 'ar'],
    ],
    
    // Malzeme listesi (API response için)
    'MATERIALS_LIST' => [
        ['code' => 'bronze', 'name' => 'Bronze', 'name_tr' => 'Bronz'],
        ['code' => 'silver', 'name' => 'Silver', 'name_tr' => 'Gümüş'],
        ['code' => 'gold', 'name' => 'Gold', 'name_tr' => 'Altın'],
        ['code' => 'electrum', 'name' => 'Electrum', 'name_tr' => 'Elektrum'],
        ['code' => 'copper', 'name' => 'Copper', 'name_tr' => 'Bakır'],
        ['code' => 'lead', 'name' => 'Lead', 'name_tr' => 'Kurşun'],
        ['code' => 'iron', 'name' => 'Iron', 'name_tr' => 'Demir'],
    ],
    
    // Rate Limiting (Dakika başına istek limitleri)
    'RATE_LIMITS' => [
        'default' => 60,           // Basit endpoint'ler
        'search' => 30,            // Arama endpoint'leri
        'complex_query' => 10,     // Karmaşık sorgular
        'stats' => 20,             // İstatistik endpoint'i
        'facets' => 15,            // Facet endpoint'i

        // Katalog uçları (variants listesi/detayı/görselleri). 2026-08-28'e kadar
        // bu uçlarda HİÇ dakika sınırı yoktu — kazımaya en açık yüzey burasıydı.
        // Uygulama bir listeyi açarken kısa sürede onlarca detay/görsel isteği
        // yapabildiği için sınır bilerek geniş; asıl koruma günlük tavan.
        'catalog' => 120,

        // /v1/variants/{id}/images AYRI kovada (1.24.4, 12 Kas 2026). Uygulamanın
        // listesi sayfa başına 1 liste + 20 küçük görsel isteği yapıyor; hepsi
        // 'catalog' kovasındayken 6. kaydırmada (126. istek) 429 geliyor ve uygulama
        // listeyi "Bir sorun oluştu" ile siliyordu (canlıda ölçüldü). Ayrı kova:
        // görsel sınırı aşılsa da liste yüklenir, yalnız bazı küçük görseller gelmez.
        'catalog_images' => 600,

        // Özne başına GÜNLÜK tavan (ADR-005). Özne = Bearer jeton parmak izi,
        // yoksa IP. Normal uygulama kullanımı bunun çok altında kalır; toptan
        // kopyalama ilk gün çarpar. 0 = kapalı.
        'daily_per_subject' => 2000,
    ],
    
    // Query Performance Limits
    'QUERY_LIMITS' => [
        'max_per_page' => 100,         // Sayfa başına maksimum kayıt
        'max_total_without_filter' => 1000,  // Filtresiz maksimum sonuç
        'slow_query_threshold' => 2.0,  // Yavaş sorgu eşiği (saniye)
        'max_query_time' => 30,         // Maksimum sorgu süresi (saniye)
    ],
    
    // Cache Settings
    'CACHE' => [
        'enabled' => true,
        'ttl_stats' => 300,        // Stats 5 dakika cache
        'ttl_regions' => 3600,     // Regions 1 saat cache
        'ttl_materials' => 3600,   // Materials 1 saat cache
        'ttl_variants' => 60,      // Variants 1 dakika cache
        'ttl_facets' => 120,       // Facets 2 dakika cache
        'ttl_search' => 600,       // Site araması 10 dakika cache (1.26.0)
    ],

    // AI Service Settings
    'AI_SERVICE' => [
        'url' => 'https://ai.numistr.org',
        'timeout' => 30,           // Request timeout (saniye)
        'verify_ssl' => true,      // SSL sertifika doğrulama
    ],

    // Scan Quota Settings (Admin panel'den değiştirilebilir)
    'QUOTA' => [
        'free_limit' => 10,        // Free tier aylık limit
        'pro_limit' => -1,         // Pro tier (-1 = unlimited)
        'reset_day' => 1,          // Ayın kaçında reset (1 = ayın ilk günü)

        // Adil kullanım tavanı — "sınırsız" Pro'nun açık ucunu kapatır.
        // Tüm kademelere uygulanır (ücretsiz kademe zaten aylık 10 ile sınırlı;
        // dakika/saat penceresi orada da otomatik betikleri durdurur).
        // Bir pencereyi kapatmak için 0 yaz.
        //   minute → betik/burst koruması (insan bu hızda fotoğraf çekemez)
        //   hour   → yoğun kataloglama seansına yer bırakır
        //   day    → hesap paylaşımının ekonomisini durdurur
        'rate_limits' => [
            // Bir taramanin gercek temposu ~2-3 dakikadir (fotograf cekimi/secimi,
            // yukleme, sonucun degerlendirilmesi). Esikler bu tempoya gore secildi:
            // olagan kullanimda karsilasilmaz, betikli kullanim ise hemen durur.
            // A20 (2026-10-12, kullanici karari): 2 dakikada 1 → 3. 1.19.0'a kadar pencereler
            // saat dilimi hatasi yuzunden hic calismiyordu; gercek kullanimda bulanik cekimi hemen
            // yeniden cekme goruldu — 1 bunu keserdi, 3 betikli kullanimi yine durdurur.
            'per_2min' => 3,
            'per_hour' => 10,
            'per_day'  => 30,
        ],

        // M17 — oturumsuz deneme hakki (AnonTrialHelper). Kapatma anahtari: 'enabled' => false
        // (uygulama giris penceresine doner). Kurulum kimligi istemcide uretilir ve
        // degistirilebilir; asil koruma IP ve genel tavandir. 0 = o tavan kapali.
        'anonymous' => [
            'enabled'         => true,
            'device_limit'    => 3,   // kurulum basina basarili tanima (omur boyu)
            'ip_per_day'      => 10,  // ayni IP'den 24 saatte oturumsuz istek
            'global_per_hour' => 60,  // tum oturumsuz istekler, saatte (AI ~4,5 sn CPU/istek)
        ],
    ],
];