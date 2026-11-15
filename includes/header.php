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
// Nếu đang ở thư mục gốc của phân quyền (chưa có tên file), mặc định là index.php
if (empty($current_url) || strpos($current_url, '?') !== false || is_dir($current_url)) {
    $current_url = 'index.php';
}

// Cấu hình menu động theo từng vai trò (Bao gồm Tên chức năng và Đường dẫn file)
$menu_items = [];
switch ($role) {
    case 'admin':
        $menu_items = [
            'Tổng quan' => 'index.php',
            'Vật tư' => 'vattu.php',
            'Định mức (BOM)' => 'bom.php',
            'Lệnh SX' => 'lenhsx.php',
            'Tiến độ' => 'tiendo.php',
            'Kho' => 'kho.php',
            'Báo cáo' => 'baocao.php',
            'Quản trị' => 'quantri.php'
        ];
        break;
    case 'quandoc':
        $menu_items = [
            'Tổng quan' => 'index.php',
            'Vật tư' => 'vattu.php',
            'Tra cứu BOM' => 'tracuubom.php',
            'Lệnh SX' => 'lenhsx.php',
            'Tiến độ' => 'tiendo.php',
            'Kho' => 'kho.php',
            'Báo cáo' => 'baocao.php'
        ];
        break;
    case 'kehoach':
        $menu_items = [
            'Tổng quan' => 'index.php',
            'Vật tư' => 'vattu.php',
            'Định mức' => 'dinhmuc.php',
            'Tra cứu SX' => 'tracuusx.php',
            'Báo cáo' => 'baocao.php'
        ];
        break;
    case 'congnhan':
        $menu_items = [
            'Tổng quan' => 'index.php',
            'Tra cứu vật tư' => 'tracuuvt.php',
            'Tra cứu BOM' => 'tracuubom.php',
            'Lệnh SX' => 'lenhsx.php',
            'Cập nhật tiến độ' => 'capnhattiendo.php',
            'Lịch sử' => 'lichsu.php'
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
                            // Kiểm tra nếu link của menu khớp với trang hiện tại thì gán class 'active'
                            $active_class = ($current_url == $link) ? 'active' : ''; 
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