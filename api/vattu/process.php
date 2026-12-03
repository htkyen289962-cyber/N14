<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

require_once '../../config/database.php';
require_once '../../includes/auto_code.php';
$sys_host = $db_host ?? $servername ?? $host ?? '127.0.0.1';
$sys_db   = $db_name ?? $dbname ?? $database ?? 'htql_sanxuat';
$sys_user = $db_user ?? $username ?? $user ?? 'root';
$sys_pass = $db_pass ?? $password ?? $pass ?? '';

$data = json_decode(file_get_contents("php://input"), true);
$action = $data['action'] ?? '';
$user_id = $_SESSION['user_id'];

try {
    $conn = new PDO(
        "mysql:host=$sys_host;dbname=$sys_db;charset=utf8",
        $sys_user,
        $sys_pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // Kiểm tra quyền CN04
    $stmtRole = $conn->prepare("SELECT ma_vai_tro FROM nguoi_dung WHERE ma_nguoi_dung = ?");
    $stmtRole->execute([$user_id]);
    $role_id = $stmtRole->fetchColumn();

    $stmtPerm = $conn->prepare("SELECT quyen_c, quyen_u, quyen_d FROM phan_quyen WHERE ma_vai_tro = ? AND ma_cn = 'CN04'");
    $stmtPerm->execute([$role_id]);
    $perm = $stmtPerm->fetch(PDO::FETCH_ASSOC) ?: ['quyen_c'=>0, 'quyen_u'=>0, 'quyen_d'=>0];

    if ($action === 'add') {
        if (!$perm['quyen_c']) { echo json_encode(['success'=>false, 'message'=>'Bạn không có quyền Thêm vật tư!']); exit; }

        $conn->beginTransaction();
        $materialId = next_auto_code($conn, 'material');
        $stmt = $conn->prepare("INSERT INTO vat_tu (ma_vat_tu, ten_vat_tu, don_vi_tinh, quy_cach, ma_loai_vt) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$materialId, $data['ten_vat_tu'], $data['don_vi_tinh'], $data['quy_cach'], $data['ma_loai_vt']]);
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Thêm vật tư ' . $materialId . ' thành công!']);
    } 
    elseif ($action === 'edit') {
        if (!$perm['quyen_u']) { echo json_encode(['success'=>false, 'message'=>'Bạn không có quyền Sửa vật tư!']); exit; }

        $stmt = $conn->prepare("UPDATE vat_tu SET ten_vat_tu=?, don_vi_tinh=?, quy_cach=?, ma_loai_vt=? WHERE ma_vat_tu=?");
        $stmt->execute([$data['ten_vat_tu'], $data['don_vi_tinh'], $data['quy_cach'], $data['ma_loai_vt'], $data['ma_vat_tu']]);
        echo json_encode(['success' => true, 'message' => 'Cập nhật thành công!']);
    }
    elseif ($action === 'delete') {
        if (!$perm['quyen_d']) { echo json_encode(['success'=>false, 'message'=>'Bạn không có quyền Xóa vật tư!']); exit; }
        $ma = $data['ma_vat_tu'];

        // Kiểm tra ràng buộc
        $sqlCheckUse = "
            SELECT 
                (SELECT COUNT(*) FROM chi_tiet_bom WHERE ma_vat_tu = ?) +
                (SELECT COUNT(*) FROM chi_tiet_lenh_san_xuat WHERE ma_vat_tu = ?) +
                (SELECT COUNT(*) FROM ton_kho_vat_tu WHERE ma_vat_tu = ? AND so_luong_ton > 0) +
                (SELECT COUNT(*) FROM chi_tiet_phieu_nhap_vat_tu WHERE ma_vat_tu = ?) +
                (SELECT COUNT(*) FROM chi_tiet_phieu_xuat_vat_tu WHERE ma_vat_tu = ?) AS is_used
        ";
        $stmtCheck = $conn->prepare($sqlCheckUse);
        $stmtCheck->execute([$ma, $ma, $ma, $ma, $ma]);
        if ($stmtCheck->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'Không thể xóa vật tư đã phát sinh dữ liệu (Tồn kho, BOM, Lệnh SX, Phiếu N/X).']);
            exit;
        }

        $conn->prepare("DELETE FROM ton_kho_vat_tu WHERE ma_vat_tu = ?")->execute([$ma]); // Xóa rác tồn = 0
        $conn->prepare("DELETE FROM vat_tu WHERE ma_vat_tu = ?")->execute([$ma]);
        echo json_encode(['success' => true, 'message' => 'Đã xóa vật tư.']);
    }
} catch (Throwable $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>