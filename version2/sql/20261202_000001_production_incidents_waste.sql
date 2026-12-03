-- Run once after the base schema and role/labor migrations.
ALTER TABLE `tien_do_san_xuat`
  ADD COLUMN `so_luong_hao_hut` decimal(15,3) NOT NULL DEFAULT 0.000 AFTER `so_luong_phe_pham`;

ALTER TABLE `lenh_san_xuat`
  ADD COLUMN `hoan_thanh_luc` datetime DEFAULT NULL AFTER `ngay_tao`;

CREATE TABLE `su_co_san_xuat` (
  `ma_su_co` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_lenh` varchar(20) NOT NULL,
  `ma_nguoi_bao` varchar(20) NOT NULL,
  `loai_su_co` varchar(80) NOT NULL,
  `mo_ta` text NOT NULL,
  `thoi_gian_dung_phut` int unsigned NOT NULL DEFAULT 0,
  `trang_thai` enum('OPEN','RESOLVED') NOT NULL DEFAULT 'OPEN',
  `xu_ly` text DEFAULT NULL,
  `nguoi_xu_ly` varchar(20) DEFAULT NULL,
  `thoi_gian_tao` datetime NOT NULL DEFAULT current_timestamp(),
  `thoi_gian_xu_ly` datetime DEFAULT NULL,
  PRIMARY KEY (`ma_su_co`),
  KEY `idx_su_co_order_status` (`ma_lenh`, `trang_thai`),
  KEY `idx_su_co_created` (`thoi_gian_tao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
