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
            IFNULL((SELECT SUM(so_luong_phe_pham) FROM tien_do_san_xuat WHERE ma_lenh = l.ma_lenh), 0) as tong_loi,
            IFNULL((SELECT SUM(so_luong_hao_hut) FROM tien_do_san_xuat WHERE ma_lenh = l.ma_lenh), 0) as tong_hao_hut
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
            t.ma_tien_do, t.ca_lam_viec, t.so_luong_dat, t.so_luong_phe_pham, t.so_luong_hao_hut,
            t.thoi_gian_ghi_nhan, t.ghi_chu,
            nd.ho_ten as nguoi_ghi_nhan
        FROM tien_do_san_xuat t
        JOIN nguoi_dung nd ON t.ma_nguoi_dung = nd.ma_nguoi_dung
        WHERE t.ma_lenh = ?
        ORDER BY t.thoi_gian_ghi_nhan DESC
    ");
    $stmtHistory->execute([$ma_lenh]);
    $history = $stmtHistory->fetchAll(PDO::FETCH_ASSOC);

    $stmtIncidents = $conn->prepare("
        SELECT sc.ma_su_co, sc.loai_su_co, sc.mo_ta, sc.thoi_gian_dung_phut,
               sc.trang_thai, sc.xu_ly, sc.thoi_gian_tao, sc.thoi_gian_xu_ly,
               reporter.ho_ten AS nguoi_bao, resolver.ho_ten AS nguoi_xu_ly
        FROM su_co_san_xuat sc
        JOIN nguoi_dung reporter ON reporter.ma_nguoi_dung = sc.ma_nguoi_bao
        LEFT JOIN nguoi_dung resolver ON resolver.ma_nguoi_dung = sc.nguoi_xu_ly
        WHERE sc.ma_lenh = ?
        ORDER BY sc.thoi_gian_tao DESC
    ");
    $stmtIncidents->execute([$ma_lenh]);
    $incidents = $stmtIncidents->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'info' => $info, 'history' => $history, 'incidents' => $incidents], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>