CREATE TABLE IF NOT EXISTS `ma_tu_dong` (
  `loai_doi_tuong` varchar(32) NOT NULL,
  `so_cuoi` int unsigned NOT NULL,
  PRIMARY KEY (`loai_doi_tuong`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ma_tu_dong` (`loai_doi_tuong`, `so_cuoi`)
SELECT 'product_category', COALESCE(MAX(CAST(SUBSTRING(`ma_loai_sp`, 4) AS UNSIGNED)), 0)
FROM `loai_san_pham`
WHERE `ma_loai_sp` REGEXP '^LSP[0-9]+$'
ON DUPLICATE KEY UPDATE `so_cuoi` = GREATEST(`so_cuoi`, VALUES(`so_cuoi`));

INSERT INTO `ma_tu_dong` (`loai_doi_tuong`, `so_cuoi`)
SELECT 'material_type', COALESCE(MAX(CAST(SUBSTRING(`ma_loai_vt`, 4) AS UNSIGNED)), 0)
FROM `loai_vat_tu`
WHERE `ma_loai_vt` REGEXP '^LVT[0-9]+$'
ON DUPLICATE KEY UPDATE `so_cuoi` = GREATEST(`so_cuoi`, VALUES(`so_cuoi`));

INSERT INTO `ma_tu_dong` (`loai_doi_tuong`, `so_cuoi`)
SELECT 'product', COALESCE(MAX(CAST(SUBSTRING(`ma_sp`, 3) AS UNSIGNED)), 0)
FROM `san_pham`
WHERE `ma_sp` REGEXP '^SP[0-9]+$'
ON DUPLICATE KEY UPDATE `so_cuoi` = GREATEST(`so_cuoi`, VALUES(`so_cuoi`));

INSERT INTO `ma_tu_dong` (`loai_doi_tuong`, `so_cuoi`)
SELECT 'material', COALESCE(MAX(CAST(SUBSTRING(`ma_vat_tu`, 4) AS UNSIGNED)), 0)
FROM `vat_tu`
WHERE `ma_vat_tu` REGEXP '^VTU[0-9]+$'
ON DUPLICATE KEY UPDATE `so_cuoi` = GREATEST(`so_cuoi`, VALUES(`so_cuoi`));
