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

if (empty($user_avatar) &&$user_id !== 'NV-000') {
    require_once '../config/database.php'; 
    try {
        // Dùng luôn biến $conn đã được tạo sẵn trong database.php
        $stmt =$conn->prepare("SELECT anh_dai_dien FROM nguoi_dung WHERE ma_nguoi_dung = ?");
        $stmt->execute([$user_id]);
        $avatar_db =$stmt->fetchColumn();
        if ($avatar_db) {
            $user_avatar =$avatar_db;
            $_SESSION['anh_dai_dien'] =$user_avatar; 
        }
    } catch (Exception $e) {
        // Bỏ qua lỗi
    }
}

// Lấy đường dẫn hiện tại để so sánh (active menu)
$current_url = basename($_SERVER['REQUEST_URI']);
if (empty($current_url) || strpos($current_url, '?') !== false || is_dir($current_url)) {
    $current_url = 'index.php';
}

// Cấu hình menu động theo từng vai trò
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
            'Tiếp nhận kế hoạch' => "../$role/tiepnhankh.php",
            'Quản lý vật tư' => "../$role/vattu.php",
            'Tra cứu BOM' => "../$role/tracuubom.php",
            'Quản lý lệnh sản xuất' => "../$role/lenhsx.php",
            'Tiến độ & Sản lượng' => "../$role/tiendo.php",
            'Quản lý kho' => [
                'Phiếu xuất kho vật tư' => "../$role/phieuxuat.php",
                'Phiếu nhập kho thành phẩm' => "../$role/phieunhap.php",
                'Tồn kho & Kiểm kê' => "../$role/tonkho.php"
            ],
            'Báo cáo thống kê' => "../$role/baocao.php"
        ];
        break;
    case 'kehoach':
        $menu_items = [
            'Tổng quan' => "../$role/index.php",
            'Tiếp nhận yêu cầu' => "../$role/tiepnhanyc.php",
            'Lập kế hoạch sản xuất' => "../$role/lapkehoach.php",
            'Quản lý vật tư' => "../$role/vattu.php",
            'Quản lý định mức BOM' => "../$role/dinhmuc.php",
            'Tra cứu hoạt động sản xuất' => [
                'Tra cứu lệnh sản xuất' => "../$role/tracuulenh.php",
                'Tra cứu tiến độ & sản lượng' => "../$role/tracuutiendo.php",
                'Tra cứu phiếu xuất/nhập kho' => "../$role/tracuukho.php"
            ],
            'Báo cáo thống kê' => "../$role/baocao.php"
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
                <span class="logo-text-brand">MFGFlow</span>
            </div>

            <div class="header-divider"></div>

            <nav class="header-nav">
                <ul>
                    <?php foreach ($menu_items as $name => $link): ?>
                        <?php if (is_array($link)): ?>
                            <li class="nav-dropdown">
                                <a class="nav-dropbtn <?= in_array($current_url, array_map('basename', $link)) ? 'active' : '' ?>">
                                    <?= htmlspecialchars($name) ?> <i class="fa-solid fa-angle-down" style="font-size: 0.8em;"></i>
                                </a>
                                <div class="nav-dropdown-menu">
                                    <?php foreach ($link as $sub_name => $sub_link): ?>
                                        <?php 
                                            $file_name_from_link = basename($sub_link);
                                            $active_class = ($current_url == $file_name_from_link) ? 'active' : ''; 
                                        ?>
                                        <a href="<?= htmlspecialchars($sub_link) ?>" class="<?= $active_class ?>">
                                            <?= htmlspecialchars($sub_name) ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </li>
                        <?php else: ?>
                            <?php 
                                $file_name_from_link = basename($link);
                                $active_class = ($current_url == $file_name_from_link) ? 'active' : ''; 
                            ?>
                            <li>
                                <a href="<?= htmlspecialchars($link) ?>" class="<?= $active_class ?>">
                                    <?= htmlspecialchars($name) ?>
                                </a>
                            </li>
                        <?php endif; ?>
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
    const dropBtns = document.querySelectorAll('.nav-dropbtn');

    // Xử lý click cho dropdown của menu cấp độ 2
    dropBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const dropdownMenu = this.nextElementSibling;
            
            // Đóng tất cả các menu xổ xuống khác đang mở
            document.querySelectorAll('.nav-dropdown-menu.show').forEach(menu => {
                if (menu !== dropdownMenu) {
                    menu.classList.remove('show');
                }
            });
            
            // Bật/tắt menu hiện tại
            dropdownMenu.classList.toggle('show');
            // Đóng menu profile nếu đang mở
            if (profileDropdown && profileDropdown.classList.contains('show')) {
                profileDropdown.classList.remove('show');
            }
        });
    });

    // Xử lý click cho Avatar Profile
    if (avatarBtn && profileDropdown) {
        avatarBtn.addEventListener('click', function(e) {
            e.stopPropagation(); 
            profileDropdown.classList.toggle('show');
            
            // Đóng tất cả các menu điều hướng đang mở
            document.querySelectorAll('.nav-dropdown-menu.show').forEach(menu => {
                menu.classList.remove('show');
            });
        });
    }

    // Đóng tất cả menu khi click ra ngoài
    document.addEventListener('click', function(e) {
        if (profileDropdown && !profileDropdown.contains(e.target) && !avatarBtn.contains(e.target)) {
            profileDropdown.classList.remove('show');
        }
        
        document.querySelectorAll('.nav-dropdown-menu.show').forEach(menu => {
            if (!menu.parentElement.contains(e.target)) {
                menu.classList.remove('show');
            }
        });
    });
});
</script>