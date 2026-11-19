<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc' || !isset($_GET['ma_lenh'])) {
    echo json_encode(['success' => false]);
    exit;
}

require_once '../../config/database.php';
$ma_lenh = $_GET['ma_lenh'];

try {
    // 1. Thông tin lệnh sản xuất và tổng hợp
    $stmtInfo = $conn->prepare("
        SELECT 
            l.ma_lenh, l.so_luong_xuat as chi_tieu, l.ngay_bat_dau, l.han_hoan_thanh, l.trang_thai,
            sp.ma_sp, sp.ten_sp, sp.don_vi_tinh,
            IFNULL((SELECT SUM(so_luong_dat) FROM tien_do_san_xuat WHERE ma_lenh = l.ma_lenh), 0) as tong_dat,
            IFNULL((SELECT SUM(so_luong_phe_pham) FROM tien_do_san_xuat WHERE ma_lenh = l.ma_lenh), 0) as tong_loi
        FROM lenh_san_xuat l
        JOIN bom b ON l.ma_bom = b.ma_bom
        JOIN san_pham sp ON b.ma_sp = sp.ma_sp
        WHERE l.ma_lenh = ?
    ");
    $stmtInfo->execute([$ma_lenh]);
    $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

    // 2. Lịch sử ghi nhận tiến độ chi tiết
    $stmtHistory = $conn->prepare("
        SELECT 
            t.ma_tien_do, t.ca_lam_viec, t.so_luong_dat, t.so_luong_phe_pham, 
            t.thoi_gian_ghi_nhan, t.ghi_chu,
            nd.ho_ten as nguoi_ghi_nhan
        FROM tien_do_san_xuat t
        JOIN nguoi_dung nd ON t.ma_nguoi_dung = nd.ma_nguoi_dung
        WHERE t.ma_lenh = ?
        ORDER BY t.thoi_gian_ghi_nhan DESC
    ");
    $stmtHistory->execute([$ma_lenh]);
    $history = $stmtHistory->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'info' => $info, 'history' => $history]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>