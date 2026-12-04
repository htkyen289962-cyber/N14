-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 16, 2026 at 02:43 PM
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
  `ly_do_tu_choi` text DEFAULT NULL,
  `trang_thai` varchar(30) NOT NULL DEFAULT 'Chưa duyệt',
  `nguoi_lap_bom` varchar(20) NOT NULL,
  `nguoi_duyet_bom` varchar(20) DEFAULT NULL,
  `ma_sp` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bom`
--

INSERT INTO `bom` (`ma_bom`, `version`, `ngay_tao`, `ngay_het_hieu_luc`, `ghi_chu`, `trang_thai`, `nguoi_lap_bom`, `nguoi_duyet_bom`, `ma_sp`) VALUES
('BOM001', '1.0', '2026-10-01', '2027-10-01', 'Định mức tiêu chuẩn cho một bàn làm việc.', 'Đã duyệt', 'ND003', 'ND002', 'SP001'),
('BOM002', '1.0', '2026-10-01', '2027-10-01', 'Định mức tiêu chuẩn cho một tủ hồ sơ.', 'Đã duyệt', 'ND003', 'ND002', 'SP002'),
('BOM003', '1.0', '2026-10-10', '2027-10-10', 'Định mức ghế xoay', 'Đã duyệt', 'ND003', 'ND002', 'SP003'),
('BOM004', '1.0', '2026-10-12', '2027-10-12', 'Định mức kệ sách', 'Đã duyệt', 'ND003', 'ND002', 'SP004'),
('BOM005', '1.0', '2026-10-05', '2027-10-05', 'Định mức tiêu chuẩn cho một ghế xoay văn phòng.', 'Đã duyệt', 'ND003', 'ND002', 'SP005'),
('BOM006', '1.0', '2026-10-05', '2027-10-05', 'Định mức tiêu chuẩn cho một ghế họp.', 'Đã duyệt', 'ND003', 'ND002', 'SP006'),
('BOM007', '1.0', '2026-10-10', '2027-10-10', 'Định mức tiêu chuẩn cho một kệ sách.', 'Đã duyệt', 'ND003', 'ND002', 'SP007'),
('BOM008', '1.0', '2026-10-12', '2027-10-12', 'Định mức tiêu chuẩn cho một bàn họp.', 'Đã duyệt', 'ND003', 'ND002', 'SP008'),
('BOM009', '1.0', '2026-10-20', '2027-10-20', 'Định mức tiêu chuẩn cho một giường ngủ.', 'Đã duyệt', 'ND003', 'ND002', 'SP009'),
('BOM010', '1.0', '2026-11-05', NULL, 'Định mức tủ locker 6 ngăn, đang chờ Quản đốc duyệt.', 'Chưa duyệt', 'ND003', NULL, 'SP010'),
('BOM011', '1.0', '2026-11-06', NULL, 'Bị từ chối: thiếu định mức vật tư hoàn thiện (nẹp cạnh, keo dán). Cần bổ sung và lập lại.', 'Từ chối', 'ND003', 'ND002', 'SP011'),
('BOM012', '2.0', '2026-11-10', NULL, 'Phiên bản cải tiến bàn làm việc: đổi sang MDF 25 mm, thêm chân bàn sắt. Chờ duyệt.', 'Chưa duyệt', 'ND003', NULL, 'SP001'),
('BOM013', '0.9', '2026-08-01', '2026-09-30', 'Bản thử nghiệm ghế xoay, đã hết hiệu lực.', 'Hết hiệu lực', 'ND003', 'ND002', 'SP005');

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
(0.500, 'VTU001', 'BOM003'),
(1.500, 'VTU001', 'BOM004'),
(3.000, 'VTU001', 'BOM010'),
(2.000, 'VTU001', 'BOM011'),
(20.000, 'VTU002', 'BOM001'),
(30.000, 'VTU002', 'BOM002'),
(10.000, 'VTU002', 'BOM003'),
(15.000, 'VTU002', 'BOM004'),
(12.000, 'VTU002', 'BOM005'),
(16.000, 'VTU002', 'BOM006'),
(40.000, 'VTU002', 'BOM007'),
(32.000, 'VTU002', 'BOM008'),
(50.000, 'VTU002', 'BOM009'),
(40.000, 'VTU002', 'BOM010'),
(20.000, 'VTU002', 'BOM012'),
(6.000, 'VTU003', 'BOM002'),
(12.000, 'VTU003', 'BOM010'),
(0.500, 'VTU004', 'BOM001'),
(0.800, 'VTU004', 'BOM002'),
(0.300, 'VTU004', 'BOM004'),
(0.100, 'VTU004', 'BOM005'),
(0.150, 'VTU004', 'BOM006'),
(0.400, 'VTU004', 'BOM007'),
(0.800, 'VTU004', 'BOM008'),
(0.500, 'VTU004', 'BOM009'),
(0.500, 'VTU004', 'BOM012'),
(2.000, 'VTU005', 'BOM001'),
(3.000, 'VTU005', 'BOM002'),
(3.000, 'VTU005', 'BOM008'),
(3.000, 'VTU005', 'BOM010'),
(4.000, 'VTU005', 'BOM011'),
(2.000, 'VTU005', 'BOM012'),
(8.000, 'VTU006', 'BOM001'),
(12.000, 'VTU006', 'BOM002'),
(2.000, 'VTU006', 'BOM003'),
(4.000, 'VTU006', 'BOM004'),
(10.000, 'VTU006', 'BOM007'),
(18.000, 'VTU006', 'BOM008'),
(15.000, 'VTU006', 'BOM010'),
(8.000, 'VTU006', 'BOM012'),
(2.000, 'VTU007', 'BOM007'),
(4.000, 'VTU007', 'BOM008'),
(1.000, 'VTU007', 'BOM012'),
(0.300, 'VTU008', 'BOM005'),
(2.000, 'VTU008', 'BOM009'),
(0.400, 'VTU009', 'BOM006'),
(6.000, 'VTU009', 'BOM009'),
(5.000, 'VTU009', 'BOM011'),
(3.000, 'VTU010', 'BOM011'),
(6.000, 'VTU011', 'BOM010'),
(3.000, 'VTU011', 'BOM011'),
(16.000, 'VTU012', 'BOM007'),
(24.000, 'VTU012', 'BOM009'),
(1.000, 'VTU013', 'BOM008'),
(1.000, 'VTU013', 'BOM012'),
(6.000, 'VTU014', 'BOM010'),
(1.000, 'VTU014', 'BOM011'),
(5.000, 'VTU015', 'BOM005'),
(5.000, 'VTU015', 'BOM013'),
(1.000, 'VTU016', 'BOM005'),
(1.000, 'VTU016', 'BOM013'),
(0.500, 'VTU017', 'BOM005'),
(0.250, 'VTU017', 'BOM006'),
(0.600, 'VTU017', 'BOM013'),
(1.500, 'VTU018', 'BOM005'),
(1.000, 'VTU018', 'BOM006'),
(1.500, 'VTU018', 'BOM013'),
(0.300, 'VTU019', 'BOM006'),
(0.800, 'VTU019', 'BOM007'),
(2.000, 'VTU019', 'BOM009'),
(2.000, 'VTU019', 'BOM011'),
(20.000, 'VTU020', 'BOM009'),
(4.000, 'VTU020', 'BOM012'),
(1.000, 'VTU021', 'BOM007'),
(2.000, 'VTU021', 'BOM008'),
(0.500, 'VTU022', 'BOM008');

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
('KHSX001', 'SP001', 'BOM001', 20.000),
('KHSX002', 'SP003', 'BOM003', 50.000),
('KHSX003', 'SP004', 'BOM004', 50.000),
('KHSX004', 'SP001', 'BOM001', 30.000),
('KHSX004', 'SP002', 'BOM002', 15.000),
('KHSX005', 'SP001', 'BOM001', 10.000),
('KHSX006', 'SP002', 'BOM002', 10.000),
('KHSX007', 'SP005', 'BOM005', 30.000),
('KHSX007', 'SP006', 'BOM006', 40.000),
('KHSX008', 'SP007', 'BOM007', 25.000),
('KHSX009', 'SP008', 'BOM008', 8.000),
('KHSX010', 'SP009', 'BOM009', 12.000),
('KHSX011', 'SP006', 'BOM006', 20.000),
('KHSX012', 'SP002', 'BOM002', 12.000),
('KHSX013', 'SP005', 'BOM005', 10.000),
('KHSX014', 'SP007', 'BOM007', 60.000);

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
(120.000, 'Định mức cho 10 tủ.', 'LSX002', 'VTU006'),
(360.000, 'Định mức cho 30 cái.', 'LSX003', 'VTU002'),
(3.000, 'Định mức cho 30 cái.', 'LSX003', 'VTU004'),
(9.000, 'Định mức cho 30 cái.', 'LSX003', 'VTU008'),
(150.000, 'Định mức cho 30 cái.', 'LSX003', 'VTU015'),
(30.000, 'Định mức cho 30 cái.', 'LSX003', 'VTU016'),
(15.000, 'Định mức cho 30 cái.', 'LSX003', 'VTU017'),
(45.000, 'Định mức cho 30 cái.', 'LSX003', 'VTU018'),
(640.000, 'Định mức cho 40 cái.', 'LSX004', 'VTU002'),
(6.000, 'Định mức cho 40 cái.', 'LSX004', 'VTU004'),
(16.000, 'Định mức cho 40 cái.', 'LSX004', 'VTU009'),
(10.000, 'Định mức cho 40 cái.', 'LSX004', 'VTU017'),
(40.000, 'Định mức cho 40 cái.', 'LSX004', 'VTU018'),
(12.000, 'Định mức cho 40 cái.', 'LSX004', 'VTU019'),
(1000.000, 'Định mức cho 25 cái.', 'LSX005', 'VTU002'),
(10.000, 'Định mức cho 25 cái.', 'LSX005', 'VTU004'),
(250.000, 'Định mức cho 25 cái.', 'LSX005', 'VTU006'),
(50.000, 'Định mức cho 25 cái.', 'LSX005', 'VTU007'),
(400.000, 'Định mức cho 25 cái.', 'LSX005', 'VTU012'),
(20.000, 'Định mức cho 25 cái.', 'LSX005', 'VTU019'),
(25.000, 'Định mức cho 25 cái.', 'LSX005', 'VTU021'),
(256.000, 'Định mức cho 8 cái.', 'LSX006', 'VTU002'),
(6.400, 'Định mức cho 8 cái.', 'LSX006', 'VTU004'),
(24.000, 'Định mức cho 8 cái.', 'LSX006', 'VTU005'),
(144.000, 'Định mức cho 8 cái.', 'LSX006', 'VTU006'),
(32.000, 'Định mức cho 8 cái.', 'LSX006', 'VTU007'),
(8.000, 'Định mức cho 8 cái.', 'LSX006', 'VTU013'),
(16.000, 'Định mức cho 8 cái.', 'LSX006', 'VTU021'),
(4.000, 'Định mức cho 8 cái.', 'LSX006', 'VTU022'),
(320.000, 'Định mức cho 20 cái.', 'LSX007', 'VTU002'),
(3.000, 'Định mức cho 20 cái.', 'LSX007', 'VTU004'),
(8.000, 'Định mức cho 20 cái.', 'LSX007', 'VTU009'),
(5.000, 'Định mức cho 20 cái.', 'LSX007', 'VTU017'),
(20.000, 'Định mức cho 20 cái.', 'LSX007', 'VTU018'),
(6.000, 'Định mức cho 20 cái.', 'LSX007', 'VTU019'),
(24.000, 'Định mức cho 12 cái.', 'LSX008', 'VTU001'),
(360.000, 'Định mức cho 12 cái.', 'LSX008', 'VTU002'),
(72.000, 'Định mức cho 12 cái.', 'LSX008', 'VTU003'),
(9.600, 'Định mức cho 12 cái.', 'LSX008', 'VTU004'),
(36.000, 'Định mức cho 12 cái.', 'LSX008', 'VTU005'),
(144.000, 'Định mức cho 12 cái.', 'LSX008', 'VTU006'),
(10.000, 'Định mức cho 5 cái.', 'LSX009', 'VTU001'),
(150.000, 'Định mức cho 5 cái.', 'LSX009', 'VTU002'),
(30.000, 'Định mức cho 5 cái.', 'LSX009', 'VTU003'),
(4.000, 'Định mức cho 5 cái.', 'LSX009', 'VTU004'),
(15.000, 'Định mức cho 5 cái.', 'LSX009', 'VTU005'),
(60.000, 'Định mức cho 5 cái.', 'LSX009', 'VTU006');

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
(3.000, 'Nhập 3 bàn đã hoàn tất kiểm tra.', 'SP001', 'PN002'),
(12.000, 'Nhập 12 tủ hồ sơ đã hoàn tất kiểm tra.', 'SP002', 'PN008'),
(8.000, 'Nhập 8 ghế họp đã hoàn tất kiểm tra.', 'SP006', 'PN009'),
(4.000, 'Nhập 4 ghế họp đã hoàn tất kiểm tra.', 'SP006', 'PN010'),
(10.000, 'Nhập 10 ghế xoay đã hoàn tất kiểm tra.', 'SP005', 'PN011'),
(6.000, 'Nhập 6 ghế xoay đã hoàn tất kiểm tra.', 'SP005', 'PN012'),
(5.000, 'Nhập 5 kệ sách đã hoàn tất kiểm tra.', 'SP007', 'PN013'),
(15.000, 'Nhập 15 ghế họp đã hoàn tất kiểm tra.', 'SP006', 'PN014'),
(10.000, 'Nhập 10 bàn làm việc đã hoàn tất kiểm tra.', 'SP001', 'PN015'),
(15.000, 'Nhập 15 ghế họp đã hoàn tất kiểm tra.', 'SP006', 'PN016');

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
(500.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU006', 'PN001'),
(3000.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU002', 'PN003'),
(50.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU004', 'PN003'),
(500.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU006', 'PN003'),
(60.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU007', 'PN003'),
(20.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU008', 'PN003'),
(40.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU009', 'PN003'),
(40.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU010', 'PN004'),
(100.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU011', 'PN004'),
(600.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU012', 'PN004'),
(5.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU013', 'PN004'),
(50.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU014', 'PN004'),
(200.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU015', 'PN004'),
(40.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU016', 'PN004'),
(35.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU017', 'PN004'),
(120.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU018', 'PN004'),
(60.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU019', 'PN004'),
(200.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU020', 'PN004'),
(100.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU021', 'PN004'),
(20.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU022', 'PN004'),
(100.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU001', 'PN005'),
(20.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU005', 'PN005'),
(200.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU003', 'PN006'),
(60.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU005', 'PN006'),
(100.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU007', 'PN006'),
(40.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU013', 'PN006'),
(500.000, 'Nhập kho theo phiếu mua vật tư.', 'VTU009', 'PN007');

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
(1.000, 'Phiếu chờ duyệt, chưa trừ tồn kho.', 'SP001', 'PX002'),
(8.000, 'Bàn giao 8 ghế xoay.', 'SP005', 'PX012'),
(8.000, 'Bàn giao 8 tủ hồ sơ.', 'SP002', 'PX013'),
(5.000, 'Bàn giao 5 ghế họp.', 'SP006', 'PX014'),
(5.000, 'Phiếu chờ duyệt, chưa trừ tồn kho.', 'SP001', 'PX015'),
(3.000, 'Phiếu chờ duyệt, chưa trừ tồn kho.', 'SP007', 'PX016'),
(10.000, 'Bàn giao 10 ghế họp.', 'SP006', 'PX017');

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
(160.000, 160.000, 'Cấp nẹp cạnh theo định mức.', 'PX001', 'VTU006'),
(320.000, 320.000, 'Cấp vật tư theo định mức.', 'PX003', 'VTU002'),
(3.000, 3.000, 'Cấp vật tư theo định mức.', 'PX003', 'VTU004'),
(8.000, 8.000, 'Cấp vật tư theo định mức.', 'PX003', 'VTU009'),
(5.000, 5.000, 'Cấp vật tư theo định mức.', 'PX003', 'VTU017'),
(20.000, 15.000, 'Kho chưa đủ vải, cấp trước 15 mét, cấp bổ sung sau (PX008).', 'PX003', 'VTU018'),
(6.000, 6.000, 'Cấp vật tư theo định mức.', 'PX003', 'VTU019'),
(24.000, 24.000, 'Cấp vật tư theo định mức.', 'PX004', 'VTU001'),
(360.000, 360.000, 'Cấp vật tư theo định mức.', 'PX004', 'VTU002'),
(72.000, 72.000, 'Cấp vật tư theo định mức.', 'PX004', 'VTU003'),
(9.600, 9.600, 'Cấp vật tư theo định mức.', 'PX004', 'VTU004'),
(36.000, 36.000, 'Cấp vật tư theo định mức.', 'PX004', 'VTU005'),
(144.000, 144.000, 'Cấp vật tư theo định mức.', 'PX004', 'VTU006'),
(360.000, 360.000, 'Cấp vật tư theo định mức.', 'PX005', 'VTU002'),
(3.000, 3.000, 'Cấp vật tư theo định mức.', 'PX005', 'VTU004'),
(9.000, 9.000, 'Cấp vật tư theo định mức.', 'PX005', 'VTU008'),
(150.000, 150.000, 'Cấp vật tư theo định mức.', 'PX005', 'VTU015'),
(30.000, 30.000, 'Cấp vật tư theo định mức.', 'PX005', 'VTU016'),
(15.000, 15.000, 'Cấp vật tư theo định mức.', 'PX005', 'VTU017'),
(45.000, 45.000, 'Cấp vật tư theo định mức.', 'PX005', 'VTU018'),
(1000.000, 1000.000, 'Cấp vật tư theo định mức.', 'PX006', 'VTU002'),
(10.000, 10.000, 'Cấp vật tư theo định mức.', 'PX006', 'VTU004'),
(250.000, 250.000, 'Cấp vật tư theo định mức.', 'PX006', 'VTU006'),
(50.000, 50.000, 'Cấp vật tư theo định mức.', 'PX006', 'VTU007'),
(400.000, 400.000, 'Cấp vật tư theo định mức.', 'PX006', 'VTU012'),
(20.000, 20.000, 'Cấp vật tư theo định mức.', 'PX006', 'VTU019'),
(25.000, 25.000, 'Cấp vật tư theo định mức.', 'PX006', 'VTU021'),
(640.000, 640.000, 'Cấp vật tư theo định mức.', 'PX007', 'VTU002'),
(6.000, 6.000, 'Cấp vật tư theo định mức.', 'PX007', 'VTU004'),
(16.000, 16.000, 'Cấp vật tư theo định mức.', 'PX007', 'VTU009'),
(10.000, 10.000, 'Cấp vật tư theo định mức.', 'PX007', 'VTU017'),
(40.000, 40.000, 'Cấp vật tư theo định mức.', 'PX007', 'VTU018'),
(12.000, 12.000, 'Cấp vật tư theo định mức.', 'PX007', 'VTU019'),
(5.000, 5.000, 'Cấp bổ sung 5 mét vải cho LSX007.', 'PX008', 'VTU018'),
(256.000, NULL, 'Chờ duyệt, chưa trừ tồn kho.', 'PX009', 'VTU002'),
(6.400, NULL, 'Chờ duyệt, chưa trừ tồn kho.', 'PX009', 'VTU004'),
(24.000, NULL, 'Chờ duyệt, chưa trừ tồn kho.', 'PX009', 'VTU005'),
(144.000, NULL, 'Chờ duyệt, chưa trừ tồn kho.', 'PX009', 'VTU006'),
(32.000, NULL, 'Chờ duyệt, chưa trừ tồn kho.', 'PX009', 'VTU007'),
(8.000, NULL, 'Chờ duyệt, chưa trừ tồn kho.', 'PX009', 'VTU013'),
(16.000, NULL, 'Chờ duyệt, chưa trừ tồn kho.', 'PX009', 'VTU021'),
(4.000, NULL, 'Chờ duyệt, chưa trừ tồn kho.', 'PX009', 'VTU022'),
(20.000, NULL, 'Chờ duyệt, chưa trừ tồn kho.', 'PX010', 'VTU001'),
(300.000, NULL, 'Chờ duyệt, chưa trừ tồn kho.', 'PX010', 'VTU002'),
(60.000, NULL, 'Chờ duyệt, chưa trừ tồn kho.', 'PX010', 'VTU003'),
(8.000, NULL, 'Chờ duyệt, chưa trừ tồn kho.', 'PX010', 'VTU004'),
(30.000, NULL, 'Chờ duyệt, chưa trừ tồn kho.', 'PX010', 'VTU005'),
(120.000, NULL, 'Chờ duyệt, chưa trừ tồn kho.', 'PX010', 'VTU006'),
(100.000, NULL, 'Ngoài định mức, bị từ chối.', 'PX011', 'VTU012');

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
(10.000, 'Kiểm tra bề mặt và cạnh tủ trước khi nhập kho.', 'YC002', 'SP002'),
(50.000, 'Kiểm tra kỹ bánh xe', 'YC003', 'SP003'),
(100.000, 'Giao hàng thành 2 đợt', 'YC004', 'SP004'),
(30.000, 'Bàn giám đốc', 'YC005', 'SP001'),
(15.000, 'Tủ cá nhân', 'YC005', 'SP002'),
(30.000, 'Ghế xoay, kiểm tra bánh xe và piston trước khi nhập kho.', 'YC006', 'SP005'),
(40.000, 'Ghế họp, vải bọc màu xám.', 'YC006', 'SP006'),
(25.000, 'Kiểm tra độ phẳng của ván.', 'YC007', 'SP007'),
(8.000, 'Bàn họp 8 chỗ.', 'YC008', 'SP008'),
(12.000, 'Giường 1m6.', 'YC009', 'SP009'),
(15.000, 'Cần BOM tủ locker được duyệt trước khi lập kế hoạch.', 'YC010', 'SP010'),
(50.000, 'Giao theo 2 đợt.', 'YC011', 'SP001'),
(20.000, 'Giao theo 2 đợt.', 'YC011', 'SP002'),
(5.000, 'Bàn họp 6 chỗ.', 'YC012', 'SP008'),
(3.000, 'Bàn giám đốc gỗ cao su.', 'YC012', 'SP011'),
(40.000, 'Số lượng vượt công suất xưởng.', 'YC013', 'SP009'),
(20.000, 'Ưu tiên cao, giao trước hội nghị.', 'YC014', 'SP006'),
(12.000, 'Kiểm tra bề mặt và cạnh tủ.', 'YC015', 'SP002'),
(60.000, 'Giao theo lô 30 cái.', 'YC016', 'SP007'),
(10.000, 'Ghế xoay có tay vịn.', 'YC017', 'SP005'),
(10.000, 'Giường ngủ.', 'YC018', 'SP009'),
(20.000, 'Tủ locker.', 'YC018', 'SP010');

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
  `trang_thai` varchar(30) NOT NULL DEFAULT 'Chờ duyệt',
  `nguoi_xu_ly` varchar(20) DEFAULT NULL,
  `thoi_gian_xu_ly` datetime DEFAULT NULL,
  `ly_do_tu_choi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ke_hoach_san_xuat`
--

INSERT INTO `ke_hoach_san_xuat` (`ma_ke_hoach`, `ma_yeu_cau`, `nguoi_lap`, `ngay_lap`, `thoi_gian_du_kien`, `ghi_chu`, `trang_thai`, `nguoi_xu_ly`, `thoi_gian_xu_ly`, `ly_do_tu_choi`) VALUES
('KHSX001', 'YC001', 'ND003', '2026-10-15 08:30:00', '2026-10-18', 'Kế hoạch sản xuất đợt 1', 'Chờ duyệt', NULL, NULL, NULL),
('KHSX002', 'YC003', 'ND003', '2026-10-16 09:00:00', '2026-10-25', 'Kế hoạch cho ghế xoay dự án', 'Chờ duyệt', NULL, NULL, NULL),
('KHSX003', 'YC004', 'ND003', '2026-10-19 14:30:00', '2026-11-01', 'Kế hoạch kệ sách thư viện đợt 1 (50 cái)', 'Chờ duyệt', NULL, NULL, NULL),
('KHSX004', 'YC005', 'ND003', '2026-10-21 10:15:00', '2026-11-05', 'Kế hoạch làm bàn đợt gấp', 'Chờ duyệt', NULL, NULL, NULL),
('KHSX005', 'YC001', 'ND003', '2026-10-06 08:00:00', '2026-10-10', 'Kế hoạch bàn đợt 1', 'Đã duyệt', 'ND002', '2026-10-07 09:00:00', NULL),
('KHSX006', 'YC002', 'ND003', '2026-10-11 11:00:00', '2026-10-15', 'Kế hoạch tủ hồ sơ', 'Từ chối', 'ND002', '2026-10-12 10:00:00', 'Vật tư Tấm MDF trong kho không đủ, yêu cầu cập nhật lại số lượng dự kiến hoặc chờ phiếu nhập kho mới.'),
('KHSX007', 'YC006', 'ND003', '2026-10-16 09:00:00', '2026-11-18', 'Kế hoạch sản xuất ghế xoay và ghế họp.', 'Đã duyệt', 'ND002', '2026-10-17 08:30:00', NULL),
('KHSX008', 'YC007', 'ND003', '2026-10-20 14:00:00', '2026-11-22', 'Kế hoạch sản xuất kệ sách.', 'Đã duyệt', 'ND002', '2026-10-21 09:15:00', NULL),
('KHSX009', 'YC008', 'ND003', '2026-10-24 10:00:00', '2026-11-28', 'Kế hoạch sản xuất bàn họp.', 'Đã duyệt', 'ND002', '2026-10-25 08:45:00', NULL),
('KHSX010', 'YC009', 'ND003', '2026-10-30 15:30:00', '2026-12-03', 'Kế hoạch sản xuất giường ngủ, chờ duyệt.', 'Chờ duyệt', NULL, NULL, NULL),
('KHSX011', 'YC014', 'ND003', '2026-10-15 08:00:00', '2026-11-08', 'Kế hoạch gấp cho đơn ghế họp hội nghị.', 'Đã duyệt', 'ND002', '2026-10-15 10:30:00', NULL),
('KHSX012', 'YC015', 'ND003', '2026-10-07 09:30:00', '2026-10-28', 'Kế hoạch sản xuất tủ hồ sơ đợt 2.', 'Đã duyệt', 'ND002', '2026-10-08 08:00:00', NULL),
('KHSX013', 'YC017', 'ND003', '2026-11-03 11:00:00', '2026-12-05', 'Kế hoạch ghế xoay bổ sung.', 'Từ chối', 'ND002', '2026-11-04 09:00:00', 'Thời gian dự kiến vượt ngày cần hoàn thành; chưa tính đến tồn kho piston và bánh xe. Lập lại kế hoạch.'),
('KHSX014', 'YC016', 'ND003', '2026-11-12 10:20:00', '2026-12-15', 'Kế hoạch kệ sách bổ sung, chờ duyệt.', 'Chờ duyệt', NULL, NULL, NULL);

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
('KHO002', 'Kho thành phẩm B', 'Nhà xưởng 1 - Khu thành phẩm', 'Hoat dong', 'LK02'),
('KHO003', 'Kho nguyên vật liệu C', 'Nhà xưởng 2 - Khu vật tư', 'Hoat dong', 'LK01'),
('KHO004', 'Kho thành phẩm D', 'Nhà xưởng 2 - Khu thành phẩm', 'Hoat dong', 'LK02'),
('KHO005', 'Kho bán thành phẩm E', 'Nhà xưởng 2 - Khu lắp ráp', 'Ngung hoat dong', 'LK03'),
('KHO006', 'Kho hàng lỗi F', 'Nhà xưởng 1 - Khu kiểm tra chất lượng', 'Hoat dong', 'LK04');

-- --------------------------------------------------------

--
-- Table structure for table `lenh_san_xuat`
--

CREATE TABLE `lenh_san_xuat` (
  `ma_lenh` varchar(20) NOT NULL,
  `so_luong_xuat` decimal(15,3) NOT NULL,
  `ngay_bat_dau` date DEFAULT NULL,
  `han_hoan_thanh` date DEFAULT NULL,
  `trang_thai` varchar(30) NOT NULL DEFAULT 'Chờ thực hiện',
  `ly_do_tu_choi` text DEFAULT NULL,
  `ngay_tao` datetime NOT NULL DEFAULT current_timestamp(),
  `ma_bom` varchar(20) NOT NULL,
  `ma_nguoi_dung` varchar(20) NOT NULL,
  `ma_yeu_cau` varchar(20) NOT NULL,
  `ma_ke_hoach` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lenh_san_xuat`
--

INSERT INTO `lenh_san_xuat` (`ma_lenh`, `so_luong_xuat`, `ngay_bat_dau`, `han_hoan_thanh`, `trang_thai`, `ngay_tao`, `ma_bom`, `ma_nguoi_dung`, `ma_yeu_cau`, `ma_ke_hoach`) VALUES
('LSX001', 20.000, '2026-10-20', '2026-11-05', 'Đang thực hiện', '2026-10-18 09:00:00', 'BOM001', 'ND002', 'YC001', NULL),
('LSX002', 10.000, '2026-10-22', '2026-11-12', 'Chờ thực hiện', '2026-10-19 10:30:00', 'BOM002', 'ND002', 'YC002', NULL),
('LSX003', 30.000, '2026-10-26', '2026-11-18', 'Đang thực hiện', '2026-10-19 11:00:00', 'BOM005', 'ND002', 'YC006', NULL),
('LSX004', 40.000, '2026-10-28', '2026-11-18', 'Đang thực hiện', '2026-10-19 11:30:00', 'BOM006', 'ND002', 'YC006', NULL),
('LSX005', 25.000, '2026-10-27', '2026-11-25', 'Đang thực hiện', '2026-10-22 08:30:00', 'BOM007', 'ND002', 'YC007', NULL),
('LSX006', 8.000, '2026-11-02', '2026-11-28', 'Chờ thực hiện', '2026-10-26 09:00:00', 'BOM008', 'ND002', 'YC008', NULL),
('LSX007', 20.000, '2026-10-21', '2026-11-10', 'Đang thực hiện', '2026-10-16 10:00:00', 'BOM006', 'ND002', 'YC014', NULL),
('LSX008', 12.000, '2026-10-21', '2026-10-30', 'Hoàn thành', '2026-10-08 09:00:00', 'BOM002', 'ND002', 'YC015', NULL),
('LSX009', 5.000, '2026-10-21', '2026-10-30', 'Hủy', '2026-10-08 09:30:00', 'BOM002', 'ND002', 'YC015', NULL);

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
('LK02', 'Kho thành phẩm', 'Lưu trữ sản phẩm đã hoàn thành.'),
('LK03', 'Kho bán thành phẩm', 'Lưu trữ bán thành phẩm giữa các công đoạn.'),
('LK04', 'Kho hàng lỗi', 'Lưu trữ sản phẩm lỗi chờ xử lý.');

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
('LSP02', 'Tủ'),
('LSP03', 'Ghế'),
('LSP04', 'Kệ'),
('LSP05', 'Giường');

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
('LVT03', 'Vật tư hoàn thiện'),
('LVT04', 'Gỗ tự nhiên'),
('LVT05', 'Vải và mút đệm'),
('LVT06', 'Bao bì đóng gói');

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
('CN06', 'VT01', 0, 1, 1, 0),
('CN06', 'VT02', 0, 1, 1, 0),
('CN06', 'VT03', 1, 1, 1, 0),
('CN06', 'VT04', 0, 1, 0, 0),
('CN07', 'VT01', 0, 1, 1, 0),
('CN07', 'VT02', 0, 1, 1, 0),
('CN07', 'VT03', 1, 1, 1, 0),
('CN07', 'VT04', 0, 1, 0, 0),
('CN08', 'VT01', 0, 1, 1, 0),
('CN08', 'VT02', 0, 1, 1, 0),
('CN08', 'VT03', 1, 1, 1, 0),
('CN08', 'VT04', 0, 1, 0, 0),
('CN09', 'VT01', 0, 1, 1, 0),
('CN09', 'VT02', 0, 1, 1, 0),
('CN09', 'VT03', 0, 1, 0, 0),
('CN09', 'VT04', 0, 1, 0, 0),
('CN10', 'VT01', 0, 1, 0, 0),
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
  `ly_do_tu_choi` text DEFAULT NULL,
  `trang_thai` varchar(30) NOT NULL DEFAULT 'Chờ duyệt',
  `ma_lenh` varchar(20) DEFAULT NULL,
  `ma_kho` varchar(20) NOT NULL,
  `nguoi_lap_phieu` varchar(20) NOT NULL,
  `nguoi_duyet_phieu` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `phieu_nhap_kho`
--

INSERT INTO `phieu_nhap_kho` (`ma_phieu_nhap`, `ngay_lap`, `loai_nhap`, `ly_do_nhap`, `trang_thai`, `ma_lenh`, `ma_kho`, `nguoi_lap_phieu`, `nguoi_duyet_phieu`) VALUES
('PN001', '2026-10-20 08:30:00', 'Nhap mua', 'Nhập vật tư đầu kỳ phục vụ sản xuất.', 'Đã duyệt', 'LSX001', 'KHO001', 'ND003', 'ND002'),
('PN002', '2026-10-24 17:00:00', 'Nhap thanh pham', 'Nhập thành phẩm bàn đã hoàn tất kiểm tra.', 'Đã duyệt', 'LSX001', 'KHO002', 'ND004', 'ND002'),
('PN003', '2026-10-14 08:30:00', 'Nhap mua', 'Nhập MDF, ván ép, gỗ cao su, vít, keo và nẹp cạnh phục vụ các đơn ghế, kệ, bàn họp.', 'Đã duyệt', NULL, 'KHO001', 'ND003', 'ND002'),
('PN004', '2026-10-15 09:00:00', 'Nhap mua', 'Nhập phụ kiện, mút, vải, sơn và bao bì cho các đơn hàng đợt 2.', 'Đã duyệt', NULL, 'KHO001', 'ND003', 'ND002'),
('PN005', '2026-11-03 08:45:00', 'Nhap mua', 'Nhập bổ sung tấm MDF và sơn phủ.', 'Đã duyệt', NULL, 'KHO001', 'ND003', 'ND002'),
('PN006', '2026-11-14 09:00:00', 'Nhap mua', 'Nhập bổ sung bản lề, sơn, MDF 25 và chân bàn sắt cho lệnh LSX002, LSX006. Chờ duyệt.', 'Chờ duyệt', NULL, 'KHO001', 'ND003', NULL),
('PN007', '2026-11-09 10:00:00', 'Nhap mua', 'Nhập gỗ cao su dự phòng. Từ chối: số lượng vượt ngân sách quý, cần lập lại số lượng nhỏ hơn.', 'Từ chối', NULL, 'KHO001', 'ND003', 'ND002'),
('PN008', '2026-10-30 16:30:00', 'Nhap thanh pham', 'Nhập thành phẩm tủ hồ sơ hoàn tất kiểm tra.', 'Đã duyệt', 'LSX008', 'KHO002', 'ND004', 'ND002'),
('PN009', '2026-11-05 16:00:00', 'Nhap thanh pham', 'Nhập đợt 1 ghế họp hoàn tất kiểm tra.', 'Đã duyệt', 'LSX007', 'KHO002', 'ND005', 'ND002'),
('PN010', '2026-11-12 16:20:00', 'Nhap thanh pham', 'Nhập đợt 2 ghế họp, chờ duyệt.', 'Chờ duyệt', 'LSX007', 'KHO002', 'ND005', NULL),
('PN011', '2026-11-10 16:10:00', 'Nhap thanh pham', 'Nhập đợt 1 ghế xoay hoàn tất kiểm tra.', 'Đã duyệt', 'LSX003', 'KHO002', 'ND004', 'ND002'),
('PN012', '2026-11-15 16:40:00', 'Nhap thanh pham', 'Nhập đợt 2 ghế xoay, chờ duyệt.', 'Chờ duyệt', 'LSX003', 'KHO002', 'ND004', NULL),
('PN013', '2026-11-13 16:00:00', 'Nhap thanh pham', 'Nhập đợt 1 kệ sách vào kho D.', 'Đã duyệt', 'LSX005', 'KHO004', 'ND005', 'ND002'),
('PN014', '2026-11-12 16:15:00', 'Nhap thanh pham', 'Nhập đợt 1 ghế họp (LSX004) vào kho D.', 'Đã duyệt', 'LSX004', 'KHO004', 'ND004', 'ND002'),
('PN015', '2026-11-02 16:30:00', 'Nhap thanh pham', 'Nhập đợt 2 bàn làm việc hoàn tất kiểm tra.', 'Đã duyệt', 'LSX001', 'KHO002', 'ND004', 'ND002'),
('PN016', '2026-11-14 16:30:00', 'Nhap thanh pham', 'Nhập đợt 2 ghế họp (LSX004). Từ chối: tổng nhập vượt số lượng đạt đã ghi nhận trong tiến độ.', 'Từ chối', 'LSX004', 'KHO004', 'ND005', 'ND002');

-- --------------------------------------------------------

--
-- Table structure for table `phieu_xuat_kho`
--

CREATE TABLE `phieu_xuat_kho` (
  `ma_phieu_xuat` varchar(20) NOT NULL,
  `ngay_lap` datetime NOT NULL DEFAULT current_timestamp(),
  `loai_xuat` varchar(50) NOT NULL,
  `ly_do_xuat` text DEFAULT NULL,
  `ly_do_tu_choi` text DEFAULT NULL,
  `trang_thai` varchar(30) NOT NULL DEFAULT 'Chờ duyệt',
  `ma_lenh` varchar(20) DEFAULT NULL,
  `ma_kho` varchar(20) NOT NULL,
  `nguoi_lap_phieu` varchar(20) NOT NULL,
  `nguoi_duyet_phieu` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `phieu_xuat_kho`
--

INSERT INTO `phieu_xuat_kho` (`ma_phieu_xuat`, `ngay_lap`, `loai_xuat`, `ly_do_xuat`, `trang_thai`, `ma_lenh`, `ma_kho`, `nguoi_lap_phieu`, `nguoi_duyet_phieu`) VALUES
('PX001', '2026-10-20 09:00:00', 'Xuat san xuat', 'Cấp vật tư cho lệnh sản xuất LSX001.', 'Đã duyệt', 'LSX001', 'KHO001', 'ND003', 'ND002'),
('PX002', '2026-10-25 15:00:00', 'Xuat ban giao', 'Bàn giao một phần thành phẩm cho bộ phận sử dụng.', 'Chờ duyệt', 'LSX001', 'KHO002', 'ND004', NULL),
('PX003', '2026-10-21 10:30:00', 'Xuat san xuat', 'Cấp vật tư cho lệnh sản xuất LSX007.', 'Đã duyệt', 'LSX007', 'KHO001', 'ND003', 'ND002'),
('PX004', '2026-10-21 14:00:00', 'Xuat san xuat', 'Cấp vật tư cho lệnh sản xuất LSX008.', 'Đã duyệt', 'LSX008', 'KHO001', 'ND003', 'ND002'),
('PX005', '2026-10-26 08:30:00', 'Xuat san xuat', 'Cấp vật tư cho lệnh sản xuất LSX003.', 'Đã duyệt', 'LSX003', 'KHO001', 'ND003', 'ND002'),
('PX006', '2026-10-27 08:15:00', 'Xuat san xuat', 'Cấp vật tư cho lệnh sản xuất LSX005.', 'Đã duyệt', 'LSX005', 'KHO001', 'ND003', 'ND002'),
('PX007', '2026-10-28 08:30:00', 'Xuat san xuat', 'Cấp vật tư cho lệnh sản xuất LSX004.', 'Đã duyệt', 'LSX004', 'KHO001', 'ND003', 'ND002'),
('PX008', '2026-10-30 09:00:00', 'Xuat san xuat', 'Cấp bổ sung vải bọc cho lệnh sản xuất LSX007.', 'Đã duyệt', 'LSX007', 'KHO001', 'ND003', 'ND002'),
('PX009', '2026-11-02 08:00:00', 'Xuat san xuat', 'Cấp vật tư cho lệnh sản xuất LSX006. Chờ duyệt (kho chưa đủ MDF 25 và chân bàn sắt).', 'Chờ duyệt', 'LSX006', 'KHO001', 'ND003', NULL),
('PX010', '2026-11-10 09:30:00', 'Xuat san xuat', 'Cấp vật tư cho lệnh sản xuất LSX002. Chờ duyệt (kho chưa đủ bản lề).', 'Chờ duyệt', 'LSX002', 'KHO001', 'ND003', NULL),
('PX011', '2026-11-08 14:00:00', 'Xuat san xuat', 'Cấp thêm ốc cam cho LSX005. Từ chối: không có trong định mức, cần lý do hao hụt.', 'Từ chối', 'LSX005', 'KHO001', 'ND003', 'ND002'),
('PX012', '2026-11-11 15:00:00', 'Xuat ban giao', 'Bàn giao ghế xoay cho bộ phận sử dụng.', 'Đã duyệt', 'LSX003', 'KHO002', 'ND004', 'ND002'),
('PX013', '2026-11-13 15:00:00', 'Xuat ban giao', 'Bàn giao tủ hồ sơ cho bộ phận sử dụng.', 'Đã duyệt', 'LSX008', 'KHO002', 'ND004', 'ND002'),
('PX014', '2026-11-14 15:30:00', 'Xuat ban giao', 'Bàn giao ghế họp cho khách hàng hội nghị.', 'Đã duyệt', 'LSX007', 'KHO002', 'ND004', 'ND002'),
('PX015', '2026-11-15 15:00:00', 'Xuat ban giao', 'Bàn giao một phần bàn làm việc. Chờ duyệt.', 'Chờ duyệt', 'LSX001', 'KHO002', 'ND004', NULL),
('PX016', '2026-11-16 08:20:00', 'Xuat ban giao', 'Bàn giao kệ sách đợt 1. Chờ duyệt.', 'Chờ duyệt', 'LSX005', 'KHO004', 'ND005', NULL),
('PX017', '2026-11-12 17:00:00', 'Xuat ban giao', 'Bàn giao ghế họp từ kho D.', 'Đã duyệt', 'LSX004', 'KHO004', 'ND004', 'ND002');

-- --------------------------------------------------------

--
-- Table structure for table `phieu_yeu_cau_san_xuat`
--

CREATE TABLE `phieu_yeu_cau_san_xuat` (
  `ma_yeu_cau` varchar(20) NOT NULL,
  `ngay_yeu_cau` date NOT NULL,
  `ngay_can_hoan_thanh` date DEFAULT NULL,
  `muc_dich` text DEFAULT NULL,
  `ly_do_tu_choi` text DEFAULT NULL,
  `trang_thai` varchar(30) NOT NULL DEFAULT 'Chờ duyệt',
  `nguoi_lap_phieu` varchar(20) NOT NULL,
  `nguoi_duyet_phieu` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `phieu_yeu_cau_san_xuat`
--

INSERT INTO `phieu_yeu_cau_san_xuat` (`ma_yeu_cau`, `ngay_yeu_cau`, `ngay_can_hoan_thanh`, `muc_dich`, `trang_thai`, `nguoi_lap_phieu`, `nguoi_duyet_phieu`) VALUES
('YC001', '2026-10-05', '2026-11-05', 'Sản xuất theo kế hoạch đơn hàng nội thất văn phòng đợt 1.', 'Đã duyệt', 'ND003', 'ND002'),
('YC002', '2026-10-10', '2026-11-12', 'Bổ sung tủ hồ sơ cho đơn hàng văn phòng.', 'Đã duyệt', 'ND003', 'ND002'),
('YC003', '2026-10-15', '2026-11-20', 'Sản xuất bổ sung ghế xoay cho dự án Mới', 'Đã duyệt', 'ND003', 'ND002'),
('YC004', '2026-10-18', '2026-11-25', 'Đơn hàng kệ sách cho thư viện trường học', 'Đã duyệt', 'ND003', 'ND002'),
('YC005', '2026-10-20', '2026-11-30', 'Đơn hàng gấp: Bàn làm việc và Tủ hồ sơ', 'Đã duyệt', 'ND003', 'ND002'),
('YC006', '2026-10-12', '2026-11-18', 'Đơn hàng ghế văn phòng cho khách hàng công ty ABC.', 'Đã duyệt', 'ND003', 'ND002'),
('YC007', '2026-10-16', '2026-11-25', 'Đơn hàng kệ sách cho thư viện trường học.', 'Đã duyệt', 'ND003', 'ND002'),
('YC008', '2026-10-20', '2026-11-28', 'Bàn họp cho phòng họp tầng 5 của khách hàng.', 'Đã duyệt', 'ND003', 'ND002'),
('YC009', '2026-10-27', '2026-12-05', 'Giường ngủ cho dự án ký túc xá.', 'Đã duyệt', 'ND003', 'ND002'),
('YC010', '2026-10-30', '2026-12-10', 'Tủ locker 6 ngăn cho nhà xưởng đối tác (BOM tủ locker chưa được duyệt).', 'Đã duyệt', 'ND003', 'ND002'),
('YC011', '2026-11-12', '2026-12-20', 'Bổ sung bàn làm việc và tủ hồ sơ đợt 2.', 'Chờ duyệt', 'ND003', NULL),
('YC012', '2026-11-14', '2026-12-25', 'Bàn giám đốc và bàn họp cho văn phòng mới.', 'Chờ duyệt', 'ND003', NULL),
('YC013', '2026-10-25', '2026-11-15', 'Giường ngủ số lượng lớn cho khách sạn. Từ chối: vượt năng lực sản xuất trong thời hạn yêu cầu.', 'Từ chối', 'ND003', 'ND002'),
('YC014', '2026-10-14', '2026-11-10', 'Đơn hàng gấp: ghế họp cho hội nghị khách hàng.', 'Đã duyệt', 'ND003', 'ND002'),
('YC015', '2026-10-06', '2026-10-30', 'Bổ sung tủ hồ sơ cho văn phòng đợt 2.', 'Đã duyệt', 'ND003', 'ND002'),
('YC016', '2026-11-10', '2026-12-20', 'Kệ sách bổ sung cho chuỗi cửa hàng.', 'Đã duyệt', 'ND003', 'ND002'),
('YC017', '2026-11-02', '2026-11-30', 'Ghế xoay bổ sung cho phòng kỹ thuật.', 'Đã duyệt', 'ND003', 'ND002'),
('YC018', '2026-11-16', '2026-12-30', 'Yêu cầu mới trong ngày: tủ locker và giường ngủ.', 'Chờ duyệt', 'ND003', NULL);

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
('SP002', 'Tủ hồ sơ THS-02', 'cái', 'LSP02'),
('SP003', 'Ghế xoay văn phòng', 'cái', 'LSP01'),
('SP004', 'Kệ sách treo tường', 'cái', 'LSP02'),
('SP005', 'Ghế xoay giám đốc GXGD-03', 'cái', 'LSP03'),
('SP006', 'Ghế họp GH-04', 'cái', 'LSP03'),
('SP007', 'Kệ sách đứng KS-05', 'cái', 'LSP04'),
('SP008', 'Bàn họp BH-06', 'cái', 'LSP01'),
('SP009', 'Giường ngủ GN-07', 'cái', 'LSP05'),
('SP010', 'Tủ locker 6 ngăn TL-08', 'cái', 'LSP02'),
('SP011', 'Bàn giám đốc BGD-09', 'cái', 'LSP01');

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
('TD003', 'Ca sáng', 3.000, 0.000, '2026-10-25 11:20:00', 'Lắp ráp hoàn thành 3 bàn.', 'LSX001', 'ND004'),
('TD004', 'Ca sáng', 3.000, 0.000, '2026-10-28 11:30:00', 'Lắp ráp và hoàn thiện bề mặt 3 bàn.', 'LSX001', 'ND004'),
('TD005', 'Ca chiều', 2.000, 1.000, '2026-10-29 16:45:00', '1 bàn bong tróc nẹp cạnh, chuyển kiểm tra.', 'LSX001', 'ND005'),
('TD006', 'Ca sáng', 5.000, 0.000, '2026-10-27 11:30:00', 'Cắt phôi và lắp khung 5 ghế.', 'LSX003', 'ND004'),
('TD007', 'Ca chiều', 4.000, 1.000, '2026-10-27 16:45:00', '1 ghế lệch piston.', 'LSX003', 'ND005'),
('TD008', 'Ca sáng', 4.000, 0.000, '2026-10-28 11:30:00', 'Bọc đệm và lắp bánh xe.', 'LSX003', 'ND004'),
('TD009', 'Ca chiều', 3.000, 0.000, '2026-10-29 16:45:00', 'Hoàn thiện 3 ghế.', 'LSX003', 'ND005'),
('TD010', 'Ca sáng', 2.000, 1.000, '2026-10-30 11:30:00', '1 ghế rách vải bọc.', 'LSX003', 'ND004'),
('TD011', 'Ca sáng', 3.000, 0.000, '2026-11-02 11:30:00', 'Hoàn thiện 3 ghế.', 'LSX003', 'ND004'),
('TD012', 'Ca chiều', 1.000, 1.000, '2026-11-04 16:45:00', '1 ghế lỗi bánh xe.', 'LSX003', 'ND005'),
('TD013', 'Ca sáng', 6.000, 0.000, '2026-10-29 11:30:00', 'Cắt gỗ và lắp khung 6 ghế họp.', 'LSX004', 'ND005'),
('TD014', 'Ca chiều', 5.000, 1.000, '2026-10-29 16:45:00', '1 ghế nứt chân.', 'LSX004', 'ND004'),
('TD015', 'Ca sáng', 5.000, 0.000, '2026-10-30 11:30:00', 'Bọc đệm 5 ghế.', 'LSX004', 'ND005'),
('TD016', 'Ca chiều', 4.000, 0.000, '2026-11-02 16:45:00', 'Hoàn thiện 4 ghế.', 'LSX004', 'ND004'),
('TD017', 'Ca sáng', 3.000, 1.000, '2026-11-03 11:30:00', '1 ghế sai kích thước.', 'LSX004', 'ND005'),
('TD018', 'Ca sáng', 2.000, 0.000, '2026-11-04 11:30:00', 'Hoàn thiện 2 ghế.', 'LSX004', 'ND004'),
('TD019', 'Ca sáng', 3.000, 0.000, '2026-10-28 11:30:00', 'Cắt ván và dán cạnh 3 kệ.', 'LSX005', 'ND004'),
('TD020', 'Ca chiều', 2.000, 0.000, '2026-10-30 16:45:00', 'Lắp ráp 2 kệ.', 'LSX005', 'ND005'),
('TD021', 'Ca sáng', 2.000, 1.000, '2026-11-02 11:30:00', '1 kệ vỡ cạnh ván.', 'LSX005', 'ND004'),
('TD022', 'Ca chiều', 2.000, 0.000, '2026-11-05 16:45:00', 'Hoàn thiện 2 kệ. Tiến độ chậm do thiếu nhân công.', 'LSX005', 'ND005'),
('TD023', 'Ca sáng', 4.000, 0.000, '2026-10-22 11:30:00', 'Hoàn thiện 4 ghế họp.', 'LSX007', 'ND004'),
('TD024', 'Ca chiều', 3.000, 1.000, '2026-10-23 16:45:00', '1 ghế lỗi vải bọc.', 'LSX007', 'ND005'),
('TD025', 'Ca sáng', 2.000, 0.000, '2026-10-24 11:30:00', 'Hoàn thiện 2 ghế.', 'LSX007', 'ND004'),
('TD026', 'Ca chiều', 2.000, 0.000, '2026-10-27 16:45:00', 'Hoàn thiện 2 ghế. Thiếu vải bọc.', 'LSX007', 'ND005'),
('TD027', 'Ca sáng', 1.000, 1.000, '2026-10-30 11:30:00', '1 ghế lỗi đường may.', 'LSX007', 'ND004'),
('TD028', 'Ca sáng', 2.000, 0.000, '2026-11-03 11:30:00', 'Hoàn thiện 2 ghế.', 'LSX007', 'ND005'),
('TD029', 'Ca sáng', 3.000, 0.000, '2026-10-22 11:30:00', 'Hoàn thiện 3 tủ hồ sơ.', 'LSX008', 'ND004'),
('TD030', 'Ca chiều', 3.000, 1.000, '2026-10-23 16:45:00', '1 tủ lỗi bản lề.', 'LSX008', 'ND005'),
('TD031', 'Ca sáng', 2.000, 0.000, '2026-10-24 11:30:00', 'Hoàn thiện 2 tủ.', 'LSX008', 'ND004'),
('TD032', 'Ca sáng', 2.000, 0.000, '2026-10-27 11:30:00', 'Hoàn thiện 2 tủ.', 'LSX008', 'ND005'),
('TD033', 'Ca chiều', 1.000, 1.000, '2026-10-28 16:45:00', '1 tủ trầy xước sơn.', 'LSX008', 'ND004'),
('TD034', 'Ca sáng', 1.000, 0.000, '2026-10-29 11:30:00', 'Hoàn thành tủ cuối cùng, đủ 12 tủ.', 'LSX008', 'ND005');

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
(13.000, '2026-11-16 19:19:20', 'KHO002', 'SP001'),
(4.000, '2026-11-16 19:19:20', 'KHO002', 'SP002'),
(2.000, '2026-11-16 19:19:20', 'KHO002', 'SP005'),
(3.000, '2026-11-16 19:19:20', 'KHO002', 'SP006'),
(5.000, '2026-11-16 19:19:20', 'KHO004', 'SP006'),
(5.000, '2026-11-16 19:19:20', 'KHO004', 'SP007');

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
(156.000, '2026-11-16 19:19:20', 'KHO001', 'VTU001'),
(1920.000, '2026-11-16 19:19:20', 'KHO001', 'VTU002'),
(28.000, '2026-11-16 19:19:20', 'KHO001', 'VTU003'),
(108.400, '2026-11-16 19:19:20', 'KHO001', 'VTU004'),
(44.000, '2026-11-16 19:19:20', 'KHO001', 'VTU005'),
(446.000, '2026-11-16 19:19:20', 'KHO001', 'VTU006'),
(10.000, '2026-11-16 19:19:20', 'KHO001', 'VTU007'),
(11.000, '2026-11-16 19:19:20', 'KHO001', 'VTU008'),
(16.000, '2026-11-16 19:19:20', 'KHO001', 'VTU009'),
(40.000, '2026-11-16 19:19:20', 'KHO001', 'VTU010'),
(100.000, '2026-11-16 19:19:20', 'KHO001', 'VTU011'),
(200.000, '2026-11-16 19:19:20', 'KHO001', 'VTU012'),
(5.000, '2026-11-16 19:19:20', 'KHO001', 'VTU013'),
(50.000, '2026-11-16 19:19:20', 'KHO001', 'VTU014'),
(50.000, '2026-11-16 19:19:20', 'KHO001', 'VTU015'),
(10.000, '2026-11-16 19:19:20', 'KHO001', 'VTU016'),
(5.000, '2026-11-16 19:19:20', 'KHO001', 'VTU017'),
(15.000, '2026-11-16 19:19:20', 'KHO001', 'VTU018'),
(22.000, '2026-11-16 19:19:20', 'KHO001', 'VTU019'),
(200.000, '2026-11-16 19:19:20', 'KHO001', 'VTU020'),
(75.000, '2026-11-16 19:19:20', 'KHO001', 'VTU021'),
(20.000, '2026-11-16 19:19:20', 'KHO001', 'VTU022');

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
('VTU006', 'Nẹp cạnh PVC', 'mét', 'Nẹp cạnh PVC 22 mm', 'LVT03'),
('VTU007', 'Tấm MDF phủ melamine dày 25', 'tấm', '1220 x 2440 x 25 mm', 'LVT01'),
('VTU008', 'Ván ép 12 mm', 'tấm', '1220 x 2440 x 12 mm', 'LVT01'),
('VTU009', 'Gỗ cao su ghép thanh', 'tấm', 'Dày 18 mm, rộng 600 mm', 'LVT04'),
('VTU010', 'Ray trượt bi 45 cm', 'bộ', 'Ray bi 3 tầng 450 mm', 'LVT02'),
('VTU011', 'Tay nắm tủ inox', 'cái', 'Inox 304, dài 128 mm', 'LVT02'),
('VTU012', 'Ốc cam liên kết', 'cái', 'Cam khóa + chốt gỗ, kích thước 15 mm', 'LVT02'),
('VTU013', 'Chân bàn sắt sơn tĩnh điện', 'bộ', 'Bộ 4 chân, cao 720 mm', 'LVT02'),
('VTU014', 'Khóa tủ', 'cái', 'Khóa tròn có 2 chìa', 'LVT02'),
('VTU015', 'Bánh xe ghế', 'cái', 'Bánh xe PU 50 mm', 'LVT02'),
('VTU016', 'Piston thủy lực ghế', 'cái', 'Piston class 3, hành trình 100 mm', 'LVT02'),
('VTU017', 'Mút đệm D40', 'tấm', '1000 x 2000 x 50 mm', 'LVT05'),
('VTU018', 'Vải bố bọc ghế', 'mét', 'Khổ 1,4 m', 'LVT05'),
('VTU019', 'Sơn PU lót', 'lít', 'Sơn lót PU 2 thành phần', 'LVT03'),
('VTU020', 'Giấy nhám', 'tờ', 'Nhám P240, khổ 230 x 280 mm', 'LVT03'),
('VTU021', 'Thùng carton đóng gói', 'thùng', '5 lớp, kích thước 1300 x 700 x 300 mm', 'LVT06'),
('VTU022', 'Màng PE bọc', 'cuộn', 'Cuộn 500 mm x 200 m', 'LVT06');

-- --------------------------------------------------------
-- Bảng bổ sung cho bảng điều hành: tài chính và thiết bị
--

CREATE TABLE `giao_dich_tai_chinh` (
  `ma_giao_dich` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ngay_giao_dich` date NOT NULL,
  `loai_giao_dich` enum('DOANH_THU','CHI_PHI') NOT NULL,
  `so_tien` decimal(15,2) NOT NULL,
  `noi_dung` varchar(255) NOT NULL,
  `nguoi_tao` varchar(20) NOT NULL,
  `ngay_tao` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ma_giao_dich`),
  KEY `idx_giao_dich_ngay_loai` (`ngay_giao_dich`,`loai_giao_dich`),
  KEY `idx_giao_dich_nguoi_tao` (`nguoi_tao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `thiet_bi_san_xuat` (
  `ma_thiet_bi` varchar(20) NOT NULL,
  `ten_thiet_bi` varchar(150) NOT NULL,
  `trang_thai` enum('RUNNING','MAINTENANCE','BROKEN') NOT NULL DEFAULT 'RUNNING',
  `ghi_chu` varchar(255) DEFAULT NULL,
  `cap_nhat_luc` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`ma_thiet_bi`),
  KEY `idx_thiet_bi_trang_thai` (`trang_thai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
  ADD KEY `fk_lenh_yeu_cau` (`ma_yeu_cau`),
  ADD KEY `fk_lenh_ke_hoach` (`ma_ke_hoach`);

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
  ADD CONSTRAINT `fk_lenh_ke_hoach` FOREIGN KEY (`ma_ke_hoach`) REFERENCES `ke_hoach_san_xuat` (`ma_ke_hoach`) ON UPDATE CASCADE,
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
