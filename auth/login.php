<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/database.php';

// Nếu đã đăng nhập thì chuyển thẳng vào trang chủ
if (isset($_SESSION['ma_nguoi_dung'], $_SESSION['ma_vai_tro'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$tenDangNhap = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenDangNhap = trim($_POST['ten_dang_nhap'] ?? '');
    $matKhau = $_POST['mat_khau'] ?? '';

    if ($tenDangNhap === '' || $matKhau === '') {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    } else {
        try {
            // Lấy tài khoản cùng tên vai trò từ đúng cấu trúc CSDL của dự án.
            $sql = "
                SELECT
                    nd.ma_nguoi_dung,
                    nd.ten_dang_nhap,
                    nd.mat_khau,
                    nd.ho_ten,
                    nd.trang_thai,
                    nd.ma_vai_tro,
                    vt.ten_vai_tro
                FROM nguoi_dung AS nd
                INNER JOIN vai_tro AS vt
                    ON vt.ma_vai_tro = nd.ma_vai_tro
                WHERE nd.ten_dang_nhap = :ten_dang_nhap
                LIMIT 1
            ";

            $stmt = $conn->prepare($sql); // Lưu ý: Biến kết nối CSDL của bạn có thể là $conn hoặc $pdo, hãy đổi lại cho khớp với database.php
            $stmt->execute(['ten_dang_nhap' => $tenDangNhap]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !password_verify($matKhau, $user['mat_khau'])) {
                $error = 'Tên đăng nhập hoặc mật khẩu không chính xác.';
            } elseif ($user['trang_thai'] !== 'Hoat dong') {
                $error = 'Tài khoản của bạn hiện không hoạt động. Vui lòng liên hệ quản trị viên.';
            } else {

                session_regenerate_id(true);

                $_SESSION['ma_nguoi_dung'] = $user['ma_nguoi_dung'];
                $_SESSION['ten_dang_nhap'] = $user['ten_dang_nhap'];
                $_SESSION['ho_ten'] = $user['ho_ten'];
                $_SESSION['ma_vai_tro'] = $user['ma_vai_tro'];
                $_SESSION['ten_vai_tro'] = $user['ten_vai_tro'];

                // Chuyển hướng sang trang dashboard
                header('Location: dashboard.php');
                exit;
            }
        } catch (PDOException $e) {
            error_log('Lỗi đăng nhập: ' . $e->getMessage());
            $error = 'Không thể kết nối hoặc truy vấn dữ liệu. Hãy kiểm tra cấu hình CSDL.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/login.css">
</head>

<body class="login-page">

    <div class="login-card">
        <div class="login-header">
            <i class="fa-solid fa-industry fa-3x mb-2" aria-hidden="true"></i>
            <h5 class="m-0 fw-bold">HỆ THỐNG QUẢN LÝ SẢN XUẤT</h5>
            <small class="text-white-50">Quản Lý Sản Xuất Smart Factory</small>
        </div>

        <div class="login-body">
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger d-flex align-items-start gap-2 py-2 small fw-bold" role="alert">
                    <i class="fa-solid fa-circle-exclamation mt-1" aria-hidden="true"></i>
                    <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" autocomplete="on">
                <div class="mb-4">
                    <label for="ten_dang_nhap" class="form-label fw-bold small text-secondary">Tên Đăng Nhập</label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fa-solid fa-user" aria-hidden="true"></i>
                        </span>
                        <input
                            type="text"
                            class="form-control"
                            id="ten_dang_nhap"
                            name="ten_dang_nhap"
                            value="<?= htmlspecialchars($tenDangNhap, ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="Nhập tên đăng nhập..."
                            autocomplete="username"
                            maxlength="50"
                            required
                            autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="mat_khau" class="form-label fw-bold small text-secondary">Mật Khẩu</label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        </span>
                        <input
                            type="password"
                            class="form-control"
                            id="mat_khau"
                            name="mat_khau"
                            placeholder="Nhập mật khẩu..."
                            autocomplete="current-password"
                            required>
                        <button
                            class="input-group-text btn btn-outline-secondary"
                            type="button"
                            id="togglePassword"
                            aria-label="Hiện hoặc ẩn mật khẩu"
                            title="Hiện hoặc ẩn mật khẩu"
                            style="border-color: #dee2e6;">
                            <i class="fa-solid fa-eye" id="togglePasswordIcon" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-gold-submit w-100 mt-2 rounded-3">
                    ĐĂNG NHẬP HỆ THỐNG
                </button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/login.js"></script>
</body>

</html>