-- Run role_features_migration.sql first, then run this migration once.
ALTER TABLE `tiep_nhan_lenh_san_xuat`
  ADD COLUMN `bo_phan` varchar(100) DEFAULT NULL,
  ADD COLUMN `cong_viec` varchar(150) DEFAULT NULL,
  ADD COLUMN `ca_lam_viec` enum('SANG','CHIEU','DEM') DEFAULT NULL,
  ADD COLUMN `nguoi_phan_cong` varchar(20) DEFAULT NULL,
  ADD KEY `idx_tiep_nhan_shift_status` (`ca_lam_viec`, `trang_thai`);
