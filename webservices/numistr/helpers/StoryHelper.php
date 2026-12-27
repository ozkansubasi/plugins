<?php
/**
 * Hikâye kartları (API 1.35.0, M62).
 *
 *   - GET /v1/stories?lang=tr|en   yayındaki bütün hikâyeler
 *   - GET /v1/articles/featured    "story" (o günün yazısının hikâyesi varsa) + "stories_available"
 *
 * Metinler mod_numistr_ilgili/data/kent_hikayesi.json'dan gelir (modül 1.10.0+); sitedeki "Bu kentin hikâyesi"
 * kutusuyla tek kaynak. Modül eskiyse ya da yoksa liste boş kalır, uç düşmez.
 * Yalnız yazısı yayında olan hikâye döner; planlı yazının hikâyesi yazıyla birlikte kendiliğinden açılır.
 */
defined('_JEXEC') or die;

use Joomla\CMS\Factory;

class NumisTRStories
{
    /** Hikâye günleri (ISO hafta günü): çarşamba ve cumartesi. Öteki günler bugünkü yazı dönüşümü sürer. */
    const GUNLER = [3, 6];

    // ------------------------------------------------------------------ saf (DB'siz test edilir)

    /** Modül kayıtlarından o dilin kart yapılabilir olanları: [kent => kayıt]; kart için en az iki parça gerekir. */
    public static function dildekiler(array $kayitlar, string $lang): array
    {
        return array_filter($kayitlar, function ($k) use ($lang) {
            return ($k['dil'] ?? 'tr') === $lang && count($k['parcalar'] ?? []) >= 2;
        });
    }

    /** Hikâye gününde sıradaki kent; hikâye günü değilse ya da hikâye yoksa null. Gün boyu aynı, sırayla döner. */
    public static function gununKenti(array $kentler, \DateTimeInterface $gun): ?int
    {
        $sira = array_search((int) $gun->format('N'), self::GUNLER, true);

        if ($sira === false || !$kentler) {
            return null;
        }

        // Saat diliminden bağımsız gün sayısı; 5 Ocak 1970 pazartesidir.
        $gunSayisi = intdiv((int) (new \DateTime($gun->format('Y-m-d'), new \DateTimeZone('UTC')))->format('U'), 86400);
        $hafta     = intdiv($gunSayisi - 4, 7);

        return (int) array_values($kentler)[($hafta * count(self::GUNLER) + $sira) % count($kentler)];
    }

    /**
     * Kayıt + görünür görseller → yanıt öğesi.
     *
     * @param  array  $gorseller  getVariantImages çıktısı (lisans kapısından geçmiş). Yalnız kayıtta seçilenler, kayıttaki sırayla.
     */
    public static function oge(int $kent, array $k, array $gorseller, string $sikkeAdi = ''): array
    {
        $harita = array_column($gorseller, null, 'image_id');
        $secilen = [];

        foreach ($k['gorsel'] as $id) {
            if (!empty($harita[$id]['url_raw'])) {
                $secilen[] = ['thumb_url' => $harita[$id]['url_raw'], 'credit' => $harita[$id]['credit'] ?? null,
                    'license' => $harita[$id]['license'] ?? null];
            }
        }

        return [
            'id'           => $kent,
            'article_id'   => (int) $k['yazi'],
            'question'     => $k['soru'],
            'place'        => $k['ad'],
            'modern_place' => $k['yer'],
            'cards'        => array_values($k['parcalar']),
            'coin'         => $k['variant'] && $secilen
                ? ['id' => (int) $k['variant'], 'title' => $sikkeAdi, 'images' => $secilen] : null,
        ];
    }

    // ------------------------------------------------------------------ DB

    /** Yazısı yayında ve herkese açık hikâyeler: [kent => kayıt]. */
    public static function yayindakiler($db, string $lang): array
    {
        if (!class_exists('NumisTRRelatedArticles') || !NumisTRRelatedArticles::modul()
            || !method_exists('ModNumistrIlgiliHelper', 'kentHikayeleri')) {
            return [];
        }

        $k = self::dildekiler(ModNumistrIlgiliHelper::kentHikayeleri(), $lang);

        if (!$k) {
            return [];
        }

        $simdi = $db->quote(Factory::getDate()->toSql());
        $acik  = array_map('intval', $db->setQuery('SELECT id FROM #__content WHERE id IN (' . implode(',', array_map('intval', array_column($k, 'yazi')))
            . ") AND state = 1 AND access = 1 AND (publish_up IS NULL OR publish_up <= $simdi)"
            . " AND (publish_down IS NULL OR publish_down >= $simdi)")->loadColumn() ?: []);

        return array_filter($k, function ($x) use ($acik) { return in_array((int) $x['yazi'], $acik, true); });
    }
}
