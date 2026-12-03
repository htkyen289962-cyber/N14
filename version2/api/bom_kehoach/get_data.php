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

    if ($action === 'list') {
        $sql = "SELECT b.ma_bom, b.version, b.ngay_tao, b.ngay_het_hieu_luc, b.trang_thai, b.ma_sp, sp.ten_sp, nd.ho_ten as nguoi_lap 
                FROM bom b
                JOIN san_pham sp ON b.ma_sp = sp.ma_sp
                JOIN nguoi_dung nd ON b.nguoi_lap_bom = nd.ma_nguoi_dung
                ORDER BY b.ma_bom DESC, b.version DESC";
        $list = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $list]);
    }
    elseif ($action === 'create_info') {
        $sp = $conn->query("SELECT ma_sp, ten_sp, don_vi_tinh FROM san_pham ORDER BY ten_sp")->fetchAll(PDO::FETCH_ASSOC);
        $vt = $conn->query("SELECT ma_vat_tu, ten_vat_tu, don_vi_tinh FROM vat_tu ORDER BY ten_vat_tu")->fetchAll(PDO::FETCH_ASSOC);
        $loaiVt = $conn->query("SELECT ma_loai_vt, ten_loai_vt FROM loai_vat_tu ORDER BY ten_loai_vt")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'san_pham' => $sp, 'vat_tu' => $vt, 'loai_vat_tu' => $loaiVt]);
    }
    elseif ($action === 'detail' && isset($_GET['ma_bom'])) {
        $ma = $_GET['ma_bom'];
        
        $stmtInfo = $conn->prepare("SELECT b.*, sp.ten_sp FROM bom b JOIN san_pham sp ON b.ma_sp = sp.ma_sp WHERE b.ma_bom = ?");
        $stmtInfo->execute([$ma]);
        $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

        $stmtItems = $conn->prepare("SELECT cb.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, cb.dinh_luong FROM chi_tiet_bom cb JOIN vat_tu v ON cb.ma_vat_tu = v.ma_vat_tu WHERE cb.ma_bom = ?");
        $stmtItems->execute([$ma]);
        $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        // Lấy lịch sử các phiên bản khác của cùng sản phẩm
        $stmtHistory = $conn->prepare("SELECT ma_bom, version, ngay_tao, ngay_het_hieu_luc, trang_thai FROM bom WHERE ma_sp = ? AND ma_bom != ? ORDER BY version DESC");
        $stmtHistory->execute([$info['ma_sp'], $ma]);
        $history = $stmtHistory->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'info' => $info, 'items' => $items, 'history' => $history]);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>