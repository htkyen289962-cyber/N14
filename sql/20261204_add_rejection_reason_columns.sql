-- Run once on existing databases. New imports already include these columns in the base schema.
ALTER TABLE `phieu_yeu_cau_san_xuat`
    ADD COLUMN IF NOT EXISTS `ly_do_tu_choi` text DEFAULT NULL;

ALTER TABLE `bom`
    ADD COLUMN IF NOT EXISTS `ly_do_tu_choi` text DEFAULT NULL;

ALTER TABLE `lenh_san_xuat`
    ADD COLUMN IF NOT EXISTS `ly_do_tu_choi` text DEFAULT NULL;

ALTER TABLE `phieu_nhap_kho`
    ADD COLUMN IF NOT EXISTS `ly_do_tu_choi` text DEFAULT NULL;

ALTER TABLE `phieu_xuat_kho`
    ADD COLUMN IF NOT EXISTS `ly_do_tu_choi` text DEFAULT NULL;
