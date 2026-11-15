<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Lấy thông tin từ session
$role = $_SESSION['vai_tro'] ?? 'congnhan';
$role_name = $_SESSION['vai_tro_name'] ?? 'Nhân viên';
$user_id = $_SESSION['user_id'] ?? 'NV-000';
$user_name = $_SESSION['ten_nguoi_dung'] ?? 'Người dùng hệ thống';
$user_avatar = $_SESSION['anh_dai_dien'] ?? '';

// Lấy đường dẫn hiện tại để so sánh (active menu)
$current_url = basename($_SERVER['REQUEST_URI']);
if (empty($current_url) || strpos($current_url, '?') !== false || is_dir($current_url)) {
    $current_url = 'index.php';
}

// Cấu hình menu động theo từng vai trò
// LƯU Ý SỬA LỖI: Thêm "../$role/" vào trước tên file để đảm bảo link luôn trỏ về đúng thư mục của vai trò hiện tại
$menu_items = [];
switch ($role) {
    case 'admin':
        $menu_items = [
            'Tổng quan' => "../$role/index.php",
            'Vật tư' => "../$role/vattu.php",
            'Định mức (BOM)' => "../$role/bom.php",
            'Lệnh SX' => "../$role/lenhsx.php",
            'Tiến độ' => "../$role/tiendo.php",
            'Kho' => "../$role/kho.php",
            'Báo cáo' => "../$role/baocao.php",
            'Quản trị' => "../$role/quantri.php"
        ];
        break;
    case 'quandoc':
        $menu_items = [
            'Tổng quan' => "../$role/index.php",
            'Vật tư' => "../$role/vattu.php",
            'Tra cứu BOM' => "../$role/tracuubom.php",
            'Lệnh SX' => "../$role/lenhsx.php",
            'Tiến độ' => "../$role/tiendo.php",
            'Kho' => "../$role/kho.php",
            'Báo cáo' => "../$role/baocao.php"
        ];
        break;
    case 'kehoach':
        $menu_items = [
            'Tổng quan' => "../$role/index.php",
            'Vật tư' => "../$role/vattu.php",
            'Định mức' => "../$role/dinhmuc.php",
            'Tra cứu SX' => "../$role/tracuusx.php",
            'Báo cáo' => "../$role/baocao.php"
        ];
        break;
    case 'congnhan':
        $menu_items = [
            'Tổng quan' => "../$role/index.php",
            'Tra cứu vật tư' => "../$role/tracuuvt.php",
            'Tra cứu BOM' => "../$role/tracuubom.php",
            'Lệnh SX' => "../$role/lenhsx.php",
            'Cập nhật tiến độ' => "../$role/capnhattiendo.php",
            'Lịch sử' => "../$role/lichsu.php"
        ];
        break;
}
?>

<header class="main-header">
    <div class="header-top">
        <div class="header-left">
            <div class="text-logo-wrapper logo-header">
                <span class="logo-icon-box"><i class="fa-solid fa-robot"></i></span>
                <span class="logo-text-brand">MFGFlow</span>
            </div>

            <div class="header-divider"></div>

            <nav class="header-nav">
                <ul>
                    <?php foreach ($menu_items as $name => $link): ?>
                        <?php 
                            // Lấy tên file thực tế từ link (ví dụ: từ "../admin/index.php" lấy ra "index.php")
                            $file_name_from_link = basename($link);
                            // So sánh tên file với trang hiện tại để gán class active
                            $active_class = ($current_url == $file_name_from_link) ? 'active' : ''; 
                        ?>
                        <li>
                            <a href="<?= htmlspecialchars($link) ?>" class="<?= $active_class ?>">
                                <?= htmlspecialchars($name) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </div>

        <div class="header-right">
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass search-icon"></i>
                <input type="text" placeholder="Tìm kiếm...">
            </div>
            
            <div class="profile-dropdown-wrapper">
                <div class="user-avatar" id="avatarBtn" style="overflow: hidden; display: flex; align-items: center; justify-content: center; padding: 0;">
                    <?php if (!empty($user_avatar)): ?>
                        <img src="../assets/image/avatars/<?= htmlspecialchars($user_avatar) ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                    <?php else: ?>
                        <i class="fa-solid fa-user"></i>
                    <?php endif; ?>
                </div>
                
                <div class="profile-dropdown-menu" id="profileDropdown">
                    <div class="profile-info">
                        <div class="profile-name"><?= htmlspecialchars($user_name) ?></div>
                        <div class="profile-id">Mã NV: <?= htmlspecialchars($user_id) ?></div>
                        <div class="profile-role">Vai trò: <?= htmlspecialchars($role_name) ?></div>
                    </div>
                    <div class="profile-links">
                        <a href="../auth/profile.php">Thông tin cá nhân</a>
                        <a href="../auth/logout.php" class="text-tertiary logout-link">Đăng xuất</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const avatarBtn = document.getElementById('avatarBtn');
    const profileDropdown = document.getElementById('profileDropdown');

    if (avatarBtn && profileDropdown) {
        avatarBtn.addEventListener('click', function(e) {
            e.stopPropagation(); 
            profileDropdown.classList.toggle('show');
        });

        document.addEventListener('click', function(e) {
            if (!profileDropdown.contains(e.target) && !avatarBtn.contains(e.target)) {
                profileDropdown.classList.remove('show');
            }
        });
    }
});
</script>