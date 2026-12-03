<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../config/database.php';

$sys_host = $db_host ?? $servername ?? $host ?? '127.0.0.1';
$sys_db   = $db_name ?? $dbname ?? $database ?? 'htql_sanxuat';
$sys_user = $db_user ?? $username ?? $user ?? 'root';
$sys_pass = $db_pass ?? $password ?? $pass ?? '';

$rawInput = file_get_contents("php://input");
$data = json_decode($rawInput, true);
if (!is_array($data)) {
    $data = $_POST;
}

$action = $data['action'] ?? '';
$user_id = $_SESSION['user_id'] ?? $_SESSION['ma_nguoi_dung'] ?? '';

try {
    $conn = new PDO(
        "mysql:host=$sys_host;dbname=$sys_db;charset=utf8mb4",
        $sys_user,
        $sys_pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $stmtRole = $conn->prepare("SELECT ma_vai_tro FROM nguoi_dung WHERE ma_nguoi_dung = ?");
    $stmtRole->execute([$user_id]);
    $role_id = $stmtRole->fetchColumn();

    $perm = ['quyen_c' => 0, 'quyen_u' => 0, 'quyen_d' => 0];
    if ($role_id) {
        $stmtPerm = $conn->prepare("SELECT quyen_c, quyen_u, quyen_d FROM phan_quyen WHERE ma_vai_tro = ? AND ma_cn = 'CN04'");
        $stmtPerm->execute([$role_id]);
        $rowPerm = $stmtPerm->fetch(PDO::FETCH_ASSOC);
        if ($rowPerm) {
            $perm = $rowPerm;
        }
    }

    if ($action === 'add') {
        if (!$perm['quyen_c']) {
            echo json_encode(['success' => false, 'message' => 'Bạn không có quyền Thêm vật tư!']);
            exit;
        }

        $ma = trim($data['ma_vat_tu'] ?? '');
        $ten = trim($data['ten_vat_tu'] ?? '');
        $dvt = trim($data['don_vi_tinh'] ?? '');
        $qc = trim($data['quy_cach'] ?? '');
        $loai = trim($data['ma_loai_vt'] ?? '');

        if ($ma === '' || $ten === '' || $loai === '') {
            echo json_encode(['success' => false, 'message' => 'Vui lòng nhập đầy đủ mã, tên và loại vật tư!']);
            exit;
        }

        $stmtCheck = $conn->prepare("SELECT COUNT(*) FROM vat_tu WHERE ma_vat_tu = ?");
        $stmtCheck->execute([$ma]);
        if ($stmtCheck->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'Mã vật tư đã tồn tại!']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO vat_tu (ma_vat_tu, ten_vat_tu, don_vi_tinh, quy_cach, ma_loai_vt) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$ma, $ten, $dvt, $qc, $loai]);
        echo json_encode(['success' => true, 'message' => 'Thêm vật tư thành công!']);
        exit;
    }

    if ($action === 'edit') {
        if (!$perm['quyen_u']) {
            echo json_encode(['success' => false, 'message' => 'Bạn không có quyền Sửa vật tư!']);
            exit;
        }

        $ma = trim($data['ma_vat_tu'] ?? '');
        $ten = trim($data['ten_vat_tu'] ?? '');
        $dvt = trim($data['don_vi_tinh'] ?? '');
        $qc = trim($data['quy_cach'] ?? '');
        $loai = trim($data['ma_loai_vt'] ?? '');

        $stmt = $conn->prepare("UPDATE vat_tu SET ten_vat_tu = ?, don_vi_tinh = ?, quy_cach = ?, ma_loai_vt = ? WHERE ma_vat_tu = ?");
        $stmt->execute([$ten, $dvt, $qc, $loai, $ma]);
        echo json_encode(['success' => true, 'message' => 'Cập nhật thành công!']);
        exit;
    }

    if ($action === 'delete') {
        if (!$perm['quyen_d']) {
            echo json_encode(['success' => false, 'message' => 'Bạn không có quyền Xóa vật tư!']);
            exit;
        }

        $ma = trim($data['ma_vat_tu'] ?? '');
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
            echo json_encode(['success' => false, 'message' => 'Không thể xóa vật tư đã phát sinh dữ liệu.']);
            exit;
        }

        $conn->prepare("DELETE FROM ton_kho_vat_tu WHERE ma_vat_tu = ?")->execute([$ma]);
        $conn->prepare("DELETE FROM vat_tu WHERE ma_vat_tu = ?")->execute([$ma]);
        echo json_encode(['success' => true, 'message' => 'Đã xóa vật tư.']);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Action không hợp lệ']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi CSDL: ' . $e->getMessage()]);
}