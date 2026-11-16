<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc' || !isset($_GET['ma_ke_hoach'])) {
    echo json_encode(['success' => false]);
    exit;
}

require_once '../../auth/config/database.php';
$ma_ke_hoach = $_GET['ma_ke_hoach'];

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    
    // 1. Thông tin chung kế hoạch
    $stmtInfo = $pdo->prepare("
        SELECT kh.*, nd.ho_ten as ten_nguoi_lap, ycsx.muc_dich
        FROM ke_hoach_san_xuat kh
        JOIN nguoi_dung nd ON kh.nguoi_lap = nd.ma_nguoi_dung
        JOIN phieu_yeu_cau_san_xuat ycsx ON kh.ma_yeu_cau = ycsx.ma_yeu_cau
        WHERE kh.ma_ke_hoach = ?
    ");
    $stmtInfo->execute([$ma_ke_hoach]);
    $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

    // 2. Danh sách sản phẩm trong kế hoạch
    $stmtSp = $pdo->prepare("
        SELECT ct.ma_sp, sp.ten_sp, sp.don_vi_tinh, ct.ma_bom, ct.so_luong_du_kien
        FROM chi_tiet_ke_hoach_san_xuat ct
        JOIN san_pham sp ON ct.ma_sp = sp.ma_sp
        WHERE ct.ma_ke_hoach = ?
    ");
    $stmtSp->execute([$ma_ke_hoach]);
    $products = $stmtSp->fetchAll(PDO::FETCH_ASSOC);

    // 3. Tính toán tổng vật tư cần thiết dựa trên BOM và so sánh Tồn kho (Group by vật tư)
    $stmtVt = $pdo->prepare("
        SELECT 
            vt.ma_vat_tu, vt.ten_vat_tu, vt.don_vi_tinh,
            SUM(ctkh.so_luong_du_kien * ctb.dinh_luong) as so_luong_can,
            IFNULL((SELECT SUM(so_luong_ton) FROM ton_kho_vat_tu WHERE ma_vat_tu = vt.ma_vat_tu), 0) as ton_kho_hien_tai
        FROM chi_tiet_ke_hoach_san_xuat ctkh
        JOIN chi_tiet_bom ctb ON ctkh.ma_bom = ctb.ma_bom
        JOIN vat_tu vt ON ctb.ma_vat_tu = vt.ma_vat_tu
        WHERE ctkh.ma_ke_hoach = ?
        GROUP BY vt.ma_vat_tu, vt.ten_vat_tu, vt.don_vi_tinh
    ");
    $stmtVt->execute([$ma_ke_hoach]);
    $materials = $stmtVt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'info' => $info,
        'products' => $products,
        'materials' => $materials
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>