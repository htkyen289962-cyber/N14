-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 16, 2026 at 01:03 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `htql_sanxuat`
--

-- --------------------------------------------------------

--
-- Table structure for table `bom`
--

CREATE TABLE `bom` (
  `ma_bom` varchar(20) NOT NULL,
  `version` varchar(20) NOT NULL,
  `ngay_tao` date NOT NULL,
  `ngay_het_hieu_luc` date DEFAULT NULL,
  `ghi_chu` text DEFAULT NULL,
  `trang_thai` varchar(30) NOT NULL DEFAULT 'Chua duyet',
  `nguoi_lap_bom` varchar(20) NOT NULL,
  `nguoi_duyet_bom` varchar(20) DEFAULT NULL,
  `ma_sp` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bom`
--

INSERT INTO `bom` (`ma_bom`, `version`, `ngay_tao`, `ngay_het_hieu_luc`, `ghi_chu`, `trang_thai`, `nguoi_lap_bom`, `nguoi_duyet_bom`, `ma_sp`) VALUES
('BOM001', '1.0', '2026-10-01', '2027-10-01', 'Định mức tiêu chuẩn cho một bàn làm việc.', 'Da duyet', 'ND003', 'ND002', 'SP001'),
('BOM002', '1.0', '2026-10-01', '2027-10-01', 'Định mức tiêu chuẩn cho một tủ hồ sơ.', 'Da duyet', 'ND003', 'ND002', 'SP002');

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_bom`
--

CREATE TABLE `chi_tiet_bom` (
  `dinh_luong` decimal(15,3) NOT NULL,
  `ma_vat_tu` varchar(20) NOT NULL,
  `ma_bom` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chi_tiet_bom`
--

INSERT INTO `chi_tiet_bom` (`dinh_luong`, `ma_vat_tu`, `ma_bom`) VALUES
(1.000, 'VTU001', 'BOM001'),
(2.000, 'VTU001', 'BOM002'),
(20.000, 'VTU002', 'BOM001'),
(30.000, 'VTU002', 'BOM002'),
(6.000, 'VTU003', 'BOM002'),
(0.500, 'VTU004', 'BOM001'),
(0.800, 'VTU004', 'BOM002'),
(2.000, 'VTU005', 'BOM001'),
(3.000, 'VTU005', 'BOM002'),
(8.000, 'VTU006', 'BOM001'),
(12.000, 'VTU006', 'BOM002');

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_ke_hoach_san_xuat`
--

CREATE TABLE `chi_tiet_ke_hoach_san_xuat` (
  `ma_ke_hoach` varchar(20) NOT NULL,
  `ma_sp` varchar(20) NOT NULL,
  `ma_bom` varchar(20) NOT NULL,
  `so_luong_du_kien` decimal(15,3) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chi_tiet_ke_hoach_san_xuat`
--

INSERT INTO `chi_tiet_ke_hoach_san_xuat` (`ma_ke_hoach`, `ma_sp`, `ma_bom`, `so_luong_du_kien`) VALUES
('KHSX001', 'SP001', 'BOM001', 20.000);

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_lenh_san_xuat`
--

CREATE TABLE `chi_tiet_lenh_san_xuat` (
  `so_luong_can_cap` decimal(15,3) NOT NULL,
  `ghi_chu` text DEFAULT NULL,
  `ma_lenh` varchar(20) NOT NULL,
  `ma_vat_tu` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chi_tiet_lenh_san_xuat`
--

INSERT INTO `chi_tiet_lenh_san_xuat` (`so_luong_can_cap`, `ghi_chu`, `ma_lenh`, `ma_vat_tu`) VALUES
(20.000, 'Định mức cho 20 bàn.', 'LSX001', 'VTU001'),
(400.000, 'Định mức cho 20 bàn.', 'LSX001', 'VTU002'),
(10.000, 'Định mức cho 20 bàn.', 'LSX001', 'VTU004'),
(40.000, 'Định mức cho 20 bàn.', 'LSX001', 'VTU005'),
(160.000, 'Định mức cho 20 bàn.', 'LSX001', 'VTU006'),
(20.000, 'Định mức cho 10 tủ.', 'LSX002', 'VTU001'),
(300.000, 'Định mức cho 10 tủ.', 'LSX002', 'VTU002'),
(60.000, 'Định mức cho 10 tủ.', 'LSX002', 'VTU003'),
(8.000, 'Định mức cho 10 tủ.', 'LSX002', 'VTU004'),
(30.000, 'Định mức cho 10 tủ.', 'LSX002', 'VTU005'),
(120.000, 'Định mức cho 10 tủ.', 'LSX002', 'VTU006');

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_phieu_nhap_san_pham`
--

CREATE TABLE `chi_tiet_phieu_nhap_san_pham` (
  `so_luong_thuc_xuat` decimal(15,3) NOT NULL,
  `ghi_chu` text DEFAULT NULL,
  `ma_sp` varchar(20) NOT NULL,
  `ma_phieu_nhap` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chi_tiet_phieu_nhap_san_pham`
--

INSERT INTO `chi_tiet_phieu_nhap_san_pham` (`so_luong_thuc_xuat`, `ghi_chu`, `ma_sp`, `ma_phieu_nhap`) VALUES
(3.000, 'Nhập 3 bàn đã hoàn tất kiểm tra.', 'SP001', 'PN002');

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_phieu_nhap_vat_tu`
--

CREATE TABLE `chi_tiet_phieu_nhap_vat_tu` (
  `so_luong_thuc_xuat` decimal(15,3) NOT NULL,
  `ghi_chu` text DEFAULT NULL,
  `ma_vat_tu` varchar(20) NOT NULL,
  `ma_phieu_nhap` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chi_tiet_phieu_nhap_vat_tu`
--

INSERT INTO `chi_tiet_phieu_nhap_vat_tu` (`so_luong_thuc_xuat`, `ghi_chu`, `ma_vat_tu`, `ma_phieu_nhap`) VALUES
(100.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU001', 'PN001'),
(2000.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU002', 'PN001'),
(100.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU003', 'PN001'),
(100.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU004', 'PN001'),
(100.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU005', 'PN001'),
(500.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU006', 'PN001');

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_phieu_xuat_san_pham`
--

CREATE TABLE `chi_tiet_phieu_xuat_san_pham` (
  `so_luong_xuat` decimal(15,3) NOT NULL,
  `ghi_chu` text DEFAULT NULL,
  `ma_sp` varchar(20) NOT NULL,
  `ma_phieu_xuat` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chi_tiet_phieu_xuat_san_pham`
--

INSERT INTO `chi_tiet_phieu_xuat_san_pham` (`so_luong_xuat`, `ghi_chu`, `ma_sp`, `ma_phieu_xuat`) VALUES
(1.000, 'Phiếu chờ duyệt, chưa trừ tồn kho.', 'SP001', 'PX002');

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_phieu_xuat_vat_tu`
--

CREATE TABLE `chi_tiet_phieu_xuat_vat_tu` (
  `so_luong_xuat` decimal(15,3) NOT NULL,
  `so_luong_thuc_xuat` decimal(15,3) DEFAULT NULL,
  `ghi_chu` text DEFAULT NULL,
  `ma_phieu_xuat` varchar(20) NOT NULL,
  `ma_vat_tu` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chi_tiet_phieu_xuat_vat_tu`
--

INSERT INTO `chi_tiet_phieu_xuat_vat_tu` (`so_luong_xuat`, `so_luong_thuc_xuat`, `ghi_chu`, `ma_phieu_xuat`, `ma_vat_tu`) VALUES
(20.000, 20.000, 'Cấp tấm MDF theo kế hoạch.', 'PX001', 'VTU001'),
(400.000, 400.000, 'Cấp vít theo định mức.', 'PX001', 'VTU002'),
(10.000, 10.000, 'Cấp keo theo định mức.', 'PX001', 'VTU004'),
(40.000, 40.000, 'Cấp sơn theo định mức.', 'PX001', 'VTU005'),
(160.000, 160.000, 'Cấp nẹp cạnh theo định mức.', 'PX001', 'VTU006');

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_phieu_yeu_cau_san_xuat`
--

CREATE TABLE `chi_tiet_phieu_yeu_cau_san_xuat` (
  `so_luong_xuat` decimal(15,3) NOT NULL,
  `ghi_chu` text DEFAULT NULL,
  `ma_yeu_cau` varchar(20) NOT NULL,
  `ma_sp` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chi_tiet_phieu_yeu_cau_san_xuat`
--

INSERT INTO `chi_tiet_phieu_yeu_cau_san_xuat` (`so_luong_xuat`, `ghi_chu`, `ma_yeu_cau`, `ma_sp`) VALUES
(20.000, 'Ưu tiên hoàn thành đúng hạn.', 'YC001', 'SP001'),
(10.000, 'Kiểm tra bề mặt và cạnh tủ trước khi nhập kho.', 'YC002', 'SP002');

-- --------------------------------------------------------

--
-- Table structure for table `chuc_nang`
--

CREATE TABLE `chuc_nang` (
  `ma_cn` varchar(20) NOT NULL,
  `ten_cn` varchar(100) NOT NULL,
  `mota` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chuc_nang`
--

INSERT INTO `chuc_nang` (`ma_cn`, `ten_cn`, `mota`) VALUES
('CN01', 'Quản lý người dùng', 'Tạo, xem, sửa và khóa tài khoản người dùng.'),
('CN02', 'Quản lý phân quyền', 'Thiết lập quyền theo vai trò.'),
('CN03', 'Quản lý danh mục', 'Quản lý loại vật tư, loại sản phẩm và loại kho.'),
('CN04', 'Quản lý vật tư', 'Quản lý thông tin vật tư và quy cách.'),
('CN05', 'Quản lý sản phẩm', 'Quản lý thông tin sản phẩm.'),
('CN06', 'Quản lý BOM', 'Lập và quản lý định mức nguyên vật liệu.'),
('CN07', 'Yêu cầu sản xuất', 'Lập và xử lý phiếu yêu cầu sản xuất.'),
('CN08', 'Lệnh sản xuất', 'Lập, phân công và theo dõi lệnh sản xuất.'),
('CN09', 'Quản lý kho', 'Quản lý kho, phiếu nhập, phiếu xuất và tồn kho.'),
('CN10', 'Tiến độ sản xuất', 'Ghi nhận số lượng đạt và số lượng phế phẩm.');

-- --------------------------------------------------------

--
-- Table structure for table `ke_hoach_san_xuat`
--

CREATE TABLE `ke_hoach_san_xuat` (
  `ma_ke_hoach` varchar(20) NOT NULL,
  `ma_yeu_cau` varchar(20) NOT NULL,
  `nguoi_lap` varchar(20) NOT NULL,
  `ngay_lap` datetime NOT NULL DEFAULT current_timestamp(),
  `thoi_gian_du_kien` date DEFAULT NULL,
  `ghi_chu` text DEFAULT NULL,
  `trang_thai` varchar(30) NOT NULL DEFAULT 'Cho duyet',
  `nguoi_xu_ly` varchar(20) DEFAULT NULL,
  `thoi_gian_xu_ly` datetime DEFAULT NULL,
  `ly_do_tu_choi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ke_hoach_san_xuat`
--

INSERT INTO `ke_hoach_san_xuat` (`ma_ke_hoach`, `ma_yeu_cau`, `nguoi_lap`, `ngay_lap`, `thoi_gian_du_kien`, `ghi_chu`, `trang_thai`, `nguoi_xu_ly`, `thoi_gian_xu_ly`, `ly_do_tu_choi`) VALUES
('KHSX001', 'YC001', 'ND003', '2026-10-15 08:30:00', '2026-10-18', 'Kế hoạch sản xuất đợt 1', 'Cho duyet', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `kho`
--

CREATE TABLE `kho` (
  `ma_kho` varchar(20) NOT NULL,
  `ten_kho` varchar(100) NOT NULL,
  `dia_chi` varchar(255) DEFAULT NULL,
  `trang_thai` varchar(30) NOT NULL DEFAULT 'Hoat dong',
  `ma_loai_kho` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kho`
--

INSERT INTO `kho` (`ma_kho`, `ten_kho`, `dia_chi`, `trang_thai`, `ma_loai_kho`) VALUES
('KHO001', 'Kho nguyên vật liệu A', 'Nhà xưởng 1 - Khu tiếp nhận vật tư', 'Hoat dong', 'LK01'),
('KHO002', 'Kho thành phẩm B', 'Nhà xưởng 1 - Khu thành phẩm', 'Hoat dong', 'LK02');

-- --------------------------------------------------------

--
-- Table structure for table `lenh_san_xuat`
--

CREATE TABLE `lenh_san_xuat` (
  `ma_lenh` varchar(20) NOT NULL,
  `so_luong_xuat` decimal(15,3) NOT NULL,
  `ngay_bat_dau` date DEFAULT NULL,
  `han_hoan_thanh` date DEFAULT NULL,
  `trang_thai` varchar(30) NOT NULL DEFAULT 'Cho thuc hien',
  `ngay_tao` datetime NOT NULL DEFAULT current_timestamp(),
  `ma_bom` varchar(20) NOT NULL,
  `ma_nguoi_dung` varchar(20) NOT NULL,
  `ma_yeu_cau` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lenh_san_xuat`
--

INSERT INTO `lenh_san_xuat` (`ma_lenh`, `so_luong_xuat`, `ngay_bat_dau`, `han_hoan_thanh`, `trang_thai`, `ngay_tao`, `ma_bom`, `ma_nguoi_dung`, `ma_yeu_cau`) VALUES
('LSX001', 20.000, '2026-10-20', '2026-11-05', 'Dang thuc hien', '2026-10-18 09:00:00', 'BOM001', 'ND002', 'YC001'),
('LSX002', 10.000, '2026-10-22', '2026-11-12', 'Cho thuc hien', '2026-10-19 10:30:00', 'BOM002', 'ND002', 'YC002');

-- --------------------------------------------------------

--
-- Table structure for table `loai_kho`
--

CREATE TABLE `loai_kho` (
  `ma_loai_kho` varchar(20) NOT NULL,
  `ten_loai_kho` varchar(100) NOT NULL,
  `mota` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loai_kho`
--

INSERT INTO `loai_kho` (`ma_loai_kho`, `ten_loai_kho`, `mota`) VALUES
('LK01', 'Kho nguyên vật liệu', 'Lưu trữ vật tư phục vụ sản xuất.'),
('LK02', 'Kho thành phẩm', 'Lưu trữ sản phẩm đã hoàn thành.');

-- --------------------------------------------------------

--
-- Table structure for table `loai_san_pham`
--

CREATE TABLE `loai_san_pham` (
  `ma_loai_sp` varchar(20) NOT NULL,
  `ten_loai_sp` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loai_san_pham`
--

INSERT INTO `loai_san_pham` (`ma_loai_sp`, `ten_loai_sp`) VALUES
('LSP01', 'Bàn'),
('LSP02', 'Tủ');

-- --------------------------------------------------------

--
-- Table structure for table `loai_vat_tu`
--

CREATE TABLE `loai_vat_tu` (
  `ma_loai_vt` varchar(20) NOT NULL,
  `ten_loai_vt` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loai_vat_tu`
--

INSERT INTO `loai_vat_tu` (`ma_loai_vt`, `ten_loai_vt`) VALUES
('LVT01', 'Gỗ công nghiệp'),
('LVT02', 'Phụ kiện kim khí'),
('LVT03', 'Vật tư hoàn thiện');

-- --------------------------------------------------------

--
-- Table structure for table `nguoi_dung`
--

CREATE TABLE `nguoi_dung` (
  `ma_nguoi_dung` varchar(20) NOT NULL,
  `ten_dang_nhap` varchar(50) NOT NULL,
  `mat_khau` varchar(255) NOT NULL,
  `ho_ten` varchar(100) NOT NULL,
  `so_dien_thoai` varchar(15) DEFAULT NULL,
  `trang_thai` varchar(30) NOT NULL DEFAULT 'Hoat dong',
  `ngay_tao` datetime NOT NULL DEFAULT current_timestamp(),
  `ma_vai_tro` varchar(20) NOT NULL,
  `anh_dai_dien` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nguoi_dung`
--

INSERT INTO `nguoi_dung` (`ma_nguoi_dung`, `ten_dang_nhap`, `mat_khau`, `ho_ten`, `so_dien_thoai`, `trang_thai`, `ngay_tao`, `ma_vai_tro`, `anh_dai_dien`) VALUES
('ND001', 'b2404931', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Hà Thị Kiều Yến', '0901000001', 'Hoat dong', '2026-10-01 08:00:00', 'VT01', 'avatar_ND001_1794749621.jpg'),
('ND002', 'b2404930', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nguyễn Ngọc Thảo Vy', '0000000003', 'Hoat dong', '2026-11-15 20:13:22', 'VT02', 'avatar_ND002_1794827161.jpg'),
('ND003', 'minhkhang', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Phạm Minh Khang', '0901000003', 'Hoat dong', '2026-10-02 08:00:00', 'VT03', NULL),
('ND004', 'quocbao', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Trần Quốc Bảo', '0901000004', 'Hoat dong', '2026-10-02 08:15:00', 'VT04', NULL),
('ND005', 'thimai', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lê Thị Mai', '0901000005', 'Hoat dong', '2026-10-03 08:30:00', 'VT04', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `phan_quyen`
--

CREATE TABLE `phan_quyen` (
  `ma_cn` varchar(20) NOT NULL,
  `ma_vai_tro` varchar(20) NOT NULL,
  `quyen_c` tinyint(1) NOT NULL DEFAULT 0,
  `quyen_r` tinyint(1) NOT NULL DEFAULT 0,
  `quyen_u` tinyint(1) NOT NULL DEFAULT 0,
  `quyen_d` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `phan_quyen`
--

INSERT INTO `phan_quyen` (`ma_cn`, `ma_vai_tro`, `quyen_c`, `quyen_r`, `quyen_u`, `quyen_d`) VALUES
('CN01', 'VT01', 1, 1, 1, 1),
('CN01', 'VT02', 0, 1, 0, 0),
('CN01', 'VT03', 0, 1, 0, 0),
('CN01', 'VT04', 0, 0, 0, 0),
('CN02', 'VT01', 1, 1, 1, 1),
('CN02', 'VT02', 0, 1, 0, 0),
('CN02', 'VT03', 0, 0, 0, 0),
('CN02', 'VT04', 0, 0, 0, 0),
('CN03', 'VT01', 1, 1, 1, 1),
('CN03', 'VT02', 0, 1, 0, 0),
('CN03', 'VT03', 0, 1, 0, 0),
('CN03', 'VT04', 0, 1, 0, 0),
('CN04', 'VT01', 1, 1, 1, 1),
('CN04', 'VT02', 0, 1, 1, 0),
('CN04', 'VT03', 0, 1, 0, 0),
('CN04', 'VT04', 0, 1, 0, 0),
('CN05', 'VT01', 1, 1, 1, 1),
('CN05', 'VT02', 0, 1, 1, 0),
('CN05', 'VT03', 0, 1, 0, 0),
('CN05', 'VT04', 0, 1, 0, 0),
('CN06', 'VT01', 1, 1, 1, 1),
('CN06', 'VT02', 0, 1, 1, 0),
('CN06', 'VT03', 1, 1, 1, 0),
('CN06', 'VT04', 0, 1, 0, 0),
('CN07', 'VT01', 1, 1, 1, 1),
('CN07', 'VT02', 0, 1, 1, 0),
('CN07', 'VT03', 1, 1, 1, 0),
('CN07', 'VT04', 0, 1, 0, 0),
('CN08', 'VT01', 1, 1, 1, 1),
('CN08', 'VT02', 0, 1, 1, 0),
('CN08', 'VT03', 1, 1, 1, 0),
('CN08', 'VT04', 0, 1, 0, 0),
('CN09', 'VT01', 1, 1, 1, 1),
('CN09', 'VT02', 0, 1, 1, 0),
('CN09', 'VT03', 0, 1, 0, 0),
('CN09', 'VT04', 0, 1, 0, 0),
('CN10', 'VT01', 1, 1, 1, 1),
('CN10', 'VT02', 0, 1, 1, 0),
('CN10', 'VT03', 0, 1, 0, 0),
('CN10', 'VT04', 1, 1, 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `phieu_nhap_kho`
--

CREATE TABLE `phieu_nhap_kho` (
  `ma_phieu_nhap` varchar(20) NOT NULL,
  `ngay_lap` datetime NOT NULL DEFAULT current_timestamp(),
  `loai_nhap` varchar(50) NOT NULL,
  `ly_do_nhap` text DEFAULT NULL,
  `trang_thai` varchar(30) NOT NULL DEFAULT 'Cho duyet',
  `ma_lenh` varchar(20) DEFAULT NULL,
  `ma_kho` varchar(20) NOT NULL,
  `nguoi_lap_phieu` varchar(20) NOT NULL,
  `nguoi_duyet_phieu` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `phieu_nhap_kho`
--

INSERT INTO `phieu_nhap_kho` (`ma_phieu_nhap`, `ngay_lap`, `loai_nhap`, `ly_do_nhap`, `trang_thai`, `ma_lenh`, `ma_kho`, `nguoi_lap_phieu`, `nguoi_duyet_phieu`) VALUES
('PN001', '2026-10-20 08:30:00', 'Nhap mua', 'Nhập vật tư đầu kỳ phục vụ sản xuất.', 'Da duyet', 'LSX001', 'KHO001', 'ND003', 'ND002'),
('PN002', '2026-10-24 17:00:00', 'Nhap thanh pham', 'Nhập thành phẩm bàn đã hoàn tất kiểm tra.', 'Da duyet', 'LSX001', 'KHO002', 'ND004', 'ND002');

-- --------------------------------------------------------

--
-- Table structure for table `phieu_xuat_kho`
--

CREATE TABLE `phieu_xuat_kho` (
  `ma_phieu_xuat` varchar(20) NOT NULL,
  `ngay_lap` datetime NOT NULL DEFAULT current_timestamp(),
  `loai_xuat` varchar(50) NOT NULL,
  `ly_do_xuat` text DEFAULT NULL,
  `trang_thai` varchar(30) NOT NULL DEFAULT 'Cho duyet',
  `ma_lenh` varchar(20) DEFAULT NULL,
  `ma_kho` varchar(20) NOT NULL,
  `nguoi_lap_phieu` varchar(20) NOT NULL,
  `nguoi_duyet_phieu` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `phieu_xuat_kho`
--

INSERT INTO `phieu_xuat_kho` (`ma_phieu_xuat`, `ngay_lap`, `loai_xuat`, `ly_do_xuat`, `trang_thai`, `ma_lenh`, `ma_kho`, `nguoi_lap_phieu`, `nguoi_duyet_phieu`) VALUES
('PX001', '2026-10-20 09:00:00', 'Xuat san xuat', 'Cấp vật tư cho lệnh sản xuất LSX001.', 'Da duyet', 'LSX001', 'KHO001', 'ND003', 'ND002'),
('PX002', '2026-10-25 15:00:00', 'Xuat ban giao', 'Bàn giao một phần thành phẩm cho bộ phận sử dụng.', 'Cho duyet', 'LSX001', 'KHO002', 'ND004', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `phieu_yeu_cau_san_xuat`
--

CREATE TABLE `phieu_yeu_cau_san_xuat` (
  `ma_yeu_cau` varchar(20) NOT NULL,
  `ngay_yeu_cau` date NOT NULL,
  `ngay_can_hoan_thanh` date DEFAULT NULL,
  `muc_dich` text DEFAULT NULL,
  `trang_thai` varchar(30) NOT NULL DEFAULT 'Cho duyet',
  `nguoi_lap_phieu` varchar(20) NOT NULL,
  `nguoi_duyet_phieu` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `phieu_yeu_cau_san_xuat`
--

INSERT INTO `phieu_yeu_cau_san_xuat` (`ma_yeu_cau`, `ngay_yeu_cau`, `ngay_can_hoan_thanh`, `muc_dich`, `trang_thai`, `nguoi_lap_phieu`, `nguoi_duyet_phieu`) VALUES
('YC001', '2026-10-05', '2026-11-05', 'Sản xuất theo kế hoạch đơn hàng nội thất văn phòng đợt 1.', 'Da duyet', 'ND003', 'ND002'),
('YC002', '2026-10-10', '2026-11-12', 'Bổ sung tủ hồ sơ cho đơn hàng văn phòng.', 'Da duyet', 'ND003', 'ND002');

-- --------------------------------------------------------

--
-- Table structure for table `san_pham`
--

CREATE TABLE `san_pham` (
  `ma_sp` varchar(20) NOT NULL,
  `ten_sp` varchar(150) NOT NULL,
  `don_vi_tinh` varchar(30) DEFAULT NULL,
  `ma_loai_sp` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `san_pham`
--

INSERT INTO `san_pham` (`ma_sp`, `ten_sp`, `don_vi_tinh`, `ma_loai_sp`) VALUES
('SP001', 'Bàn làm việc BLV-01', 'cái', 'LSP01'),
('SP002', 'Tủ hồ sơ THS-02', 'cái', 'LSP02');

-- --------------------------------------------------------

--
-- Table structure for table `tien_do_san_xuat`
--

CREATE TABLE `tien_do_san_xuat` (
  `ma_tien_do` varchar(20) NOT NULL,
  `ca_lam_viec` varchar(50) DEFAULT NULL,
  `so_luong_dat` decimal(15,3) NOT NULL DEFAULT 0.000,
  `so_luong_phe_pham` decimal(15,3) NOT NULL DEFAULT 0.000,
  `thoi_gian_ghi_nhan` datetime NOT NULL DEFAULT current_timestamp(),
  `ghi_chu` text DEFAULT NULL,
  `ma_lenh` varchar(20) NOT NULL,
  `ma_nguoi_dung` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tien_do_san_xuat`
--

INSERT INTO `tien_do_san_xuat` (`ma_tien_do`, `ca_lam_viec`, `so_luong_dat`, `so_luong_phe_pham`, `thoi_gian_ghi_nhan`, `ghi_chu`, `ma_lenh`, `ma_nguoi_dung`) VALUES
('TD001', 'Ca sáng', 5.000, 0.000, '2026-10-24 11:30:00', 'Hoàn thành công đoạn cắt phôi cho 5 bàn.', 'LSX001', 'ND004'),
('TD002', 'Ca chiều', 4.000, 1.000, '2026-10-24 16:45:00', 'Có 1 sản phẩm lỗi cạnh, chuyển kiểm tra.', 'LSX001', 'ND005'),
('TD003', 'Ca sáng', 3.000, 0.000, '2026-10-25 11:20:00', 'Lắp ráp hoàn thành 3 bàn.', 'LSX001', 'ND004');

-- --------------------------------------------------------

--
-- Table structure for table `ton_kho_san_pham`
--

CREATE TABLE `ton_kho_san_pham` (
  `so_luong_ton` decimal(15,3) NOT NULL DEFAULT 0.000,
  `ngay_cap_nhat` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ma_kho` varchar(20) NOT NULL,
  `ma_sp` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ton_kho_san_pham`
--

INSERT INTO `ton_kho_san_pham` (`so_luong_ton`, `ngay_cap_nhat`, `ma_kho`, `ma_sp`) VALUES
(3.000, '2026-10-25 17:00:00', 'KHO002', 'SP001'),
(0.000, '2026-10-25 17:00:00', 'KHO002', 'SP002');

-- --------------------------------------------------------

--
-- Table structure for table `ton_kho_vat_tu`
--

CREATE TABLE `ton_kho_vat_tu` (
  `so_luong_ton` decimal(15,3) NOT NULL DEFAULT 0.000,
  `ngay_cap_nhat` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ma_kho` varchar(20) NOT NULL,
  `ma_vat_tu` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ton_kho_vat_tu`
--

INSERT INTO `ton_kho_vat_tu` (`so_luong_ton`, `ngay_cap_nhat`, `ma_kho`, `ma_vat_tu`) VALUES
(80.000, '2026-10-25 17:00:00', 'KHO001', 'VTU001'),
(1600.000, '2026-10-25 17:00:00', 'KHO001', 'VTU002'),
(100.000, '2026-10-25 17:00:00', 'KHO001', 'VTU003'),
(90.000, '2026-10-25 17:00:00', 'KHO001', 'VTU004'),
(60.000, '2026-10-25 17:00:00', 'KHO001', 'VTU005'),
(340.000, '2026-10-25 17:00:00', 'KHO001', 'VTU006');

-- --------------------------------------------------------

--
-- Table structure for table `vai_tro`
--

CREATE TABLE `vai_tro` (
  `ma_vai_tro` varchar(20) NOT NULL,
  `ten_vai_tro` varchar(100) NOT NULL,
  `mo_ta` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vai_tro`
--

INSERT INTO `vai_tro` (`ma_vai_tro`, `ten_vai_tro`, `mo_ta`) VALUES
('VT01', 'Quản trị viên', 'Quản lý tài khoản, danh mục, phân quyền và toàn bộ hệ thống.'),
('VT02', 'Quản đốc', 'Theo dõi và điều phối hoạt động sản xuất, duyệt các nghiệp vụ được phân công.'),
('VT03', 'Nhân viên Kế hoạch', 'Lập yêu cầu sản xuất, BOM, lệnh sản xuất và theo dõi kế hoạch.'),
('VT04', 'Nhân viên Sản xuất', 'Thực hiện lệnh sản xuất và cập nhật tiến độ, số lượng đạt và phế phẩm.');

-- --------------------------------------------------------

--
-- Table structure for table `vat_tu`
--

CREATE TABLE `vat_tu` (
  `ma_vat_tu` varchar(20) NOT NULL,
  `ten_vat_tu` varchar(150) NOT NULL,
  `don_vi_tinh` varchar(30) DEFAULT NULL,
  `quy_cach` varchar(255) DEFAULT NULL,
  `ma_loai_vt` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vat_tu`
--

INSERT INTO `vat_tu` (`ma_vat_tu`, `ten_vat_tu`, `don_vi_tinh`, `quy_cach`, `ma_loai_vt`) VALUES
('VTU001', 'Tấm MDF phủ melamine', 'tấm', '1220 x 2440 x 17 mm', 'LVT01'),
('VTU002', 'Vít gỗ', 'cái', 'Vít gỗ 4 x 40 mm', 'LVT02'),
('VTU003', 'Bản lề bật', 'cái', 'Bản lề bật giảm chấn', 'LVT02'),
('VTU004', 'Keo dán gỗ', 'kg', 'Keo dán gỗ công nghiệp', 'LVT03'),
('VTU005', 'Sơn phủ hoàn thiện', 'lít', 'Sơn phủ bề mặt gỗ', 'LVT03'),
('VTU006', 'Nẹp cạnh PVC', 'mét', 'Nẹp cạnh PVC 22 mm', 'LVT03');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bom`
--
ALTER TABLE `bom`
  ADD PRIMARY KEY (`ma_bom`),
  ADD KEY `fk_bom_nguoi_lap` (`nguoi_lap_bom`),
  ADD KEY `fk_bom_nguoi_duyet` (`nguoi_duyet_bom`),
  ADD KEY `fk_bom_san_pham` (`ma_sp`);

--
-- Indexes for table `chi_tiet_bom`
--
ALTER TABLE `chi_tiet_bom`
  ADD PRIMARY KEY (`ma_vat_tu`,`ma_bom`),
  ADD KEY `fk_ct_bom_bom` (`ma_bom`);

--
-- Indexes for table `chi_tiet_ke_hoach_san_xuat`
--
ALTER TABLE `chi_tiet_ke_hoach_san_xuat`
  ADD PRIMARY KEY (`ma_ke_hoach`,`ma_sp`),
  ADD KEY `fk_ctkh_sp` (`ma_sp`),
  ADD KEY `fk_ctkh_bom` (`ma_bom`);

--
-- Indexes for table `chi_tiet_lenh_san_xuat`
--
ALTER TABLE `chi_tiet_lenh_san_xuat`
  ADD PRIMARY KEY (`ma_lenh`,`ma_vat_tu`),
  ADD KEY `fk_ct_lenh_vat_tu` (`ma_vat_tu`);

--
-- Indexes for table `chi_tiet_phieu_nhap_san_pham`
--
ALTER TABLE `chi_tiet_phieu_nhap_san_pham`
  ADD PRIMARY KEY (`ma_phieu_nhap`,`ma_sp`),
  ADD KEY `fk_ct_nhap_sp_san_pham` (`ma_sp`);

--
-- Indexes for table `chi_tiet_phieu_nhap_vat_tu`
--
ALTER TABLE `chi_tiet_phieu_nhap_vat_tu`
  ADD PRIMARY KEY (`ma_phieu_nhap`,`ma_vat_tu`),
  ADD KEY `fk_ct_nhap_vt_vat_tu` (`ma_vat_tu`);

--
-- Indexes for table `chi_tiet_phieu_xuat_san_pham`
--
ALTER TABLE `chi_tiet_phieu_xuat_san_pham`
  ADD PRIMARY KEY (`ma_phieu_xuat`,`ma_sp`),
  ADD KEY `fk_ct_xuat_sp_san_pham` (`ma_sp`);

--
-- Indexes for table `chi_tiet_phieu_xuat_vat_tu`
--
ALTER TABLE `chi_tiet_phieu_xuat_vat_tu`
  ADD PRIMARY KEY (`ma_phieu_xuat`,`ma_vat_tu`),
  ADD KEY `fk_ct_xuat_vt_vat_tu` (`ma_vat_tu`);

--
-- Indexes for table `chi_tiet_phieu_yeu_cau_san_xuat`
--
ALTER TABLE `chi_tiet_phieu_yeu_cau_san_xuat`
  ADD PRIMARY KEY (`ma_yeu_cau`,`ma_sp`),
  ADD KEY `fk_ct_yeu_cau_san_pham` (`ma_sp`);

--
-- Indexes for table `chuc_nang`
--
ALTER TABLE `chuc_nang`
  ADD PRIMARY KEY (`ma_cn`);

--
-- Indexes for table `ke_hoach_san_xuat`
--
ALTER TABLE `ke_hoach_san_xuat`
  ADD PRIMARY KEY (`ma_ke_hoach`),
  ADD KEY `fk_kh_yeu_cau` (`ma_yeu_cau`),
  ADD KEY `fk_kh_nguoi_lap` (`nguoi_lap`),
  ADD KEY `fk_kh_nguoi_xu_ly` (`nguoi_xu_ly`);

--
-- Indexes for table `kho`
--
ALTER TABLE `kho`
  ADD PRIMARY KEY (`ma_kho`),
  ADD KEY `fk_kho_loai` (`ma_loai_kho`);

--
-- Indexes for table `lenh_san_xuat`
--
ALTER TABLE `lenh_san_xuat`
  ADD PRIMARY KEY (`ma_lenh`),
  ADD KEY `fk_lenh_bom` (`ma_bom`),
  ADD KEY `fk_lenh_nguoi_dung` (`ma_nguoi_dung`),
  ADD KEY `fk_lenh_yeu_cau` (`ma_yeu_cau`);

--
-- Indexes for table `loai_kho`
--
ALTER TABLE `loai_kho`
  ADD PRIMARY KEY (`ma_loai_kho`);

--
-- Indexes for table `loai_san_pham`
--
ALTER TABLE `loai_san_pham`
  ADD PRIMARY KEY (`ma_loai_sp`);

--
-- Indexes for table `loai_vat_tu`
--
ALTER TABLE `loai_vat_tu`
  ADD PRIMARY KEY (`ma_loai_vt`);

--
-- Indexes for table `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  ADD PRIMARY KEY (`ma_nguoi_dung`),
  ADD UNIQUE KEY `ten_dang_nhap` (`ten_dang_nhap`),
  ADD KEY `fk_nguoi_dung_vai_tro` (`ma_vai_tro`);

--
-- Indexes for table `phan_quyen`
--
ALTER TABLE `phan_quyen`
  ADD PRIMARY KEY (`ma_cn`,`ma_vai_tro`),
  ADD KEY `fk_phan_quyen_vai_tro` (`ma_vai_tro`);

--
-- Indexes for table `phieu_nhap_kho`
--
ALTER TABLE `phieu_nhap_kho`
  ADD PRIMARY KEY (`ma_phieu_nhap`),
  ADD KEY `fk_phieu_nhap_lenh` (`ma_lenh`),
  ADD KEY `fk_phieu_nhap_kho` (`ma_kho`),
  ADD KEY `fk_phieu_nhap_nguoi_lap` (`nguoi_lap_phieu`),
  ADD KEY `fk_phieu_nhap_nguoi_duyet` (`nguoi_duyet_phieu`);

--
-- Indexes for table `phieu_xuat_kho`
--
ALTER TABLE `phieu_xuat_kho`
  ADD PRIMARY KEY (`ma_phieu_xuat`),
  ADD KEY `fk_phieu_xuat_lenh` (`ma_lenh`),
  ADD KEY `fk_phieu_xuat_kho` (`ma_kho`),
  ADD KEY `fk_phieu_xuat_nguoi_lap` (`nguoi_lap_phieu`),
  ADD KEY `fk_phieu_xuat_nguoi_duyet` (`nguoi_duyet_phieu`);

--
-- Indexes for table `phieu_yeu_cau_san_xuat`
--
ALTER TABLE `phieu_yeu_cau_san_xuat`
  ADD PRIMARY KEY (`ma_yeu_cau`),
  ADD KEY `fk_yeu_cau_nguoi_lap` (`nguoi_lap_phieu`),
  ADD KEY `fk_yeu_cau_nguoi_duyet` (`nguoi_duyet_phieu`);

--
-- Indexes for table `san_pham`
--
ALTER TABLE `san_pham`
  ADD PRIMARY KEY (`ma_sp`),
  ADD KEY `fk_san_pham_loai` (`ma_loai_sp`);

--
-- Indexes for table `tien_do_san_xuat`
--
ALTER TABLE `tien_do_san_xuat`
  ADD PRIMARY KEY (`ma_tien_do`),
  ADD KEY `fk_tien_do_lenh` (`ma_lenh`),
  ADD KEY `fk_tien_do_nguoi_dung` (`ma_nguoi_dung`);

--
-- Indexes for table `ton_kho_san_pham`
--
ALTER TABLE `ton_kho_san_pham`
  ADD PRIMARY KEY (`ma_kho`,`ma_sp`),
  ADD KEY `fk_ton_sp_san_pham` (`ma_sp`);

--
-- Indexes for table `ton_kho_vat_tu`
--
ALTER TABLE `ton_kho_vat_tu`
  ADD PRIMARY KEY (`ma_kho`,`ma_vat_tu`),
  ADD KEY `fk_ton_vt_vat_tu` (`ma_vat_tu`);

--
-- Indexes for table `vai_tro`
--
ALTER TABLE `vai_tro`
  ADD PRIMARY KEY (`ma_vai_tro`);

--
-- Indexes for table `vat_tu`
--
ALTER TABLE `vat_tu`
  ADD PRIMARY KEY (`ma_vat_tu`),
  ADD KEY `fk_vat_tu_loai` (`ma_loai_vt`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bom`
--
ALTER TABLE `bom`
  ADD CONSTRAINT `fk_bom_nguoi_duyet` FOREIGN KEY (`nguoi_duyet_bom`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bom_nguoi_lap` FOREIGN KEY (`nguoi_lap_bom`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bom_san_pham` FOREIGN KEY (`ma_sp`) REFERENCES `san_pham` (`ma_sp`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_bom`
--
ALTER TABLE `chi_tiet_bom`
  ADD CONSTRAINT `fk_ct_bom_bom` FOREIGN KEY (`ma_bom`) REFERENCES `bom` (`ma_bom`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ct_bom_vat_tu` FOREIGN KEY (`ma_vat_tu`) REFERENCES `vat_tu` (`ma_vat_tu`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_ke_hoach_san_xuat`
--
ALTER TABLE `chi_tiet_ke_hoach_san_xuat`
  ADD CONSTRAINT `fk_ctkh_bom` FOREIGN KEY (`ma_bom`) REFERENCES `bom` (`ma_bom`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctkh_ke_hoach` FOREIGN KEY (`ma_ke_hoach`) REFERENCES `ke_hoach_san_xuat` (`ma_ke_hoach`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctkh_sp` FOREIGN KEY (`ma_sp`) REFERENCES `san_pham` (`ma_sp`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_lenh_san_xuat`
--
ALTER TABLE `chi_tiet_lenh_san_xuat`
  ADD CONSTRAINT `fk_ct_lenh_lenh` FOREIGN KEY (`ma_lenh`) REFERENCES `lenh_san_xuat` (`ma_lenh`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ct_lenh_vat_tu` FOREIGN KEY (`ma_vat_tu`) REFERENCES `vat_tu` (`ma_vat_tu`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_phieu_nhap_san_pham`
--
ALTER TABLE `chi_tiet_phieu_nhap_san_pham`
  ADD CONSTRAINT `fk_ct_nhap_sp_phieu` FOREIGN KEY (`ma_phieu_nhap`) REFERENCES `phieu_nhap_kho` (`ma_phieu_nhap`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ct_nhap_sp_san_pham` FOREIGN KEY (`ma_sp`) REFERENCES `san_pham` (`ma_sp`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_phieu_nhap_vat_tu`
--
ALTER TABLE `chi_tiet_phieu_nhap_vat_tu`
  ADD CONSTRAINT `fk_ct_nhap_vt_phieu` FOREIGN KEY (`ma_phieu_nhap`) REFERENCES `phieu_nhap_kho` (`ma_phieu_nhap`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ct_nhap_vt_vat_tu` FOREIGN KEY (`ma_vat_tu`) REFERENCES `vat_tu` (`ma_vat_tu`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_phieu_xuat_san_pham`
--
ALTER TABLE `chi_tiet_phieu_xuat_san_pham`
  ADD CONSTRAINT `fk_ct_xuat_sp_phieu` FOREIGN KEY (`ma_phieu_xuat`) REFERENCES `phieu_xuat_kho` (`ma_phieu_xuat`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ct_xuat_sp_san_pham` FOREIGN KEY (`ma_sp`) REFERENCES `san_pham` (`ma_sp`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_phieu_xuat_vat_tu`
--
ALTER TABLE `chi_tiet_phieu_xuat_vat_tu`
  ADD CONSTRAINT `fk_ct_xuat_vt_phieu` FOREIGN KEY (`ma_phieu_xuat`) REFERENCES `phieu_xuat_kho` (`ma_phieu_xuat`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ct_xuat_vt_vat_tu` FOREIGN KEY (`ma_vat_tu`) REFERENCES `vat_tu` (`ma_vat_tu`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_phieu_yeu_cau_san_xuat`
--
ALTER TABLE `chi_tiet_phieu_yeu_cau_san_xuat`
  ADD CONSTRAINT `fk_ct_yeu_cau_phieu` FOREIGN KEY (`ma_yeu_cau`) REFERENCES `phieu_yeu_cau_san_xuat` (`ma_yeu_cau`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ct_yeu_cau_san_pham` FOREIGN KEY (`ma_sp`) REFERENCES `san_pham` (`ma_sp`) ON UPDATE CASCADE;

--
-- Constraints for table `ke_hoach_san_xuat`
--
ALTER TABLE `ke_hoach_san_xuat`
  ADD CONSTRAINT `fk_kh_nguoi_lap` FOREIGN KEY (`nguoi_lap`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_kh_nguoi_xu_ly` FOREIGN KEY (`nguoi_xu_ly`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_kh_yeu_cau` FOREIGN KEY (`ma_yeu_cau`) REFERENCES `phieu_yeu_cau_san_xuat` (`ma_yeu_cau`) ON UPDATE CASCADE;

--
-- Constraints for table `kho`
--
ALTER TABLE `kho`
  ADD CONSTRAINT `fk_kho_loai` FOREIGN KEY (`ma_loai_kho`) REFERENCES `loai_kho` (`ma_loai_kho`) ON UPDATE CASCADE;

--
-- Constraints for table `lenh_san_xuat`
--
ALTER TABLE `lenh_san_xuat`
  ADD CONSTRAINT `fk_lenh_bom` FOREIGN KEY (`ma_bom`) REFERENCES `bom` (`ma_bom`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_lenh_nguoi_dung` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_lenh_yeu_cau` FOREIGN KEY (`ma_yeu_cau`) REFERENCES `phieu_yeu_cau_san_xuat` (`ma_yeu_cau`) ON UPDATE CASCADE;

--
-- Constraints for table `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  ADD CONSTRAINT `fk_nguoi_dung_vai_tro` FOREIGN KEY (`ma_vai_tro`) REFERENCES `vai_tro` (`ma_vai_tro`) ON UPDATE CASCADE;

--
-- Constraints for table `phan_quyen`
--
ALTER TABLE `phan_quyen`
  ADD CONSTRAINT `fk_phan_quyen_chuc_nang` FOREIGN KEY (`ma_cn`) REFERENCES `chuc_nang` (`ma_cn`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_phan_quyen_vai_tro` FOREIGN KEY (`ma_vai_tro`) REFERENCES `vai_tro` (`ma_vai_tro`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `phieu_nhap_kho`
--
ALTER TABLE `phieu_nhap_kho`
  ADD CONSTRAINT `fk_phieu_nhap_kho` FOREIGN KEY (`ma_kho`) REFERENCES `kho` (`ma_kho`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_phieu_nhap_lenh` FOREIGN KEY (`ma_lenh`) REFERENCES `lenh_san_xuat` (`ma_lenh`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_phieu_nhap_nguoi_duyet` FOREIGN KEY (`nguoi_duyet_phieu`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_phieu_nhap_nguoi_lap` FOREIGN KEY (`nguoi_lap_phieu`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON UPDATE CASCADE;

--
-- Constraints for table `phieu_xuat_kho`
--
ALTER TABLE `phieu_xuat_kho`
  ADD CONSTRAINT `fk_phieu_xuat_kho` FOREIGN KEY (`ma_kho`) REFERENCES `kho` (`ma_kho`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_phieu_xuat_lenh` FOREIGN KEY (`ma_lenh`) REFERENCES `lenh_san_xuat` (`ma_lenh`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_phieu_xuat_nguoi_duyet` FOREIGN KEY (`nguoi_duyet_phieu`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_phieu_xuat_nguoi_lap` FOREIGN KEY (`nguoi_lap_phieu`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON UPDATE CASCADE;

--
-- Constraints for table `phieu_yeu_cau_san_xuat`
--
ALTER TABLE `phieu_yeu_cau_san_xuat`
  ADD CONSTRAINT `fk_yeu_cau_nguoi_duyet` FOREIGN KEY (`nguoi_duyet_phieu`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_yeu_cau_nguoi_lap` FOREIGN KEY (`nguoi_lap_phieu`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON UPDATE CASCADE;

--
-- Constraints for table `san_pham`
--
ALTER TABLE `san_pham`
  ADD CONSTRAINT `fk_san_pham_loai` FOREIGN KEY (`ma_loai_sp`) REFERENCES `loai_san_pham` (`ma_loai_sp`) ON UPDATE CASCADE;

--
-- Constraints for table `tien_do_san_xuat`
--
ALTER TABLE `tien_do_san_xuat`
  ADD CONSTRAINT `fk_tien_do_lenh` FOREIGN KEY (`ma_lenh`) REFERENCES `lenh_san_xuat` (`ma_lenh`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tien_do_nguoi_dung` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON UPDATE CASCADE;

--
-- Constraints for table `ton_kho_san_pham`
--
ALTER TABLE `ton_kho_san_pham`
  ADD CONSTRAINT `fk_ton_sp_kho` FOREIGN KEY (`ma_kho`) REFERENCES `kho` (`ma_kho`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ton_sp_san_pham` FOREIGN KEY (`ma_sp`) REFERENCES `san_pham` (`ma_sp`) ON UPDATE CASCADE;

--
-- Constraints for table `ton_kho_vat_tu`
--
ALTER TABLE `ton_kho_vat_tu`
  ADD CONSTRAINT `fk_ton_vt_kho` FOREIGN KEY (`ma_kho`) REFERENCES `kho` (`ma_kho`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ton_vt_vat_tu` FOREIGN KEY (`ma_vat_tu`) REFERENCES `vat_tu` (`ma_vat_tu`) ON UPDATE CASCADE;

--
-- Constraints for table `vat_tu`
--
ALTER TABLE `vat_tu`
  ADD CONSTRAINT `fk_vat_tu_loai` FOREIGN KEY (`ma_loai_vt`) REFERENCES `loai_vat_tu` (`ma_loai_vt`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
