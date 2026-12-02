<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Không có quyền xử lý sự cố.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$incidentId = isset($data['ma_su_co']) ? (int) $data['ma_su_co'] : 0;
$resolution = isset($data['xu_ly']) && is_string($data['xu_ly']) ? trim($data['xu_ly']) : '';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $incidentId <= 0 || $resolution === '' || strlen($resolution) > 4000) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Mã sự cố hoặc nội dung xử lý không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once '../../config/database.php';
try {
    $stmt = $conn->prepare("
        UPDATE su_co_san_xuat
        SET trang_thai = 'RESOLVED', xu_ly = ?, nguoi_xu_ly = ?, thoi_gian_xu_ly = CURRENT_TIMESTAMP
        WHERE ma_su_co = ? AND trang_thai = 'OPEN'
    ");
    $stmt->execute([$resolution, $_SESSION['user_id'], $incidentId]);
    if ($stmt->rowCount() !== 1) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Sự cố đã được xử lý hoặc không còn tồn tại.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode(['success' => true, 'message' => 'Đã lưu hướng xử lý sự cố.'], JSON_UNESCAPED_UNICODE);
} catch (PDOException $exception) {
    error_log('Incident resolution error: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Không thể cập nhật sự cố. Hãy kiểm tra migration sự cố sản xuất.'], JSON_UNESCAPED_UNICODE);
}
