<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_GET['ma_lenh']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false]); exit;
}

require_once '../../config/database.php';
$ma_lenh = $_GET['ma_lenh'];

try {
    $stmtInfo = $conn->prepare("
        SELECT l.*, sp.ma_sp, sp.ten_sp, sp.don_vi_tinh as dvt_sp
        FROM lenh_san_xuat l
        JOIN bom b ON l.ma_bom = b.ma_bom
        JOIN san_pham sp ON b.ma_sp = sp.ma_sp
        WHERE l.ma_lenh = ?
    ");
    $stmtInfo->execute([$ma_lenh]);
    $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

    $stmtMaterials = $conn->prepare("
        SELECT ct.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, ct.so_luong_can_cap
        FROM chi_tiet_lenh_san_xuat ct
        JOIN vat_tu v ON ct.ma_vat_tu = v.ma_vat_tu
        WHERE ct.ma_lenh = ?
    ");
    $stmtMaterials->execute([$ma_lenh]);
    $materials = $stmtMaterials->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'info' => $info, 'materials' => $materials]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>