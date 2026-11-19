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

    // Tiếp nhận yêu cầu
    if ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE phieu_yeu_cau_san_xuat SET trang_thai = 'Đã duyệt', nguoi_duyet_phieu = ? WHERE ma_yeu_cau = ? AND trang_thai = 'Chờ duyệt'");
        $stmt->execute([$user_id, $data['ma_yeu_cau']]);
        echo json_encode(['success' => true, 'message' => 'Đã tiếp nhận yêu cầu sản xuất thành công.']);
    } 
    // Từ chối yêu cầu (Chỉ đổi trạng thái, không lưu lý do)
    elseif ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE phieu_yeu_cau_san_xuat SET trang_thai = 'Từ chối', nguoi_duyet_phieu = ? WHERE ma_yeu_cau = ? AND trang_thai = 'Chờ duyệt'");
        $stmt->execute([$user_id, $data['ma_yeu_cau']]);
        echo json_encode(['success' => true, 'message' => 'Đã từ chối yêu cầu sản xuất.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>