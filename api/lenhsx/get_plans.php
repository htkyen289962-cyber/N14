<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false]); exit;
}

require_once '../../config/database.php';

try {
    // Chỉ lấy kế hoạch 'Đã duyệt'
    $stmtPlans = $conn->query("SELECT ma_ke_hoach, ma_yeu_cau FROM ke_hoach_san_xuat WHERE trang_thai = 'Đã duyệt' ORDER BY ngay_lap DESC");
    $plans = $stmtPlans->fetchAll(PDO::FETCH_ASSOC);

    // Lấy chi tiết sản phẩm của các kế hoạch này để JS map tự động
    $stmtDetails = $conn->query("
        SELECT ct.ma_ke_hoach, ct.ma_sp, sp.ten_sp, ct.ma_bom, ct.so_luong_du_kien 
        FROM chi_tiet_ke_hoach_san_xuat ct
        JOIN san_pham sp ON ct.ma_sp = sp.ma_sp
        JOIN ke_hoach_san_xuat kh ON ct.ma_ke_hoach = kh.ma_ke_hoach
        WHERE kh.trang_thai = 'Đã duyệt'
    ");
    $details = $stmtDetails->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'plans' => $plans, 'details' => $details]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>