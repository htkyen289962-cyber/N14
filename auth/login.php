<?php
require_once '../config/session.php'; 
require_once '../config/database.php';

$error_msg = '';

// 1. KIỂM TRA COOKIE KHI VÀO TRANG (Nếu có cookie lưu trước đó thì tự điền vào biến)
$saved_username = $_COOKIE['remember_username'] ?? '';
$saved_password = $_COOKIE['remember_password'] ?? '';
$is_checked = !empty($saved_username) ? 'checked' : '';

// Xử lý khi form được submit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']); // Kiểm tra xem người dùng có tick vào ô ghi nhớ không

    if (!empty($username) && !empty($password)) {
        try {
            $sql = "SELECT nd.ma_nguoi_dung, nd.ten_dang_nhap, nd.mat_khau, nd.ho_ten, 
                           vt.ma_vai_tro, vt.ten_vai_tro 
                    FROM nguoi_dung nd 
                    INNER JOIN vai_tro vt ON nd.ma_vai_tro = vt.ma_vai_tro 
                    WHERE nd.ten_dang_nhap = :username";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute([':username' => $username]);
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // Cho phép cả mật khẩu đã mã hóa (bcrypt) lẫn mật khẩu thường
                if (password_verify($password, $user['mat_khau']) || $password === $user['mat_khau']) { 
                    
                    // 2. XỬ LÝ LƯU HOẶC XÓA COOKIE DỰA VÀO CHECKBOX
                    if ($remember) {
                        // Lưu cookie trong 30 ngày (30 * 24 * 60 * 60 giây)
                        setcookie('remember_username', $username, time() + (86400 * 30), "/");
                        setcookie('remember_password', $password, time() + (86400 * 30), "/");
                    } else {
                        // Nếu bỏ tick thì xóa cookie cũ đi
                        setcookie('remember_username', '', time() - 3600, "/");
                        setcookie('remember_password', '', time() - 3600, "/");
                    }

                    $ma_vai_tro = strtoupper($user['ma_vai_tro'] ?? 'VT01'); 
                    
                    $role_folder = 'admin'; 
                    if ($ma_vai_tro === 'VT02') {
                        $role_folder = 'quandoc';
                    } elseif ($ma_vai_tro === 'VT03') {
                        $role_folder = 'kehoach';
                    } elseif ($ma_vai_tro === 'VT04') {
                        $role_folder = 'congnhan';
                    }

                    $_SESSION['user_id'] = $user['ma_nguoi_dung'];
                    $_SESSION['ten_nguoi_dung'] = $user['ho_ten']; 
                    $_SESSION['vai_tro'] = $role_folder; 
                    $_SESSION['vai_tro_name'] = $user['ten_vai_tro'];

                    header("Location: ../$role_folder/index.php");
                    exit();
                } else {
                    $error_msg = "Mật khẩu không chính xác!";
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
<body>
    <div class="login-wrapper">
        <div class="card login-card">
            <div class="login-header">
                <div class="logo-group">
                    <div class="text-logo-wrapper">
                        <span class="logo-icon-box"><i class="fa-solid fa-robot"></i></span>
                        <span class="logo-text-brand">MFGFlow</span>
                    </div>
                </div>
                <p class="text-muted tagline">Tối ưu quy trình sản xuất, nâng tầm hiệu suất</p>
                <h1 class="text-primary login-title">ĐĂNG NHẬP HỆ THỐNG</h1>
                <p class="text-muted login-subtitle">CỔNG QUẢN LÝ ĐIỀU HÀNH SẢN XUẤT GMP</p>
            </div>

            <form action="login.php" method="POST" class="login-form">
                <?php if (!empty($error_msg)): ?>
                    <div style="background-color: #FFF5F5; color: var(--color-tertiary); border: 1px solid #FEB2B2; padding: 12px; border-radius: 4px; margin-bottom: 20px; font-size: 13px; font-weight: 600; text-align: center;">
                        <i class="fa-solid fa-triangle-exclamation" style="margin-right: 4px;"></i> <?= htmlspecialchars($error_msg) ?>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="username" class="form-label text-muted">TÊN ĐĂNG NHẬP</label>
                    <!-- Đổ dữ liệu từ Cookie vào ô input (nếu có) -->
                    <input type="text" id="username" name="username" class="form-input w-100" required value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : htmlspecialchars($saved_username) ?>">
                </div>

                <div class="form-group">
                    <div class="label-flex">
                        <label for="password" class="form-label text-muted mb-0">MẬT KHẨU</label>
                    </div>
                    <div class="password-input-group">
                        <!-- Đổ dữ liệu mật khẩu từ Cookie vào ô input (nếu có) -->
                        <input type="password" id="password" name="password" class="form-input w-100" required value="<?= htmlspecialchars($saved_password) ?>">
                        <button type="button" id="togglePassword" class="eye-btn text-muted">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-actions-row">
                    <label class="remember-checkbox">
                        <!-- Giữ trạng thái checked tùy theo việc có lưu cookie hay không -->
                        <input type="checkbox" name="remember" <?= $is_checked ? $is_checked : 'checked' ?>>
                        <span class="text-main">Ghi nhớ mật khẩu</span>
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