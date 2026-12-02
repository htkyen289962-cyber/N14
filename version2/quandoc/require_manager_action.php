<?php
require_once '../config/session.php';

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Phiên đăng nhập đã hết hạn.');
}

require_once '../config/database.php';

try {
    $managerStmt = $conn->prepare(
        'SELECT ma_vai_tro, trang_thai FROM nguoi_dung WHERE ma_nguoi_dung = :user_id'
    );
    $managerStmt->execute([':user_id' => (string) $_SESSION['user_id']]);
    $manager = $managerStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Manager action authorization error: ' . $exception->getMessage());
    http_response_code(500);
    exit('Không thể xác thực quyền Quản đốc.');
}

$managerStatus = strtoupper(str_replace([' ', '_'], '', (string) ($manager['trang_thai'] ?? '')));
if (!$manager || $manager['ma_vai_tro'] !== 'VT02'
    || !in_array($managerStatus, ['ACTIVE', 'HOATDONG', 'HOẠTĐỘNG', 'ĐANGHOẠTĐỘNG'], true)) {
    http_response_code(403);
    exit('Thao tác này chỉ dành cho Quản đốc đang hoạt động.');
}
