<?php
require_once '../config/session.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$workerRole = strtolower((string) ($_SESSION['vai_tro'] ?? ''));
if ($workerRole !== 'congnhan') {
    http_response_code(403);
    exit('Trang này chỉ dành cho nhân viên sản xuất.');
}
