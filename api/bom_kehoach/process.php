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
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>