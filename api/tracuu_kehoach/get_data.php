<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'kehoach') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']); exit;
}

require_once '../../config/database.php';
$sys_host = $db_host ?? $servername ?? $host ?? '127.0.0.1';
$sys_db   = $db_name ?? $dbname ?? $database ?? 'htql_sanxuat';
$sys_user = $db_user ?? $username ?? $user ?? 'root';
$sys_pass = $db_pass ?? $password ?? $pass ?? '';

try {
    $conn = new PDO("mysql:host=$sys_host;dbname=$sys_db;charset=utf8", $sys_user, $sys_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $action = $_GET['action'] ?? '';

    // ==========================================
    // 1. TRA CỨU LỆNH SẢN XUẤT
    // ==========================================
    if ($action === 'lenh_list') {
        $sql = "SELECT l.ma_lenh, l.so_luong_xuat, l.ngay_bat_dau, l.han_hoan_thanh, l.trang_thai, l.ma_bom, 
                       sp.ma_sp, sp.ten_sp, sp.don_vi_tinh, nd.ho_ten as nguoi_lap 
                FROM lenh_san_xuat l
                JOIN bom b ON l.ma_bom = b.ma_bom
                JOIN san_pham sp ON b.ma_sp = sp.ma_sp
                JOIN nguoi_dung nd ON l.ma_nguoi_dung = nd.ma_nguoi_dung
                ORDER BY l.ngay_tao DESC";
        $list = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $list]);
    }
    elseif ($action === 'lenh_detail' && isset($_GET['ma_lenh'])) {
        $ma = $_GET['ma_lenh'];
        // Chi tiết lệnh
        $stmtInfo = $conn->prepare("
            SELECT l.*, sp.ten_sp, sp.don_vi_tinh, nd.ho_ten as nguoi_lap 
            FROM lenh_san_xuat l JOIN bom b ON l.ma_bom = b.ma_bom JOIN san_pham sp ON b.ma_sp = sp.ma_sp JOIN nguoi_dung nd ON l.ma_nguoi_dung = nd.ma_nguoi_dung
            WHERE l.ma_lenh = ?
        ");
        $stmtInfo->execute([$ma]);
        $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

        // Vật tư cần cấp
        $stmtVt = $conn->prepare("
            SELECT ct.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, ct.so_luong_can_cap, ct.ghi_chu
            FROM chi_tiet_lenh_san_xuat ct JOIN vat_tu v ON ct.ma_vat_tu = v.ma_vat_tu
            WHERE ct.ma_lenh = ?
        ");
        $stmtVt->execute([$ma]);
        $vat_tu = $stmtVt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'info' => $info, 'vat_tu' => $vat_tu]);
    }

    // ==========================================
    // 2. TRA CỨU TIẾN ĐỘ & SẢN LƯỢNG
    // ==========================================
    elseif ($action === 'tiendo_list') {
        $sql = "SELECT l.ma_lenh, l.so_luong_xuat as chi_tieu, l.trang_thai, sp.ten_sp, sp.don_vi_tinh,
                       IFNULL(SUM(td.so_luong_dat), 0) as tong_dat,
                       IFNULL(SUM(td.so_luong_phe_pham), 0) as tong_loi
                FROM lenh_san_xuat l
                JOIN bom b ON l.ma_bom = b.ma_bom
                JOIN san_pham sp ON b.ma_sp = sp.ma_sp
                LEFT JOIN tien_do_san_xuat td ON l.ma_lenh = td.ma_lenh
                GROUP BY l.ma_lenh, sp.ten_sp, sp.don_vi_tinh
                ORDER BY l.ngay_tao DESC";
        $list = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $list]);
    }
    elseif ($action === 'tiendo_detail' && isset($_GET['ma_lenh'])) {
        $ma = $_GET['ma_lenh'];
        $stmt = $conn->prepare("
            SELECT td.ma_tien_do, td.ca_lam_viec, td.so_luong_dat, td.so_luong_phe_pham, td.thoi_gian_ghi_nhan, td.ghi_chu, nd.ho_ten as nguoi_ghi
            FROM tien_do_san_xuat td JOIN nguoi_dung nd ON td.ma_nguoi_dung = nd.ma_nguoi_dung
            WHERE td.ma_lenh = ? ORDER BY td.thoi_gian_ghi_nhan DESC
        ");
        $stmt->execute([$ma]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    // ==========================================
    // 3. TRA CỨU PHIẾU XUẤT / NHẬP KHO
    // ==========================================
    elseif ($action === 'kho_list') {
        // Gom chung phiếu nhập và phiếu xuất thành một danh sách
        $sqlNhap = "SELECT ma_phieu_nhap as ma_phieu, ngay_lap, loai_nhap as loai_phieu, trang_thai, ma_lenh, k.ten_kho, nd.ho_ten as nguoi_lap 
                    FROM phieu_nhap_kho p JOIN kho k ON p.ma_kho = k.ma_kho JOIN nguoi_dung nd ON p.nguoi_lap_phieu = nd.ma_nguoi_dung";
        $sqlXuat = "SELECT ma_phieu_xuat as ma_phieu, ngay_lap, loai_xuat as loai_phieu, trang_thai, ma_lenh, k.ten_kho, nd.ho_ten as nguoi_lap 
                    FROM phieu_xuat_kho p JOIN kho k ON p.ma_kho = k.ma_kho JOIN nguoi_dung nd ON p.nguoi_lap_phieu = nd.ma_nguoi_dung";
        $sql = "SELECT * FROM ($sqlNhap UNION ALL $sqlXuat) AS phieu ORDER BY ngay_lap DESC";
        $list = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $list]);
    }
    elseif ($action === 'kho_detail' && isset($_GET['ma_phieu'])) {
        $ma = $_GET['ma_phieu'];
        $isNhap = strpos($ma, 'PN') === 0;
        
        if ($isNhap) {
            $stmtInfo = $conn->prepare("SELECT p.*, k.ten_kho, n1.ho_ten as nguoi_lap, n2.ho_ten as nguoi_duyet FROM phieu_nhap_kho p JOIN kho k ON p.ma_kho = k.ma_kho JOIN nguoi_dung n1 ON p.nguoi_lap_phieu = n1.ma_nguoi_dung LEFT JOIN nguoi_dung n2 ON p.nguoi_duyet_phieu = n2.ma_nguoi_dung WHERE p.ma_phieu_nhap = ?");
            $stmtInfo->execute([$ma]);
            $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

            // Tùy theo loại nhập mà quét bảng chi tiết tương ứng
            if ($info['loai_nhap'] === 'Nhap thanh pham') {
                $stmtItems = $conn->prepare("SELECT ct.ma_sp as ma_hang, sp.ten_sp as ten_hang, sp.don_vi_tinh, 0 as yeu_cau, ct.so_luong_thuc_xuat as thuc_te FROM chi_tiet_phieu_nhap_san_pham ct JOIN san_pham sp ON ct.ma_sp = sp.ma_sp WHERE ct.ma_phieu_nhap = ?");
            } else {
                $stmtItems = $conn->prepare("SELECT ct.ma_vat_tu as ma_hang, v.ten_vat_tu as ten_hang, v.don_vi_tinh, 0 as yeu_cau, ct.so_luong_thuc_xuat as thuc_te FROM chi_tiet_phieu_nhap_vat_tu ct JOIN vat_tu v ON ct.ma_vat_tu = v.ma_vat_tu WHERE ct.ma_phieu_nhap = ?");
            }
        } else {
            $stmtInfo = $conn->prepare("SELECT p.*, k.ten_kho, n1.ho_ten as nguoi_lap, n2.ho_ten as nguoi_duyet FROM phieu_xuat_kho p JOIN kho k ON p.ma_kho = k.ma_kho JOIN nguoi_dung n1 ON p.nguoi_lap_phieu = n1.ma_nguoi_dung LEFT JOIN nguoi_dung n2 ON p.nguoi_duyet_phieu = n2.ma_nguoi_dung WHERE p.ma_phieu_xuat = ?");
            $stmtInfo->execute([$ma]);
            $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

            if ($info['loai_xuat'] === 'Xuat san xuat') {
                $stmtItems = $conn->prepare("SELECT ct.ma_vat_tu as ma_hang, v.ten_vat_tu as ten_hang, v.don_vi_tinh, ct.so_luong_xuat as yeu_cau, ct.so_luong_thuc_xuat as thuc_te FROM chi_tiet_phieu_xuat_vat_tu ct JOIN vat_tu v ON ct.ma_vat_tu = v.ma_vat_tu WHERE ct.ma_phieu_xuat = ?");
            } else {
                $stmtItems = $conn->prepare("SELECT ct.ma_sp as ma_hang, sp.ten_sp as ten_hang, sp.don_vi_tinh, ct.so_luong_xuat as yeu_cau, ct.so_luong_xuat as thuc_te FROM chi_tiet_phieu_xuat_san_pham ct JOIN san_pham sp ON ct.ma_sp = sp.ma_sp WHERE ct.ma_phieu_xuat = ?");
            }
        }
        $stmtItems->execute([$ma]);
        $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'info' => $info, 'items' => $items, 'is_nhap' => $isNhap]);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>