<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'kehoach') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

require_once '../../config/database.php';
$data = json_decode(file_get_contents("php://input"), true);
$action = $data['action'] ?? '';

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

    if ($action === 'receive') {
        $requestId = trim((string) ($data['ma_yeu_cau'] ?? ''));
        if ($requestId === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Mã yêu cầu sản xuất không hợp lệ.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $stmt = $pdo->prepare("
            UPDATE phieu_yeu_cau_san_xuat
            SET trang_thai = 'Đã tiếp nhận', nguoi_duyet_phieu = NULL
            WHERE ma_yeu_cau = ? AND trang_thai IN ('Chờ tiếp nhận', 'Chờ duyệt')
        ");
        $stmt->execute([$requestId]);
        if ($stmt->rowCount() !== 1) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Yêu cầu không còn chờ tiếp nhận hoặc không tồn tại.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode(['success' => true, 'message' => 'Đã tiếp nhận yêu cầu. Phòng kế hoạch có thể bắt đầu lập kế hoạch.'], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Thao tác không hợp lệ. Phòng kế hoạch chỉ tiếp nhận yêu cầu.'], JSON_UNESCAPED_UNICODE);
    }
} catch (PDOException $e) {
    error_log('Production request intake error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Không thể cập nhật yêu cầu sản xuất.'], JSON_UNESCAPED_UNICODE);
}
?>