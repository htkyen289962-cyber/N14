<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'kehoach') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

require_once '../../config/database.php';
$data = json_decode(file_get_contents("php://input"), true);
$action = $data['action'] ?? '';
$user_id = $_SESSION['user_id'];

try {
    if (isset($conn)) {
        $pdo = $conn;
    } else {
        $sys_host = $db_host ?? $servername ?? $host ?? '127.0.0.1';
        $sys_db   = $db_name ?? $dbname ?? $database ?? 'htql_sanxuat';
        $sys_user = $db_user ?? $username ?? $user ?? 'root';
        $sys_pass = $db_pass ?? $password ?? $pass ?? '';
        $pdo = new PDO("mysql:host=$sys_host;dbname=$sys_db;charset=utf8", $sys_user, $sys_pass);
    }

    if ($action === 'add_material_type') {
        $typeId = trim((string) ($data['ma_loai_vt'] ?? ''));
        $typeName = trim((string) ($data['ten_loai_vt'] ?? ''));
        $typeNameLength = function_exists('mb_strlen')
            ? mb_strlen($typeName, 'UTF-8')
            : strlen($typeName);

        if ($typeId === '' || strlen($typeId) > 20 || $typeName === '' || $typeNameLength > 100) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Vui lòng nhập mã và tên loại vật tư hợp lệ.']);
            exit;
        }

        $existingTypeStmt = $pdo->prepare('SELECT ma_loai_vt FROM loai_vat_tu WHERE ma_loai_vt = ?');
        $existingTypeStmt->execute([$typeId]);
        if ($existingTypeStmt->fetchColumn()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Mã loại vật tư đã tồn tại.']);
            exit;
        }

        $insertType = $pdo->prepare(
            'INSERT INTO loai_vat_tu (ma_loai_vt, ten_loai_vt) VALUES (?, ?)'
        );
        $insertType->execute([$typeId, $typeName]);
        echo json_encode([
            'success' => true,
            'message' => 'Đã thêm loại vật tư ' . $typeId . '.',
            'material_type' => [
                'ma_loai_vt' => $typeId,
                'ten_loai_vt' => $typeName,
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'add_material') {
        $materialId = trim((string) ($data['ma_vat_tu'] ?? ''));
        $materialName = trim((string) ($data['ten_vat_tu'] ?? ''));
        $unit = trim((string) ($data['don_vi_tinh'] ?? ''));
        $specification = trim((string) ($data['quy_cach'] ?? ''));
        $materialTypeId = trim((string) ($data['ma_loai_vt'] ?? ''));
        $materialNameLength = function_exists('mb_strlen')
            ? mb_strlen($materialName, 'UTF-8')
            : strlen($materialName);
        $unitLength = function_exists('mb_strlen')
            ? mb_strlen($unit, 'UTF-8')
            : strlen($unit);
        $specificationLength = function_exists('mb_strlen')
            ? mb_strlen($specification, 'UTF-8')
            : strlen($specification);

        if ($materialId === '' || strlen($materialId) > 20 || $materialName === ''
            || $materialNameLength > 150 || $unitLength > 30 || $specificationLength > 255
            || $materialTypeId === '' || strlen($materialTypeId) > 20) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Vui lòng nhập thông tin vật tư hợp lệ.']);
            exit;
        }

        $typeStmt = $pdo->prepare('SELECT ma_loai_vt FROM loai_vat_tu WHERE ma_loai_vt = ?');
        $typeStmt->execute([$materialTypeId]);
        if (!$typeStmt->fetchColumn()) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Loại vật tư đã chọn không tồn tại.']);
            exit;
        }

        $existingStmt = $pdo->prepare('SELECT ma_vat_tu FROM vat_tu WHERE ma_vat_tu = ?');
        $existingStmt->execute([$materialId]);
        if ($existingStmt->fetchColumn()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Mã vật tư đã tồn tại.']);
            exit;
        }

        $insertMaterial = $pdo->prepare(
            'INSERT INTO vat_tu (ma_vat_tu, ten_vat_tu, don_vi_tinh, quy_cach, ma_loai_vt)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insertMaterial->execute([
            $materialId,
            $materialName,
            $unit !== '' ? $unit : null,
            $specification !== '' ? $specification : null,
            $materialTypeId,
        ]);
        echo json_encode([
            'success' => true,
            'message' => 'Đã thêm vật tư ' . $materialId . '.',
            'material' => [
                'ma_vat_tu' => $materialId,
                'ten_vat_tu' => $materialName,
                'don_vi_tinh' => $unit,
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save') {
        $pdo->beginTransaction();
        
        $isEdit = !empty($data['ma_bom']);
        $ma_bom = $data['ma_bom'];
        $hsd = !empty($data['ngay_het_hieu_luc']) ? $data['ngay_het_hieu_luc'] : null;

        if ($isEdit) {
            // Kiểm tra trạng thái trước khi sửa
            $stmtCheck = $pdo->prepare("SELECT trang_thai FROM bom WHERE ma_bom = ? FOR UPDATE");
            $stmtCheck->execute([$ma_bom]);
            $tt = $stmtCheck->fetchColumn();
            if (in_array($tt, ['Đã duyệt', 'Hết hiệu lực'])) {
                throw new Exception("Không thể sửa định mức đã duyệt hoặc hết hiệu lực. Vui lòng tạo phiên bản mới.");
            }

            // Sửa đổi BOM (Nếu đang 'Từ chối', chuyển lại thành 'Chưa duyệt' để chờ duyệt lại)
            $stmtUpd = $pdo->prepare("UPDATE bom SET version=?, ngay_tao=?, ngay_het_hieu_luc=?, ghi_chu=?, ma_sp=?, trang_thai='Chưa duyệt' WHERE ma_bom=?");
            $stmtUpd->execute([$data['version'], $data['ngay_tao'], $hsd, $data['ghi_chu'], $data['ma_sp'], $ma_bom]);
            
            // Xóa chi tiết cũ
            $pdo->prepare("DELETE FROM chi_tiet_bom WHERE ma_bom = ?")->execute([$ma_bom]);
        } else {
            // Thêm BOM mới
            $maxId = $pdo->query("SELECT MAX(CAST(SUBSTRING(ma_bom, 4) AS UNSIGNED)) FROM bom WHERE ma_bom LIKE 'BOM%'")->fetchColumn();
            $ma_bom = 'BOM' . str_pad(($maxId ? $maxId + 1 : 1), 3, '0', STR_PAD_LEFT);

            $stmtIns = $pdo->prepare("INSERT INTO bom (ma_bom, version, ngay_tao, ngay_het_hieu_luc, ghi_chu, trang_thai, nguoi_lap_bom, ma_sp) VALUES (?, ?, ?, ?, ?, 'Chưa duyệt', ?, ?)");
            $stmtIns->execute([$ma_bom, $data['version'], $data['ngay_tao'], $hsd, $data['ghi_chu'], $user_id, $data['ma_sp']]);
        }

        // Thêm chi tiết vật tư
        $stmtCT = $pdo->prepare("INSERT INTO chi_tiet_bom (ma_bom, ma_vat_tu, dinh_luong) VALUES (?, ?, ?)");
        foreach ($data['items'] as $it) {
            $stmtCT->execute([$ma_bom, $it['ma_vat_tu'], $it['dinh_luong']]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => "Đã lưu thành công định mức: $ma_bom"]);
    }
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    if ($action === 'add_material_type' && $e instanceof PDOException
        && $e->getCode() === '23000' && isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1062) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Mã loại vật tư đã tồn tại.']);
        exit;
    }
    if ($action === 'add_material' && $e instanceof PDOException
        && $e->getCode() === '23000' && isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1062) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Mã vật tư đã tồn tại.']);
        exit;
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>