<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']);
    exit;
}

require_once '../../config/database.php'; 

try {
    $sql = "
        SELECT 
            b.ma_bom, b.version, b.ngay_tao, b.ngay_het_hieu_luc, b.trang_thai,
            s.ma_sp, s.ten_sp
        FROM bom b
        JOIN san_pham s ON b.ma_sp = s.ma_sp
        ORDER BY b.ma_bom ASC, b.version DESC
    ";
    
    $stmt = $conn->query($sql);
    $list = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'data' => $list]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi CSDL: ' . $e->getMessage()]);
}
?>