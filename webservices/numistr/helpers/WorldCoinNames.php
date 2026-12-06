<?php
/**
 * AI17 / ADR-014 (1.33.1; denetim düzeltmeleri 1.33.2) — yabancı paranın KENDİ ÜLKESİNDEKİ söylenişi.
 *
 * AI servisi `world_coin` içinde ülke + birim + değer gönderir (ör. US / dollar / 0.25). Uygulama mesajında paranın
 * adı ülkesinde kullanıldığı biçimde geçmelidir (kullanıcı kararı, 6 Ara 2026): "quarter", "loonie", "fifty pence
 * piece", "50 centesimi", "20 λεπτά". Bu sınıf yanıta iki alan ekler:
 *
 *   local_name  paranın ülkesindeki adı (ülke, birim ve değerin üçü de biliniyorsa ve tabloda varsa; yoksa null)
 *   local_lang  o adın dili (ISO 639-1; uygulama arayüz diliyle aynıysa adı cümleye doğrudan yerleştirir,
 *               değilse tırnak içinde gösterip yanına arayüz dilindeki karşılığını yazar)
 *
 * Tablo sunucudadır: yeni ülke eklemek ya da bir adı düzeltmek uygulama sürümü gerektirmez.
 *
 * Kaynaklar (6 Ara 2026'da okundu; denetim kaydı claudedocs/ai-dunya-paralari-kapisi-2026-12-05.md § 12):
 *   - avro ve sent sözcüklerinin dillere göre biçimleri ve çoğul kuralları — Wikipedia "Language and the euro"
 *     (Letonca 10 centu, Litvanca 10 centų, Maltaca 20'den sonra tekil, Kıbrıs σεντ). İkinci kaynak: her dilin kendi
 *     Vikipedi sayfası. Üçüncü kaynak: Avrupa Merkez Bankası'nın o dildeki para sayfası
 *     (ecb.europa.eu/euro/coins/html/index.<dil>.html).
 *   - Lüksemburgca "Cent": lb.wikipedia "Euro" maddesine göre gündelik dilde "Cent" yerleşmiştir, "Zantimm / Centime"
 *     seyrek duyulur. 1.33.1'deki "Centimen" ilk kaynağın özet tablosundan alınmıştı ve yanlıştı.
 *   - Halkın kullandığı ad ile AB'nin resmî yazımı ayrıştığında halkın kullandığı seçildi: İtalyanca centesimi
 *     (resmî: cent), Portekizce cêntimos (resmî: cent), Letonca eiro (resmî: euro), Bulgarca стотинки (resmî: цент).
 *   - Bulgar avro paralarının üzerindeki "СТОТИНКА / СТОТИНКИ" yazısı — "Bulgarian euro coins", bg.wikipedia
 *     "Български евромонети";
 *   - İngilizce adlar — "Coins of the United States dollar" (penny, nickel, dime, quarter, half dollar, dollar coin),
 *     "Coins of the Canadian dollar" (loonie, toonie, 50-cent piece), "Coins of the pound sterling",
 *     "Coins of the Australian dollar" ve "Coins of the New Zealand dollar" (five-cent coin, one-dollar coin).
 *
 * İNGİLİZCE ADLAR İÇİN KURAL: ad ünsüz SESLE başlamalıdır. Uygulamanın İngilizce cümlesi adı "a {ad}" kalıbına
 * yerleştirir ("a quarter", "a one-cent coin"); "eight…" gibi ünlü sesle başlayan bir ad "a eight" olur. Böyle bir
 * ad gerekirse önce uygulamanın cümle kalıbı değiştirilir (sınama: WorldCoinNamesTest, "ünsüz sesle başlar").
 *
 * Çok dilli ülkelerde seçilen dil: Belçika Felemenkçe, Lüksemburg Lüksemburgca, Malta Maltaca, İrlanda İngilizce,
 * Kıbrıs Yunanca, Finlandiya Fince, Andorra Katalanca.
 *
 * YIL ADI DEĞİŞTİREBİLİR (1.33.2, denetim bulguları): AI servisi birimi ülkeden bağımsız okur; "50 CENTAVOS" yazısı da
 * "cent" birimi olarak gelir. Bu yüzden avro ülkelerinde "EURO" sözcüğü okunmadan gelen "cent" için ad, yalnız paranın
 * avro parası olduğu ya da avro öncesi parasında da aynı adın kullanıldığı biliniyorsa verilir (aşağıda CENT_*).
 * Kanada'da "loonie" yalnız 1987'den sonraki 1 dolarlıktır.
 *
 * Yalnız bilgi amaçlıdır; orijinallik ya da değer iddiası taşımaz.
 */

defined('_JEXEC') or die;

class NumisTRWorldCoinNames
{
    /** Avro paraları, değer sırası: 1, 2, 5, 10, 20, 50 sent · 1, 2 avro. */
    private const EURO_ORDER = array('c1', 'c2', 'c5', 'c10', 'c20', 'c50', 'e1', 'e2');

    private const EURO = array(
        'de'    => array('1 Cent', '2 Cent', '5 Cent', '10 Cent', '20 Cent', '50 Cent', '1 Euro', '2 Euro'),
        'fr'    => array('1 centime', '2 centimes', '5 centimes', '10 centimes', '20 centimes', '50 centimes', '1 euro', '2 euros'),
        'it'    => array('1 centesimo', '2 centesimi', '5 centesimi', '10 centesimi', '20 centesimi', '50 centesimi', '1 euro', '2 euro'),
        'es'    => array('1 céntimo', '2 céntimos', '5 céntimos', '10 céntimos', '20 céntimos', '50 céntimos', '1 euro', '2 euros'),
        'ca'    => array('1 cèntim', '2 cèntims', '5 cèntims', '10 cèntims', '20 cèntims', '50 cèntims', '1 euro', '2 euros'),
        'nl'    => array('1 cent', '2 cent', '5 cent', '10 cent', '20 cent', '50 cent', '1 euro', '2 euro'),
        'pt'    => array('1 cêntimo', '2 cêntimos', '5 cêntimos', '10 cêntimos', '20 cêntimos', '50 cêntimos', '1 euro', '2 euros'),
        'fi'    => array('1 sentti', '2 senttiä', '5 senttiä', '10 senttiä', '20 senttiä', '50 senttiä', '1 euro', '2 euroa'),
        'et'    => array('1 sent', '2 senti', '5 senti', '10 senti', '20 senti', '50 senti', '1 euro', '2 eurot'),
        'lv'    => array('1 cents', '2 centi', '5 centi', '10 centu', '20 centu', '50 centu', '1 eiro', '2 eiro'),
        'lt'    => array('1 centas', '2 centai', '5 centai', '10 centų', '20 centų', '50 centų', '1 euras', '2 eurai'),
        'sl'    => array('1 cent', '2 centa', '5 centov', '10 centov', '20 centov', '50 centov', '1 evro', '2 evra'),
        'sk'    => array('1 cent', '2 centy', '5 centov', '10 centov', '20 centov', '50 centov', '1 euro', '2 eurá'),
        'hr'    => array('1 cent', '2 centa', '5 centi', '10 centi', '20 centi', '50 centi', '1 euro', '2 eura'),
        'el'    => array('1 λεπτό', '2 λεπτά', '5 λεπτά', '10 λεπτά', '20 λεπτά', '50 λεπτά', '1 ευρώ', '2 ευρώ'),
        'el-CY' => array('1 σεντ', '2 σεντ', '5 σεντ', '10 σεντ', '20 σεντ', '50 σεντ', '1 ευρώ', '2 ευρώ'),
        'bg'    => array('1 стотинка', '2 стотинки', '5 стотинки', '10 стотинки', '20 стотинки', '50 стотинки', '1 евро', '2 евро'),
        'mt'    => array('1 ċenteżmu', '2 ċenteżmi', '5 ċenteżmi', '10 ċenteżmi', '20 ċenteżmu', '50 ċenteżmu', '1 ewro', '2 ewro'),
        'lb'    => array('1 Cent', '2 Cent', '5 Cent', '10 Cent', '20 Cent', '50 Cent', '1 Euro', '2 Euro'),
        'en'    => array('one-cent coin', 'two-cent coin', 'five-cent coin', 'ten-cent coin', 'twenty-cent coin', 'fifty-cent coin', 'one-euro coin', 'two-euro coin'),
    );

    /** Avro bölgesi ülkesi → EURO tablosundaki dil anahtarı. */
    private const EURO_COUNTRY = array(
        'DE' => 'de', 'AT' => 'de', 'LU' => 'lb', 'FR' => 'fr', 'MC' => 'fr', 'IT' => 'it', 'SM' => 'it', 'VA' => 'it',
        'ES' => 'es', 'AD' => 'ca', 'NL' => 'nl', 'BE' => 'nl', 'PT' => 'pt', 'IE' => 'en', 'FI' => 'fi', 'EE' => 'et',
        'LV' => 'lv', 'LT' => 'lt', 'SI' => 'sl', 'SK' => 'sk', 'HR' => 'hr', 'GR' => 'el', 'CY' => 'el-CY', 'BG' => 'bg',
        'MT' => 'mt',
    );

    /** İlk avro paralarının üzerindeki yıl (Belçika, Finlandiya, Fransa, Hollanda, İspanya 1999'dan başlar). */
    private const EURO_FIRST_YEAR = 1999;

    /**
     * "EURO" sözcüğü okunmadan gelen "cent" birimi (birim adı ülkeden bağımsız okunur) için üç durum:
     *
     * CENT_SAME_NAME   avro öncesi parasında da AYNI ad kullanılan ülkeler (centimes, céntimos, cent, centų, ċenteżmu,
     *                  σεντ, centesimi, cèntims) → yıl ne olursa olsun ad verilir.
     * CENT_NEEDS_YEAR  "cent" okuması başka adlı bir paradan gelebilen ülkeler → ad yalnız yıl 1999 ve sonrasıysa verilir:
     *                  Portekiz (avro öncesi "centavos"), Belçika ("centimes / centiemen"), Lüksemburg ("centimes"),
     *                  İtalya (1946'dan sonra centesimi basılmadı; AI kuralı "REPUBLICA …" yazan başka ülke paralarını
     *                  İtalya sayabiliyor → "50 CENTAVOS" yazılı para "50 centesimi" olurdu).
     * ötekiler         avro öncesinde "cent…" yazılı parası olmayan ülkeler → yıl bilinmiyorsa ad verilir,
     *                  yıl 1999'dan önceyse verilmez (okuma tutarsız).
     */
    private const CENT_SAME_NAME  = array('FR', 'MC', 'ES', 'NL', 'LT', 'MT', 'CY', 'VA', 'SM', 'AD');
    private const CENT_NEEDS_YEAR = array('IT', 'PT', 'BE', 'LU');

    /** İngilizce konuşulan ülkeler: "birim:değer" → halkın kullandığı ad (başına "a" gelebilen ad öbeği). */
    private const PRE_DECIMAL = array(
        'penny:0.25' => 'farthing', 'penny:0.5' => 'halfpenny', 'pence:3' => 'threepence', 'pence:6' => 'sixpence',
        'shilling:1' => 'shilling', 'shilling:2' => 'two shilling piece', 'florin:1' => 'florin',
        'crown:0.5' => 'half crown', 'crown:1' => 'crown',
    );

    private const ENGLISH = array(
        'US' => array(
            'cent:1' => 'penny', 'cent:2' => 'two-cent piece', 'cent:5' => 'nickel', 'cent:10' => 'dime',
            'cent:20' => 'twenty-cent piece', 'cent:25' => 'quarter', 'dollar:0.25' => 'quarter',
            'cent:50' => 'half dollar', 'dollar:0.5' => 'half dollar', 'dollar:1' => 'dollar coin',
        ),
        'CA' => array(
            'cent:1' => 'penny', 'cent:5' => 'nickel', 'cent:10' => 'dime', 'cent:25' => 'quarter', 'dollar:0.25' => 'quarter',
            'cent:50' => '50-cent piece', 'dollar:0.5' => '50-cent piece', 'dollar:1' => 'loonie', 'dollar:2' => 'toonie',
        ),
        'GB' => array(
            'pence:1' => 'penny', 'penny:1' => 'penny', 'pence:2' => 'two pence piece', 'pence:5' => 'five pence piece',
            'pence:10' => 'ten pence piece', 'pence:20' => 'twenty pence piece', 'pence:25' => 'twenty-five pence coin',
            'pence:50' => 'fifty pence piece', 'pound:1' => 'pound coin', 'pound:2' => 'two pound coin',
            'pound:5' => 'five pound coin',
        ),
        'AU' => array(
            'cent:1' => 'one-cent coin', 'cent:2' => 'two-cent coin', 'cent:5' => 'five-cent coin', 'cent:10' => 'ten-cent coin',
            'cent:20' => 'twenty-cent coin', 'cent:50' => 'fifty-cent coin', 'dollar:1' => 'one-dollar coin',
            'dollar:2' => 'two-dollar coin', 'pence:1' => 'penny', 'penny:1' => 'penny',
        ),
        'NZ' => array(
            'cent:1' => 'one-cent coin', 'cent:2' => 'two-cent coin', 'cent:5' => 'five-cent coin', 'cent:10' => 'ten-cent coin',
            'cent:20' => 'twenty-cent coin', 'cent:50' => 'fifty-cent coin', 'dollar:1' => 'one-dollar coin',
            'dollar:2' => 'two-dollar coin', 'pence:1' => 'penny', 'penny:1' => 'penny',
        ),
    );

    /**
     * Adın yalnız belli bir yıldan sonraki para için kullanıldığı durumlar: ülke → "birim:değer" → [ilk yıl, önceki ad].
     * "Loonie" 1987'de çıkan, üzerinde dalgıç kuşu olan 1 dolarlıktır; 1935–1986 arasındaki 1 dolarlıklara bu ad
     * verilmez. Yıl okunamadıysa tablodaki ad kullanılır.
     */
    private const NAME_SINCE = array(
        'CA' => array('dollar:1' => array(1987, 'dollar coin')),
    );

    /** Avro öncesi birimler: ülke → birim → [tekil, çoğul, dil]. */
    private const LEGACY = array(
        'FR' => array('centime' => array('centime', 'centimes', 'fr'), 'franc' => array('franc', 'francs', 'fr')),
        'MC' => array('centime' => array('centime', 'centimes', 'fr'), 'franc' => array('franc', 'francs', 'fr')),
        'IT' => array('lira_it' => array('lira', 'lire', 'it')),
        'SM' => array('lira_it' => array('lira', 'lire', 'it')),
        'VA' => array('lira_it' => array('lira', 'lire', 'it')),
        'ES' => array('peseta' => array('peseta', 'pesetas', 'es')),
        'DE' => array('pfennig' => array('Pfennig', 'Pfennig', 'de')),
    );

    /**
     * Sayıyı tablo anahtarındaki biçime çevirir: 25 → "25", 0.5 → "0.5", "2" → "2"; sayı değilse null.
     *
     * @param   mixed  $value
     *
     * @return  string|null
     */
    public static function number($value)
    {
        if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
            return null;
        }

        $f = (float) $value;

        if ($f <= 0 || $f > 1000000) {
            return null;
        }

        return $f == floor($f) ? (string) (int) $f : rtrim(rtrim(sprintf('%.4F', $f), '0'), '.');
    }

    /**
     * Paranın üzerindeki yıl: 1000–2100 arası tam sayı; değilse null (yıl bilinmiyor sayılır).
     *
     * @param   mixed  $value
     *
     * @return  int|null
     */
    public static function year($value)
    {
        if (!is_int($value) && !(is_string($value) && ctype_digit($value)) && !(is_float($value) && $value == floor($value))) {
            return null;
        }

        $y = (int) $value;

        return ($y >= 1000 && $y <= 2100) ? $y : null;
    }

    /**
     * Paranın ülkesindeki adı.
     *
     * @param   mixed  $country       ISO 3166-1 alpha-2 (büyük / küçük harf fark etmez)
     * @param   mixed  $unit          AI servisinin birim adı (cent, dollar, euro, euro_cent, pence, pound, …)
     * @param   mixed  $denomination  sayı
     * @param   mixed  $year          paranın üzerindeki yıl (biliniyorsa; adı değiştirebilir ya da engelleyebilir)
     *
     * @return  array|null  ['name' => string, 'lang' => string] ya da null (üçünden biri eksik / tabloda yok)
     */
    public static function localName($country, $unit, $denomination, $year = null)
    {
        if (!is_string($country) || !is_string($unit) || $country === '' || $unit === '') {
            return null;
        }

        $country = strtoupper($country);
        $n       = self::number($denomination);

        if ($n === null) {
            return null;
        }

        $y = self::year($year);

        // 1) İngilizce konuşulan ülkeler
        if (isset(self::ENGLISH[$country])) {
            $key   = $unit . ':' . $n;
            $table = self::ENGLISH[$country];

            if (isset($table[$key])) {
                $name = $table[$key];

                if ($y !== null && isset(self::NAME_SINCE[$country][$key]) && $y < self::NAME_SINCE[$country][$key][0]) {
                    $name = self::NAME_SINCE[$country][$key][1];
                }

                return array('name' => $name, 'lang' => 'en');
            }

            // ondalık sistem öncesi adlar (Kanada hariç: 1858'den beri ondalık)
            if ($country !== 'US' && $country !== 'CA' && isset(self::PRE_DECIMAL[$key])) {
                return array('name' => self::PRE_DECIMAL[$key], 'lang' => 'en');
            }

            return null;
        }

        // 2) Avro
        if (isset(self::EURO_COUNTRY[$country]) && in_array($unit, array('euro', 'euro_cent', 'cent'), true)) {
            // "EURO" sözcüğü okunmadan gelen "cent": avro parası mı, avro öncesi bir para mı? (CENT_* açıklaması)
            if ($unit === 'cent' && !in_array($country, self::CENT_SAME_NAME, true)) {
                if ($y !== null && $y < self::EURO_FIRST_YEAR) {
                    return null;
                }

                if ($y === null && in_array($country, self::CENT_NEEDS_YEAR, true)) {
                    return null;
                }
            }

            $slot  = ($unit === 'euro' ? 'e' : 'c') . $n;
            $index = array_search($slot, self::EURO_ORDER, true);

            if ($index !== false) {
                $key = self::EURO_COUNTRY[$country];

                return array('name' => self::EURO[$key][$index], 'lang' => substr($key, 0, 2));
            }

            return null;
        }

        // 3) Avro öncesi birimler (tam sayı değerler)
        if (isset(self::LEGACY[$country][$unit]) && ctype_digit($n)) {
            list($singular, $plural, $lang) = self::LEGACY[$country][$unit];

            return array('name' => $n . ' ' . ($n === '1' ? $singular : $plural), 'lang' => $lang);
        }

        return null;
    }

    /**
     * Tablodaki bütün adlar: [ülke, birim, değer, ad, dil] satırları (sınama ve belge dökümü için).
     *
     * @return  array
     */
    public static function all()
    {
        $rows = array();

        foreach (self::ENGLISH as $country => $table) {
            $entries = $table;

            if ($country !== 'US' && $country !== 'CA') {
                $entries += self::PRE_DECIMAL;
            }

            foreach ($entries as $key => $name) {
                list($unit, $n) = explode(':', $key);
                $rows[] = array($country, $unit, $n, $name, 'en');
            }
        }

        foreach (self::EURO_COUNTRY as $country => $key) {
            foreach (self::EURO_ORDER as $index => $slot) {
                $rows[] = array(
                    $country, $slot[0] === 'e' ? 'euro' : 'euro_cent', substr($slot, 1), self::EURO[$key][$index], substr($key, 0, 2),
                );
            }
        }

        foreach (self::LEGACY as $country => $units) {
            foreach ($units as $unit => $forms) {
                $rows[] = array($country, $unit, '1', '1 ' . $forms[0], $forms[2]);
                $rows[] = array($country, $unit, '10', '10 ' . $forms[1], $forms[2]);
            }
        }

        return $rows;
    }

    /**
     * `world_coin` sözlüğüne local_name / local_lang ekler (bulunamazsa ikisi de null). Öteki alanlara dokunmaz.
     *
     * @param   array  $coin  AI servisinin world_coin sözlüğü
     *
     * @return  array
     */
    public static function enrich(array $coin)
    {
        $found = self::localName(
            isset($coin['country']) ? $coin['country'] : null,
            isset($coin['unit']) ? $coin['unit'] : null,
            isset($coin['denomination']) ? $coin['denomination'] : null,
            isset($coin['year']) ? $coin['year'] : null
        );

        $coin['local_name'] = $found ? $found['name'] : null;
        $coin['local_lang'] = $found ? $found['lang'] : null;

        return $coin;
    }
}
