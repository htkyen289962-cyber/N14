<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']); exit;
}

require_once '../../config/database.php';

try {
    $sql = "
        SELECT l.ma_lenh, l.ma_ke_hoach, l.so_luong_xuat, l.ngay_bat_dau, l.han_hoan_thanh, l.trang_thai,
               b.ma_sp, sp.ten_sp
        FROM lenh_san_xuat l
        JOIN bom b ON l.ma_bom = b.ma_bom
        JOIN san_pham sp ON b.ma_sp = sp.ma_sp
        ORDER BY l.ngay_tao DESC
    ";
    $stmt = $conn->query($sql);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>