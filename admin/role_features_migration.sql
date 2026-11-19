CREATE TABLE IF NOT EXISTS `nhat_ky_hoat_dong` (
  `ma_nhat_ky` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_nguoi_dung` varchar(20) NOT NULL,
  `ma_vai_tro` varchar(20) NOT NULL,
  `hanh_dong` varchar(50) NOT NULL,
  `loai_doi_tuong` varchar(50) NOT NULL,
  `ma_doi_tuong` varchar(40) DEFAULT NULL,
  `chi_tiet` varchar(255) DEFAULT NULL,
  `thoi_gian` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ma_nhat_ky`),
  KEY `idx_nhat_ky_role_time` (`ma_vai_tro`, `thoi_gian`),
  KEY `idx_nhat_ky_user_time` (`ma_nguoi_dung`, `thoi_gian`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tiep_nhan_lenh_san_xuat` (
  `ma_tiep_nhan` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_lenh` varchar(20) NOT NULL,
  `ma_nguoi_dung` varchar(20) NOT NULL,
  `trang_thai` enum('ACCEPTED','DONE') NOT NULL DEFAULT 'ACCEPTED',
  `nhan_luc` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ma_tiep_nhan`),
  UNIQUE KEY `uq_tiep_nhan_lenh_user` (`ma_lenh`, `ma_nguoi_dung`),
  KEY `idx_tiep_nhan_user_status` (`ma_nguoi_dung`, `trang_thai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cham_cong_ca` (
  `ma_cham_cong` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_nguoi_dung` varchar(20) NOT NULL,
  `ngay_lam` date NOT NULL,
  `ca_lam_viec` enum('SANG','CHIEU','DEM') NOT NULL,
  `gio_bat_dau` datetime NOT NULL DEFAULT current_timestamp(),
  `gio_ket_thuc` datetime DEFAULT NULL,
  PRIMARY KEY (`ma_cham_cong`),
  UNIQUE KEY `uq_cham_cong_user_date_shift` (`ma_nguoi_dung`, `ngay_lam`, `ca_lam_viec`),
  KEY `idx_cham_cong_date_shift` (`ngay_lam`, `ca_lam_viec`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
