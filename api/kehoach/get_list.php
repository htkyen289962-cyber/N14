<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']);
    exit;
}

require_once '../../config/database.php'; 

try {
    // Dùng $conn
    $stmtStats = $conn->query("
        SELECT 
            COUNT(ma_ke_hoach) as tong_so,
            SUM(CASE WHEN trang_thai = 'Chờ duyệt' THEN 1 ELSE 0 END) as cho_duyet,
            SUM(CASE WHEN trang_thai = 'Đã duyệt' THEN 1 ELSE 0 END) as da_duyet,
            SUM(CASE WHEN trang_thai = 'Từ chối' THEN 1 ELSE 0 END) as tu_choi
        FROM ke_hoach_san_xuat
    ");
    $stats = $stmtStats->fetch(PDO::FETCH_ASSOC);

    $stmtList = $conn->query("
        SELECT kh.ma_ke_hoach, kh.ma_yeu_cau, nd.ho_ten as nguoi_lap, kh.ngay_lap, kh.thoi_gian_du_kien, kh.trang_thai 
        FROM ke_hoach_san_xuat kh 
        JOIN nguoi_dung nd ON kh.nguoi_lap = nd.ma_nguoi_dung 
        ORDER BY kh.ngay_lap DESC
    ");
    $list = $stmtList->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'stats' => $stats, 'data' => $list]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi CSDL: ' . $e->getMessage()]);
}
?>