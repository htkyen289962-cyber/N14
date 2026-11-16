<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc' || !isset($_GET['ma_bom'])) {
    echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ']);
    exit;
}

require_once '../../config/database.php'; 
$ma_bom = $_GET['ma_bom'];

try {
    // 1. Lấy thông tin chung của BOM và Sản phẩm
    $stmtInfo = $conn->prepare("
        SELECT b.*, s.ten_sp, s.don_vi_tinh as dvt_sp
        FROM bom b
        JOIN san_pham s ON b.ma_sp = s.ma_sp
        WHERE b.ma_bom = ?
    ");
    $stmtInfo->execute([$ma_bom]);
    $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

    if (!$info) {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy BOM']);
        exit;
    }

    // 2. Lấy danh sách vật tư (chi tiết BOM)
    $stmtMaterials = $conn->prepare("
        SELECT cb.dinh_luong, v.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, v.quy_cach
        FROM chi_tiet_bom cb
        JOIN vat_tu v ON cb.ma_vat_tu = v.ma_vat_tu
        WHERE cb.ma_bom = ?
    ");
    $stmtMaterials->execute([$ma_bom]);
    $materials = $stmtMaterials->fetchAll(PDO::FETCH_ASSOC);

    // 3. Lấy các phiên bản BOM khác của cùng sản phẩm này
    $stmtVersions = $conn->prepare("
        SELECT ma_bom, version, trang_thai, ngay_tao, ngay_het_hieu_luc 
        FROM bom 
        WHERE ma_sp = ? AND ma_bom != ?
        ORDER BY version DESC
    ");
    $stmtVersions->execute([$info['ma_sp'], $ma_bom]);
    $other_versions = $stmtVersions->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true, 
        'info' => $info, 
        'materials' => $materials, 
        'other_versions' => $other_versions
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi CSDL: ' . $e->getMessage()]);
}
?>