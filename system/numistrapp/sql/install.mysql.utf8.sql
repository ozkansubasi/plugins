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
