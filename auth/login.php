<?php
require_once '../config/session.php'; 
require_once '../config/database.php';

$error_msg = '';

$saved_username = $_COOKIE['remember_username'] ?? '';
$saved_password = $_COOKIE['remember_password'] ?? '';
$is_checked = (!empty($saved_username) || !empty($saved_password)) ? 'checked' : '';

// Xử lý khi form được submit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']); // Kiểm tra xem người dùng có tick vào ô ghi nhớ không

    if (!empty($username) && !empty($password)) {
        try {
            $sql = "SELECT nd.ma_nguoi_dung, nd.ten_dang_nhap, nd.mat_khau, nd.ho_ten, nd.trang_thai,
                           vt.ma_vai_tro, vt.ten_vai_tro
                    FROM nguoi_dung nd 
                    INNER JOIN vai_tro vt ON nd.ma_vai_tro = vt.ma_vai_tro 
                    WHERE nd.ten_dang_nhap = :username";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute([':username' => $username]);
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            $role_codes = [
                'ADMIN' => 'admin',
                'SUPERVISOR' => 'quandoc',
                'PLANNER' => 'kehoach',
                'OPERATOR' => 'congnhan',
                'VT01' => 'admin',
                'VT02' => 'quandoc',
                'VT03' => 'kehoach',
                'VT04' => 'congnhan',
            ];

            if ($user) {
                $normalizedStatus = strtoupper(str_replace([' ', '_'], '', $user['trang_thai']));
                if (!in_array($normalizedStatus, ['ACTIVE', 'HOATDONG', 'HOẠTĐỘNG', 'ĐANGHOẠTĐỘNG'], true)) {
                    $error_msg = "Tài khoản đã bị khóa!";
                } elseif (!(password_verify($password, $user['mat_khau']) || $password === $user['mat_khau'])) {
                    $error_msg = "Mật khẩu không chính xác!";
                } elseif (!isset($role_codes[strtoupper($user['ma_vai_tro'])])) {
                    $error_msg = "Vai trò tài khoản chưa được cấu hình!";
                } else {
                    $cookieOptions = [
                        'expires' => time() + (86400 * 30),
                        'path' => '/',
                        'httponly' => true,
                        'samesite' => 'Lax'
                    ];
                    $clearOptions = [
                        'expires' => time() - 3600,
                        'path' => '/',
                        'httponly' => true,
                        'samesite' => 'Lax'
                    ];

                    if ($remember) {
                        setcookie('remember_username', $username, $cookieOptions);
                        setcookie('remember_password', $password, $cookieOptions);
                    } else {
                        setcookie('remember_username', '', $clearOptions);
                        setcookie('remember_password', '', $clearOptions);
                    }

                    $role_code = strtoupper($user['ma_vai_tro']);
                    $role_folder = $role_codes[$role_code];

                    session_regenerate_id(true);
                    $_SESSION = [];
                    $_SESSION['user_id'] = $user['ma_nguoi_dung'];
                    $_SESSION['ten_nguoi_dung'] = $user['ho_ten']; 
                    $_SESSION['vai_tro'] = $role_folder; 
                    $_SESSION['vai_tro_name'] = $user['ten_vai_tro'];

                    $dashboard_page = $role_folder === 'admin' ? 'admin.php' : 'index.php';
                    header("Location: ../$role_folder/$dashboard_page");
                    exit();
                }
            } else {
                $error_msg = "Tài khoản không tồn tại!";
            }
        } catch (PDOException $e) {
            $error_msg = "Lỗi hệ thống CSDL: " . $e->getMessage();
        }
    } else {
        $error_msg = "Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu!";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - MFGFlow</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../assets/css/login.css?v=<?php echo time(); ?>">
</head>
<body class="login-page">
    <div class="ambient-layer" aria-hidden="true">
        <canvas id="bgCanvas"></canvas>
        <div class="cursor-glow" id="cursorGlow"></div>
        <span class="ambient-orb orb-primary"></span>
        <span class="ambient-orb orb-secondary"></span>
        <span class="ambient-orb orb-accent"></span>
    </div>

    <div class="login-wrapper">
        <div class="login-card">
            <div class="login-header">
                <div class="logo-group">
                    <div class="text-logo-wrapper">
                        <span class="logo-text-brand">MFGFlow</span>
                    </div>
                </div>
                <p class="tagline">Tối ưu quy trình sản xuất, nâng tầm hiệu suất</p>
                <h1 class="login-title">ĐĂNG NHẬP HỆ THỐNG</h1>
                <p class="login-subtitle">CỔNG QUẢN LÝ ĐIỀU HÀNH SẢN XUẤT GMP</p>
            </div>

            <form action="login.php" method="POST" class="login-form">
                <?php if (!empty($error_msg)): ?>
                    <div class="login-alert">
                        <?= htmlspecialchars($error_msg) ?>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="username" class="form-label">TÊN ĐĂNG NHẬP</label>
                    <input type="text" id="username" name="username" class="form-input w-100" required placeholder="Nhập tên đăng nhập" value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : htmlspecialchars($saved_username) ?>">
                </div>

                <div class="form-group">
                    <div class="label-flex">
                        <label for="password" class="form-label mb-0">MẬT KHẨU</label>
                    </div>
                    <div class="password-input-group">
                        <input type="password" id="password" name="password" class="form-input w-100" required placeholder="Nhập mật khẩu" autocomplete="current-password" value="<?= htmlspecialchars($saved_password) ?>">
                        <button type="button" id="togglePassword" class="eye-btn" aria-label="Hiển thị hoặc ẩn mật khẩu">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-actions-row">
                    <label class="remember-checkbox">
                        <input type="checkbox" name="remember" <?= $is_checked ?>>
                        <span>Ghi nhớ mật khẩu</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-dark-blue btn-full">
                    Đăng nhập hệ thống
                </button>
            </form>
        </div>
    </div>
    <script src="../assets/js/login.js?v=<?php echo time(); ?>"></script>
</body>
</html>