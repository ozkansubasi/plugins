-- plg_system_numistrapp 1.3.0: mağaza geçişi sayacı. Yalnız günlük toplam; kişiye ya da cihaza ait hiçbir alan yoktur.
-- gun: Europe/Istanbul gününe göre tarih · etiket: App Store kampanya etiketiyle (ct) aynı değer, [a-z0-9-], en çok 30 karakter
CREATE TABLE IF NOT EXISTS `numistr_app_tiklama` (
  `gun` DATE NOT NULL,
  `etiket` VARCHAR(30) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `magaza` ENUM('apple','google') CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `dil` CHAR(2) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `adet` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`gun`, `etiket`, `magaza`, `dil`)
) ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_general_ci;

-- plg_system_numistrapp 1.4.0: UTM'li açılış sayacı. Yalnız günlük toplam; kişiye ya da cihaza ait hiçbir alan yoktur.
-- gun: Europe/Istanbul gününe göre tarih · utm_*: [a-z0-9_-] (kaynak ve ortam 30, kampanya 40 karakter; yoksa boş)
-- utm_content (1.5.0): yalnız [a-z0-9-], en çok 64 karakter; uymayan değer `diger`, yoksa boş
-- sayfa_turu: ana | yerlesim | sikke | blog | app | diger
CREATE TABLE IF NOT EXISTS `numistr_utm_acilis` (
  `gun` DATE NOT NULL,
  `utm_source` VARCHAR(30) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL DEFAULT '',
  `utm_medium` VARCHAR(30) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL DEFAULT '',
  `utm_campaign` VARCHAR(40) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL DEFAULT '',
  `utm_content` VARCHAR(64) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL DEFAULT '',
  `dil` CHAR(2) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `sayfa_turu` VARCHAR(10) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `adet` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`gun`, `utm_source`, `utm_medium`, `utm_campaign`, `utm_content`, `dil`, `sayfa_turu`)
) ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_general_ci;
