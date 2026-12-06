<?php
/**
 * @package     plg_system_numistrseo
 * @copyright   Copyright (C) 2026 NumisTR. All rights reserved.
 * @license     GNU General Public License version 2 or later
 *
 * Saf yardımcılar (Joomla'sız sınanır: tests/numistrseo_test.php). M4-b/M4-c, ADR-011.
 */

defined('_JEXEC') or die;

class PlgNumistrSeoHelper
{
    /**
     * Aynı coin-id'li karşı dil kopyalarından birini seçer: başlığı birebir aynı olan, yoksa en küçük kimlik.
     * (822 TR sikkenin birden çok EN kopyası var — mükerrer EN makaleler; seçim kararlı olmalı.)
     *
     * @param   array   $adaylar  [['id' => int, 'title' => string, ...], ...]
     * @param   string  $baslik   geçerli makalenin başlığı
     *
     * @return  array|null
     */
    public static function esSec(array $adaylar, $baslik)
    {
        if (!$adaylar) {
            return null;
        }

        usort($adaylar, function ($a, $b) {
            return (int) $a['id'] <=> (int) $b['id'];
        });

        foreach ($adaylar as $a) {
            if (trim((string) $a['title']) === trim((string) $baslik)) {
                return $a;
            }
        }

        return $adaylar[0];
    }

    /**
     * Eş karşılıklı mı: eşin kendi gözünden seçeceği karşı dil kopyası geçerli makale mi? (aynı coin-id'li tüm kopyalar verilir)
     *
     * @param   array  $hepsi  aynı coin-id'li yayındaki makaleler [['id','title','language'], ...] (geçerli makale dahil)
     * @param   array  $es     esSec ile seçilen eş
     * @param   int    $benId  geçerli makale
     *
     * @return  bool
     */
    public static function karsilikliMi(array $hepsi, array $es, $benId)
    {
        $esTr = in_array($es['language'], array('*', 'tr-TR'), true);
        $geri = array_values(array_filter($hepsi, function ($a) use ($esTr, $es) {
            return (int) $a['id'] !== (int) $es['id'] && ($esTr ? $a['language'] === 'en-GB' : in_array($a['language'], array('*', 'tr-TR'), true));
        }));
        $sec = self::esSec($geri, (string) $es['title']);

        return $sec !== null && (int) $sec['id'] === (int) $benId;
    }

    /**
     * Dil değiştiricide (YOOtheme `mod-languages` bloğu) karşı dilin bağlantısını verilen adresle değiştirir.
     * Yalnız `mod-languages` bloklarının içine dokunur; etkin (`uk-active`) dil ve blok dışı bağlantılar aynen kalır.
     *
     * @param   string  $html   sayfa gövdesi
     * @param   array   $urls   ['EN' => 'https://…', 'TR' => 'https://…'] — bağlantı metnine göre (büyük harf)
     *
     * @return  string
     */
    public static function dilDegistirici($html, array $urls)
    {
        if (!$urls || strpos($html, 'mod-languages') === false) {
            return $html;
        }

        return preg_replace_callback('~(<div\b[^>]*class="[^"]*\bmod-languages\b[^"]*"[^>]*>)(.*?)(</ul>)~s', function ($blok) use ($urls) {
            $ic = preg_replace_callback('~<li\b([^>]*)>(.*?)</li>~s', function ($li) use ($urls) {
                if (strpos($li[1], 'uk-active') !== false) {
                    return $li[0];
                }

                $metin = strtoupper(trim(strip_tags($li[2])));

                if (!isset($urls[$metin])) {
                    return $li[0];
                }

                $yeni = preg_replace('~(<a\b[^>]*?\bhref=")[^"]*(")~', '${1}' . htmlspecialchars($urls[$metin], ENT_QUOTES, 'UTF-8') . '${2}', $li[2], 1);

                return '<li' . $li[1] . '>' . $yeni . '</li>';
            }, $blok[2]);

            return $blok[1] . $ic . $blok[3];
        }, $html);
    }

    /**
     * 1.1.0 — Tarayıcının ilk tercihi Türkçe mi (Accept-Language). Başlık yoksa ya da çözülemezse false: kök adres
     * İngilizceye gider (kullanıcı kararı 6 Ara 2026: hedef okur Türkiye dışı; arama motorları başlık göndermez).
     *
     * @param   string|null  $acceptLanguage  ör. "tr-TR,tr;q=0.9,en-US;q=0.8"
     *
     * @return  bool
     */
    public static function tarayiciTurkce($acceptLanguage)
    {
        if (!is_string($acceptLanguage) || trim($acceptLanguage) === '') {
            return false;
        }

        $enIyi = null;
        $enQ   = -1.0;

        foreach (explode(',', $acceptLanguage) as $parca) {
            $b   = explode(';', trim($parca));
            $dil = strtolower(trim($b[0]));

            if ($dil === '' || $dil === '*') {
                continue;
            }

            $q = 1.0;

            foreach (array_slice($b, 1) as $p) {
                if (preg_match('/^\s*q\s*=\s*([0-9.]+)\s*$/i', $p, $m)) {
                    $q = (float) $m[1];
                }
            }

            if ($q > $enQ) {               // eşitlikte ilk yazılan kalır
                $enQ   = $q;
                $enIyi = $dil;
            }
        }

        return $enIyi !== null && ($enIyi === 'tr' || strncmp($enIyi, 'tr-', 3) === 0);
    }

    /**
     * 1.1.0 — Sikke dışı sayfalarda eksik kalan KENDİ dil hreflang etiketi. Joomla bu satırı ekler, ama aynı adresli
     * canonical satırı onu ezer (belge, adres başına tek <link> tutar). Çevirisi olan (başka dilde hreflang taşıyan)
     * sayfada kendi dil satırı yoksa özel etiket olarak döner; gerekmiyorsa null.
     *
     * @param   array   $links    Document::$_links (adres => ['relation' => …, 'attribs' => ['hreflang' => …]])
     * @param   string  $dil      sayfanın dili (ör. en-GB)
     * @param   string  $simdiki  canonical yoksa kullanılacak adres
     *
     * @return  string|null
     */
    public static function kendiDilEtiketi(array $links, $dil, $simdiki)
    {
        $canonical = null;
        $diller    = array();

        foreach ($links as $href => $l) {
            $rel = isset($l['relation']) ? $l['relation'] : '';

            if ($rel === 'canonical') {
                $canonical = (string) $href;
            } elseif ($rel === 'alternate' && isset($l['attribs']['hreflang'])) {
                $diller[(string) $l['attribs']['hreflang']] = (string) $href;
            }
        }

        if (!$diller || isset($diller[$dil]) || !preg_match('/^[a-z]{2,3}-[A-Z]{2}$/', (string) $dil)) {
            return null;
        }

        $url = $canonical !== null ? $canonical : (string) $simdiki;

        if ($url === '') {
            return null;
        }

        // canonical adresi belgeye kaçışlı girmiş olabilir: önce çöz, sonra bir kez kaçır
        $url = htmlspecialchars(html_entity_decode($url, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');

        return '<link href="' . $url . '" rel="alternate" hreflang="' . $dil . '">';
    }

    // ------------------------------------------------------------------ 1.2.0: bağlantı önizlemesi (og:image)

    /** Sikke görselinin küçük hali (480 px, filigransız): sayfada zaten görünen görsel; sosyal ağ tarayıcıları çekebilir. */
    public static function sikkeGorselAdresi($kok, $gorselId)
    {
        return rtrim((string) $kok, '/') . '/index.php?option=com_numistr&view=gorsel&format=raw&id=' . (int) $gorselId . '&wm=0';
    }

    /**
     * Makalenin giriş görseli (`images` alanı, `image_intro`).
     *  - sitenin kendi sikke görseli adresi → ['tur' => 'sikke', 'id' => görsel kimliği] (lisans kapısını çağıran uygular);
     *  - `images/` altındaki dosya → ['tur' => 'dosya', 'yol' => adres için kodlanmış yol, 'dosya' => diskteki göreli yol,
     *    'w' => int|null, 'h' => int|null, 'mime' => ...];
     *  - başka her şey (dış adres, bilinmeyen uzantı, boş) → null.
     */
    public static function girisGorseli($imagesJson)
    {
        $j = json_decode((string) $imagesJson, true);
        $g = is_array($j) ? trim((string) ($j['image_intro'] ?? '')) : '';

        if ($g === '') {
            return null;
        }

        if (preg_match('~^(?:https?://(?:www\.)?numistr\.org)?/?index\.php\?(.+)$~i', $g, $m)) {
            parse_str(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'), $q);

            if (($q['option'] ?? '') === 'com_numistr' && ($q['view'] ?? '') === 'gorsel' && ctype_digit((string) ($q['id'] ?? ''))
                && (int) $q['id'] > 0) {
                return array('tur' => 'sikke', 'id' => (int) $q['id']);
            }

            return null;
        }

        $parca = explode('#', $g, 2);
        $yol   = ltrim(preg_replace('~^https?://(?:www\.)?numistr\.org/~i', '', $parca[0]), '/');

        if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $yol) || strpos($yol, '..') !== false || strpos($yol, 'images/') !== 0) {
            return null;
        }

        $mime = array('jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif');
        $uz   = strtolower(pathinfo($yol, PATHINFO_EXTENSION));

        if (!isset($mime[$uz])) {
            return null;
        }

        $w = $h = null;

        if (isset($parca[1]) && preg_match('~[?&]width=(\d+)~', $parca[1], $mw) && preg_match('~[?&]height=(\d+)~', $parca[1], $mh)
            && (int) $mw[1] > 0 && (int) $mh[1] > 0) {
            $w = (int) $mw[1];
            $h = (int) $mh[1];
        }

        // Yol veritabanında kısmen kodlanmış olabilir (%20) ve Türkçe harf içerebilir: önce çöz, sonra parça parça kodla.
        $cozuk = implode('/', array_map('rawurldecode', explode('/', $yol)));

        return array('tur' => 'dosya', 'yol' => implode('/', array_map('rawurlencode', explode('/', $cozuk))), 'dosya' => $cozuk,
            'w' => $w, 'h' => $h, 'mime' => $mime[$uz]);
    }

    /**
     * Önizleme verisi (onizleme() girdisi). Geniş ve yeterince büyük görsel büyük kartla, öteki küçük kartla gösterilir:
     * kare sikke görseli büyük kartta üstten ve alttan kırpılırdı.
     */
    public static function onizlemeVerisi($adres, $alt, $w = null, $h = null, $mime = null)
    {
        $w     = $w ? (int) $w : null;
        $h     = $h ? (int) $h : null;
        $genis = $w !== null && $h !== null && $w >= 600 && $w / $h >= 1.5;

        return array('image' => (string) $adres, 'alt' => trim((string) $alt), 'width' => $w, 'height' => $h, 'type' => $mime ?: null,
            'card' => $genis ? 'summary_large_image' : 'summary');
    }

    /**
     * Temanın <head>'e bastığı Open Graph / Twitter etiketlerinde görseli sayfanınkiyle değiştirir.
     * Yalnız </head>'den önceki bölüme dokunur; og:image etiketi yoksa (tema güncellemesi bloğu sildiyse) sayfa aynen kalır.
     * Ölçüsü ya da türü bilinmeyen görselde o etiketler kaldırılır (yanlış ölçü, hiç ölçü olmamasından kötüdür).
     */
    public static function onizleme($html, array $og)
    {
        $html   = (string) $html;
        $gorsel = trim((string) ($og['image'] ?? ''));
        $son    = stripos($html, '</head>');

        if ($gorsel === '' || $son === false) {
            return $html;
        }

        $kafa = substr($html, 0, $son);

        if (!preg_match('~<meta\s+property="og:image"\s~i', $kafa)) {
            return $html;
        }

        $e    = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
        $ayar = function ($ad, $deger) use (&$kafa, $e) {
            $desen = '~([ \t]*)(<meta\s+(?:property|name)="' . preg_quote($ad, '~') . '"\s+content=")[^"]*("\s*/?>)(\r?\n)?~i';
            $kafa  = preg_replace_callback($desen, function ($m) use ($deger, $e) {
                return $deger === null || $deger === '' ? '' : $m[1] . $m[2] . $e($deger) . $m[3] . ($m[4] ?? '');
            }, $kafa);
        };

        $ayar('og:image', $gorsel);
        $ayar('twitter:image', $gorsel);
        $ayar('og:image:type', $og['type'] ?? null);
        $ayar('og:image:width', !empty($og['width']) && !empty($og['height']) ? (string) (int) $og['width'] : null);
        $ayar('og:image:height', !empty($og['width']) && !empty($og['height']) ? (string) (int) $og['height'] : null);

        if (trim((string) ($og['alt'] ?? '')) !== '') {
            $ayar('og:image:alt', $og['alt']);
        }

        if (in_array($og['card'] ?? '', array('summary', 'summary_large_image'), true)) {
            $ayar('twitter:card', $og['card']);
        }

        return $kafa . substr($html, $son);
    }
}
