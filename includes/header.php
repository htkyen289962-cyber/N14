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

if (empty($user_avatar) && $user_id !== 'NV-000') {
    require_once '../config/database.php'; 
    try {
        $sys_host = $db_host ?? $servername ?? $host ?? '127.0.0.1';
        $sys_db   = $db_name ?? $dbname ?? $database ?? 'htql_sanxuat';
        $sys_user = $db_user ?? $username ?? $user ?? 'root';
        $sys_pass = $db_pass ?? $password ?? $pass ?? '';

        if (!isset($conn)) {
            $conn = new PDO("mysql:host=$sys_host;dbname=$sys_db;charset=utf8", $sys_user, $sys_pass);
        }

        $stmt = $conn->prepare("SELECT anh_dai_dien FROM nguoi_dung WHERE ma_nguoi_dung = ?");
        $stmt->execute([$user_id]);
        $avatar_db = $stmt->fetchColumn();
        if ($avatar_db) {
            $user_avatar = $avatar_db;
            $_SESSION['anh_dai_dien'] = $user_avatar; 
        }
    } catch (Exception $e) {
        // Bỏ qua lỗi
    }
}

$current_url = basename($_SERVER['REQUEST_URI']);
if (empty($current_url) || strpos($current_url, '?') !== false || is_dir($current_url)) {
    $current_url = 'index.php';
}

$menu_items = [];
switch ($role) {
    case 'admin':
        $menu_items = [
            'Tổng quan' => '../admin/admin.php',
            'Điều hành' => [
                'Phê duyệt' => '../admin/approvals.php',
                'Kế hoạch sản xuất' => '../admin/plans.php',
                'Đơn hàng sản xuất' => '../admin/orders.php',
                'Quản lý kho' => '../admin/inventory.php',
                'Phân công lao động' => '../admin/labor.php',
                'Báo cáo & phân tích' => '../admin/reports.php'
            ],
            'Quản trị' => [
                'Tài khoản & phân quyền' => '../admin/accounts.php',
                'Nhật ký hoạt động' => '../admin/activity.php',
                'Sao lưu dữ liệu' => '../admin/backup_page.php'
            ]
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
            'Lệnh có thể nhận' => "../$role/available.php",
            'Lệnh của tôi' => "../$role/tasks.php",
            'Lịch sử' => "../$role/activity.php"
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
                                    <?= htmlspecialchars($name) ?>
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
            <span class="role-pill header-db-status" id="dbStatus">Đã kết nối</span>
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass search-icon"></i>
                <input type="text" id="globalSearchInput" placeholder="Tìm kiếm nhanh...">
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
                        <a href="../auth/logout.php" class="text-tertiary logout-link">Đổi tài khoản</a>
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
    const globalSearch = document.getElementById('globalSearchInput');

    // Logic tìm kiếm toàn cục
    if (globalSearch) {
        globalSearch.addEventListener('input', function(e) {
            let keyword = e.target.value.toLowerCase();
            
            // Tìm ô input tìm kiếm cục bộ của trang hiện tại (nếu có)
            let localSearch = document.getElementById('searchInput') || document.getElementById('search');
            
            if (localSearch) {
                // Nếu trang hiện tại có bảng và ô tìm kiếm cục bộ, đồng bộ giá trị và kích hoạt lọc
                localSearch.value = keyword;
                
                // Kích hoạt sự kiện input/change để các hàm JS cục bộ (như renderTable) tự chạy
                let event = new Event('input', { bubbles: true });
                localSearch.dispatchEvent(event);
                
                // Nếu trang dùng hàm onkeyup, kích hoạt thêm
                let keyEvent = new KeyboardEvent('keyup', { bubbles: true });
                localSearch.dispatchEvent(keyEvent);
            }
        });
    }

    dropBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const dropdownMenu = this.nextElementSibling;
            document.querySelectorAll('.nav-dropdown-menu.show').forEach(menu => {
                if (menu !== dropdownMenu) menu.classList.remove('show');
            });
            dropdownMenu.classList.toggle('show');
            if (profileDropdown && profileDropdown.classList.contains('show')) {
                profileDropdown.classList.remove('show');
            }
        });
    });

    if (avatarBtn && profileDropdown) {
        avatarBtn.addEventListener('click', function(e) {
            e.stopPropagation(); 
            profileDropdown.classList.toggle('show');
            document.querySelectorAll('.nav-dropdown-menu.show').forEach(menu => menu.classList.remove('show'));
        });
    }

    document.addEventListener('click', function(e) {
        if (profileDropdown && !profileDropdown.contains(e.target) && !avatarBtn.contains(e.target)) {
            profileDropdown.classList.remove('show');
        }
        document.querySelectorAll('.nav-dropdown-menu.show').forEach(menu => {
            if (!menu.parentElement.contains(e.target)) menu.classList.remove('show');
        });
    });
});
</script>