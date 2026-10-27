<?php
declare(strict_types=1);

// Bắt đầu hoặc tiếp tục session hiện tại
session_start();

// 1. Xóa toàn bộ các biến trong mảng $_SESSION
$_SESSION = [];

// 2. Xóa cookie của session (nếu có sử dụng) để hủy hoàn toàn phiên làm việc trên trình duyệt
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Hủy bỏ session trên server
session_destroy();

// 4. Chuyển hướng người dùng về trang đăng nhập
header('Location: login.php');
exit;