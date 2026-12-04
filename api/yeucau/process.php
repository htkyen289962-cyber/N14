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
$requestId = isset($data['ma_yeu_cau']) && is_string($data['ma_yeu_cau'])
    ? trim($data['ma_yeu_cau'])
    : '';
$reason = isset($data['reason']) && is_string($data['reason']) ? trim($data['reason']) : '';
$reasonLength = function_exists('mb_strlen') ? mb_strlen($reason, 'UTF-8') : strlen($reason);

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

    if ($requestId === '') {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Mã yêu cầu không hợp lệ.']);
        exit;
    }

    if ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE phieu_yeu_cau_san_xuat SET trang_thai = 'Đã duyệt', nguoi_duyet_phieu = ?, ly_do_tu_choi = NULL WHERE ma_yeu_cau = ? AND trang_thai = 'Chờ duyệt'");
        $stmt->execute([$user_id, $requestId]);
        if ($stmt->rowCount() === 0) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Yêu cầu đã được xử lý hoặc không còn tồn tại.']);
            exit;
        }
        echo json_encode(['success' => true, 'message' => 'Đã tiếp nhận yêu cầu sản xuất thành công.']);
    }
    elseif ($action === 'reject') {
        if ($reason === '' || $reasonLength > 2000) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Vui lòng nhập lý do từ chối, tối đa 2000 ký tự.']);
            exit;
        }
        $stmt = $pdo->prepare("UPDATE phieu_yeu_cau_san_xuat SET trang_thai = 'Từ chối', nguoi_duyet_phieu = ?, ly_do_tu_choi = ? WHERE ma_yeu_cau = ? AND trang_thai = 'Chờ duyệt'");
        $stmt->execute([$user_id, $reason, $requestId]);
        if ($stmt->rowCount() === 0) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Yêu cầu đã được xử lý hoặc không còn tồn tại.']);
            exit;
        }
        echo json_encode(['success' => true, 'message' => 'Đã từ chối yêu cầu sản xuất.']);
    } else {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Thao tác không hợp lệ.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>