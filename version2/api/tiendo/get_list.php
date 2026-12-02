<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']);
    exit;
}

require_once '../../config/database.php';

try {
    // 1. Thống kê tổng quan
    $stats = [
        'dang_thuc_hien' => 0,
        'hoan_thanh' => 0,
        'tong_dat' => 0,
        'tong_loi' => 0,
        'tong_hao_hut' => 0
    ];

    $stmtStatsOrder = $conn->query("
        SELECT 
            SUM(CASE WHEN trang_thai IN ('Đang thực hiện', 'Chờ thực hiện', 'Dang thuc hien', 'Cho thuc hien') THEN 1 ELSE 0 END) as dang_thuc_hien,
            SUM(CASE WHEN trang_thai IN ('Hoàn thành', 'Hoan thanh') THEN 1 ELSE 0 END) as hoan_thanh
        FROM lenh_san_xuat
    ");
    $orderStats = $stmtStatsOrder->fetch(PDO::FETCH_ASSOC);
    $stats['dang_thuc_hien'] = $orderStats['dang_thuc_hien'] ?? 0;
    $stats['hoan_thanh'] = $orderStats['hoan_thanh'] ?? 0;

    $stmtStatsYield = $conn->query("
        SELECT SUM(so_luong_dat) as tong_dat, SUM(so_luong_phe_pham) as tong_loi,
               SUM(so_luong_hao_hut) as tong_hao_hut
        FROM tien_do_san_xuat
    ");
    $yieldStats = $stmtStatsYield->fetch(PDO::FETCH_ASSOC);
    $stats['tong_dat'] = $yieldStats['tong_dat'] ?? 0;
    $stats['tong_loi'] = $yieldStats['tong_loi'] ?? 0;
    $stats['tong_hao_hut'] = $yieldStats['tong_hao_hut'] ?? 0;

    // 2. Lấy danh sách lệnh kèm tổng hợp tiến độ
    $sql = "
        SELECT 
            l.ma_lenh, l.so_luong_xuat as chi_tieu, l.ngay_bat_dau, l.han_hoan_thanh, l.trang_thai,
            sp.ma_sp, sp.ten_sp, sp.don_vi_tinh,
            IFNULL(td.tong_dat, 0) as tong_dat,
            IFNULL(td.tong_loi, 0) as tong_loi,
            IFNULL(td.tong_hao_hut, 0) as tong_hao_hut
        FROM lenh_san_xuat l
        JOIN bom b ON l.ma_bom = b.ma_bom
        JOIN san_pham sp ON b.ma_sp = sp.ma_sp
        LEFT JOIN (
            SELECT ma_lenh, SUM(so_luong_dat) as tong_dat, SUM(so_luong_phe_pham) as tong_loi,
                   SUM(so_luong_hao_hut) as tong_hao_hut
            FROM tien_do_san_xuat
            GROUP BY ma_lenh
        ) td ON l.ma_lenh = td.ma_lenh
        ORDER BY l.ngay_tao DESC
    ";
    
    $stmt = $conn->query($sql);
    $list = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'stats' => $stats, 'data' => $list]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi CSDL: ' . $e->getMessage()]);
}
?>