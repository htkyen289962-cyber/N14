<?php
require_once '../config/session.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once '../config/database.php';

try {
    $adminAccessStmt = $conn->prepare(
        'SELECT nd.trang_thai, nd.ma_vai_tro
         FROM nguoi_dung nd
         WHERE nd.ma_nguoi_dung = :user_id'
    );
    $adminAccessStmt->execute([':user_id' => (string) $_SESSION['user_id']]);
    $adminAccess = $adminAccessStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Admin page authorization error: ' . $exception->getMessage());
    http_response_code(500);
    exit('Không thể xác thực quyền truy cập.');
}

$adminStatus = strtoupper(str_replace([' ', '_'], '', (string) ($adminAccess['trang_thai'] ?? '')));
$adminRoleId = strtoupper((string) ($adminAccess['ma_vai_tro'] ?? ''));
$adminIsActive = in_array($adminStatus, ['ACTIVE', 'HOATDONG', 'HOẠTĐỘNG', 'ĐANGHOẠTĐỘNG'], true);
$adminHasRole = $adminRoleId === 'VT01';

if (!$adminAccess || !$adminIsActive || !$adminHasRole) {
    http_response_code(403);
    exit('Trang này chỉ dành cho tài khoản quản trị viên đang hoạt động.');
}
