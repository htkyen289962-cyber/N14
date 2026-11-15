<?php
require_once '../config/session.php';
require_once '../config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// Đường dẫn lưu ảnh avatar
$upload_dir = '../assets/image/avatars/';

// XỬ LÝ KHI FORM ĐƯỢC SUBMIT (Cập nhật thông tin hoặc đổi mật khẩu)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    // Lấy thông tin user hiện tại để kiểm tra
    $stmt = $conn->prepare("SELECT * FROM nguoi_dung WHERE ma_nguoi_dung = :ma_nguoi_dung");
    $stmt->execute([':ma_nguoi_dung' => $user_id]);
    $current_user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($action === 'update_profile') {
        $ho_ten = trim($_POST['ho_ten'] ?? '');
        $so_dien_thoai = trim($_POST['so_dien_thoai'] ?? '');
        
        // Khởi tạo tên ảnh mới là ảnh hiện tại (nếu không upload ảnh mới)
        $anh_dai_dien = $current_user['anh_dai_dien'] ?? '';

        // Xử lý upload ảnh nếu có file được chọn
        if (isset($_FILES['anh_dai_dien']) && $_FILES['anh_dai_dien']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['anh_dai_dien']['tmp_name'];
            $file_name = $_FILES['anh_dai_dien']['name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            // Các đuôi file cho phép
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_ext, $allowed_exts)) {
                // Đổi tên file để tránh trùng lặp (ví dụ: avatar_ND001_169000.jpg)
                $new_file_name = 'avatar_' . $user_id . '_' . time() . '.' . $file_ext;
                $upload_path = $upload_dir . $new_file_name;

                if (move_uploaded_file($file_tmp, $upload_path)) {
                    $anh_dai_dien = $new_file_name; // Cập nhật tên ảnh để lưu vào DB
                    
                    // Xóa ảnh cũ nếu có (để tránh rác server)
                    if (!empty($current_user['anh_dai_dien']) && file_exists($upload_dir . $current_user['anh_dai_dien'])) {
                        unlink($upload_dir . $current_user['anh_dai_dien']);
                    }
                } else {
                    $error_msg = "Lỗi khi lưu file ảnh vào máy chủ!";
                }
            } else {
                $error_msg = "Chỉ chấp nhận file ảnh định dạng JPG, JPEG, PNG, GIF.";
            }
        }

        // Nếu không có lỗi gì trong quá trình upload (hoặc không upload), tiến hành lưu DB
        if (empty($error_msg) && !empty($ho_ten)) {
            try {
                $sql = "UPDATE nguoi_dung SET ho_ten = :ho_ten, so_dien_thoai = :so_dien_thoai, anh_dai_dien = :anh_dai_dien WHERE ma_nguoi_dung = :ma_nguoi_dung";
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    ':ho_ten' => $ho_ten,
                    ':so_dien_thoai' => $so_dien_thoai,
                    ':anh_dai_dien' => $anh_dai_dien,
                    ':ma_nguoi_dung' => $user_id
                ]);

                // Cập nhật Session
                $_SESSION['ten_nguoi_dung'] = $ho_ten;
                $_SESSION['anh_dai_dien'] = $anh_dai_dien; // Lưu thêm tên ảnh vào session nếu muốn dùng ở header sau này

                $success_msg = "Cập nhật thông tin cá nhân thành công!";
            } catch (PDOException $e) {
                $error_msg = "Lỗi cập nhật CSDL: " . $e->getMessage();
            }
        } elseif (empty($ho_ten)) {
            $error_msg = "Họ tên không được để trống!";
        }
    } 
    elseif ($action === 'change_password') {
        $old_password = $_POST['old_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (password_verify($old_password, $current_user['mat_khau']) || $old_password === $current_user['mat_khau']) {
            if (!empty($new_password) && $new_password === $confirm_password) {
                try {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    $sql = "UPDATE nguoi_dung SET mat_khau = :mat_khau WHERE ma_nguoi_dung = :ma_nguoi_dung";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([
                        ':mat_khau' => $hashed_password,
                        ':ma_nguoi_dung' => $user_id
                    ]);
                    $success_msg = "Đổi mật khẩu thành công!";
                } catch (PDOException $e) {
                    $error_msg = "Lỗi cập nhật CSDL: " . $e->getMessage();
                }
            } else {
                $error_msg = "Mật khẩu mới không khớp hoặc bị bỏ trống!";
            }
        } else {
            $error_msg = "Mật khẩu hiện tại không chính xác!";
        }
    }
}

// LẤY DỮ LIỆU ĐỔ RA GIAO DIỆN LẦN MỚI NHẤT
try {
    $sql = "SELECT nd.*, vt.ten_vai_tro 
            FROM nguoi_dung nd 
            INNER JOIN vai_tro vt ON nd.ma_vai_tro = vt.ma_vai_tro 
            WHERE nd.ma_nguoi_dung = :ma_nguoi_dung";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':ma_nguoi_dung' => $user_id]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Lỗi truy xuất dữ liệu: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ sơ cá nhân - MFGFlow</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
    
    <style>
        .profile-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            align-items: start;
        }
        .form-group label {
            font-weight: 600;
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 6px;
            display: block;
        }
        .form-group input:disabled {
            background-color: #F1F5F9;
            color: #94A3B8;
            cursor: not-allowed;
        }
        .alert {
            padding: 12px 16px;
            border-radius: 4px;
            margin-bottom: 24px;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .alert-success {
            background-color: #F0FDF4;
            color: #166534;
            border: 1px solid #BBF7D0;
        }
        .alert-error {
            background-color: #FEF2F2;
            color: #991B1B;
            border: 1px solid #FECACA;
        }
        
        /* CSS riêng cho Avatar */
        .avatar-upload-box {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 24px;
            border-bottom: 1px dashed var(--border-color);
        }
        .avatar-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            background-color: #E2E8F0;
            margin-bottom: 12px;
            border: 3px solid #FFFFFF;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }
        .file-input-wrapper input[type=file] {
            font-size: 100px;
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            cursor: pointer;
        }
    </style>
</head>
<body>

    <?php include '../includes/header.php'; ?>

    <main style="padding: 24px; max-width: 1200px; margin: 0 auto;">
        
        <h2 class="text-primary" style="margin-bottom: 24px;">
            <i class="fa-regular fa-id-card"></i> THÔNG TIN CÁ NHÂN
        </h2>

        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success_msg) ?></div>
        <?php endif; ?>
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>

        <div class="profile-container">
            <!-- CỘT 1: THÔNG TIN CÁ NHÂN -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Cập nhật hồ sơ</h3>
                </div>
                <div class="card-body">
                    <!-- Thêm enctype="multipart/form-data" để up file -->
                    <form action="profile.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <!-- Khu vực Upload Avatar -->
                        <div class="avatar-upload-box">
                            <?php 
                                $avatar_src = !empty($user_data['anh_dai_dien']) 
                                    ? '../assets/image/avatars/' . $user_data['anh_dai_dien'] 
                                    : 'https://placehold.co/100x100?text=Avatar'; 
                            ?>
                            <img src="<?= htmlspecialchars($avatar_src) ?>" alt="Avatar" class="avatar-preview" id="avatarPreview">
                            
                            <div class="file-input-wrapper btn btn-white">
                                <i class="fa-solid fa-camera" style="margin-right: 6px;"></i> Đổi ảnh đại diện
                                <!-- Input file ẩn -->
                                <input type="file" name="anh_dai_dien" id="anh_dai_dien" accept="image/png, image/jpeg, image/gif" onchange="previewImage(this)">
                            </div>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 16px;">
                            <label>Mã nhân viên (Chỉ xem)</label>
                            <input type="text" class="form-input" style="width: 100%;" value="<?= htmlspecialchars($user_data['ma_nguoi_dung']) ?>" disabled>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 16px;">
                            <label>Tên đăng nhập (Chỉ xem)</label>
                            <input type="text" class="form-input" style="width: 100%;" value="<?= htmlspecialchars($user_data['ten_dang_nhap']) ?>" disabled>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 16px;">
                            <label>Vai trò hệ thống (Chỉ xem)</label>
                            <input type="text" class="form-input" style="width: 100%;" value="<?= htmlspecialchars($user_data['ten_vai_tro']) ?>" disabled>
                        </div>

                        <div class="form-group" style="margin-bottom: 16px;">
                            <label>Họ và tên</label>
                            <input type="text" name="ho_ten" class="form-input" style="width: 100%;" value="<?= htmlspecialchars($user_data['ho_ten']) ?>" required>
                        </div>

                        <div class="form-group" style="margin-bottom: 24px;">
                            <label>Số điện thoại</label>
                            <input type="text" name="so_dien_thoai" class="form-input" style="width: 100%;" value="<?= htmlspecialchars($user_data['so_dien_thoai'] ?? '') ?>">
                        </div>

                        <button type="submit" class="btn btn-dark-blue" style="width: 100%; padding: 12px;">
                            <i class="fa-solid fa-floppy-disk"></i> Lưu thông tin
                        </button>
                    </form>
                </div>
            </div>

            <!-- CỘT 2: ĐỔI MẬT KHẨU -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Đổi mật khẩu</h3>
                </div>
                <div class="card-body">
                    <form action="profile.php" method="POST">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group" style="margin-bottom: 16px;">
                            <label>Mật khẩu hiện tại</label>
                            <input type="password" name="old_password" class="form-input" style="width: 100%;" required>
                        </div>

                        <div class="form-group" style="margin-bottom: 16px;">
                            <label>Mật khẩu mới</label>
                            <input type="password" name="new_password" class="form-input" style="width: 100%;" required>
                        </div>

                        <div class="form-group" style="margin-bottom: 24px;">
                            <label>Xác nhận mật khẩu mới</label>
                            <input type="password" name="confirm_password" class="form-input" style="width: 100%;" required>
                        </div>

                        <button type="submit" class="btn btn-red" style="width: 100%; padding: 12px;">
                            <i class="fa-solid fa-key"></i> Đổi mật khẩu
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </main>

    <!-- Script hiển thị trước ảnh khi vừa chọn file xong -->
    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('avatarPreview').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>