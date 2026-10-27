
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$userName = (string) (
    $_SESSION['ho_ten'] ??
    $_SESSION['ten_dang_nhap'] ??
    'Người dùng'
);

$userCode = (string) ($_SESSION['ma_nguoi_dung'] ?? '');
$roleName = (string) (
    $_SESSION['ten_vai_tro'] ??
    $_SESSION['vai_tro'] ??
    ''
);

$roleId = $_SESSION['ma_vai_tro'] ?? null;
$currentPage = basename($_SERVER['PHP_SELF']);

$roleKey = mb_strtolower(
    trim($roleName),
    'UTF-8'
);

$menusByRole = [
    'admin' => [
        ['Tổng quan hệ thống', 'admin.php'],
        ['Quản lý người dùng', 'admin.php#users'],
    ],
    'manager' => [
        ['Tổng quan sản xuất', 'manager.php'],
        ['Lệnh sản xuất', 'manager.php#orders'],
        ['Nhập xuất & tồn kho', 'manager.php#inventory'],
    ],
    'planner' => [
        ['Tổng quan kế hoạch', 'planner.php'],
        ['Quản lý vật tư & sản phẩm', 'planner.php#items'],
        ['Quản lý BOM', 'planner.php#bom'],
    ],
    'production' => [
        ['Cập nhật tiến độ ca', 'production.php'],
    ],
];

/*
 * CẦN ĐỐI CHIẾU MÃ VAI TRÒ VỚI CSDL THỰC TẾ.
 * Các mã 1, 2, 3, 4 dưới đây chỉ là ví dụ.
 * Nếu CSDL dùng mã khác, hãy sửa lại bảng ánh xạ này.
 */
$roleById = [
    'VT01' => 'admin',
    'VT02' => 'manager',
    'VT03' => 'planner',
    'VT04' => 'production',
];

$roleKeyById = $roleById[(string) $roleId] ?? null;

if ($roleKeyById !== null) {
    $roleKey = $roleKeyById;
} elseif (
    mb_strpos($roleKey, 'quản trị') !== false ||
    mb_strpos($roleKey, 'admin') !== false
) {
    $roleKey = 'admin';
} elseif (
    mb_strpos($roleKey, 'quản đốc') !== false ||
    mb_strpos($roleKey, 'manager') !== false
) {
    $roleKey = 'manager';
} elseif (
    mb_strpos($roleKey, 'kế hoạch') !== false ||
    mb_strpos($roleKey, 'planner') !== false
) {
    $roleKey = 'planner';
} elseif (
    mb_strpos($roleKey, 'sản xuất') !== false ||
    mb_strpos($roleKey, 'production') !== false
) {
    $roleKey = 'production';
}

$items = $menusByRole[$roleKey] ?? [];

/*
 * Tạo chữ viết tắt từ tên người dùng.
 */
$initials = '';

foreach (preg_split('/\s+/u', trim($userName)) as $part) {
    if ($part !== '') {
        $initials .= mb_substr($part, 0, 1, 'UTF-8');
    }
}

$initials = mb_strtoupper(
    mb_substr($initials, 0, 2, 'UTF-8'),
    'UTF-8'
);
?>

<aside class="app-sidebar">
    <a class="sidebar-brand" href="<?= htmlspecialchars($items[0][1] ?? '#', ENT_QUOTES, 'UTF-8') ?>">
        <div class="brand-mark">MES</div>

        <div class="brand-text">
            <strong>HỆ THỐNG QUẢN LÝ SẢN XUẤT</strong>
            <small>SMART MES</small>
        </div>
    </a>

    <nav class="sidebar-nav" aria-label="Điều hướng chính">
        <?php foreach ($items as $index => $item): ?>
            <?php
            $targetPage = basename(
                parse_url($item[1], PHP_URL_PATH) ?: ''
            );

            $isActive = ($currentPage === $targetPage && $index === 0);
            ?>
            <a
                class="sidebar-link <?= $isActive ? 'active' : '' ?>"
                href="<?= htmlspecialchars($item[1], ENT_QUOTES, 'UTF-8') ?>"
            >
                <span class="nav-dot"></span>
                <span><?= htmlspecialchars($item[0], ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        <?php endforeach; ?>

        <?php if (empty($items)): ?>
            <div class="sidebar-empty">
                Chưa xác định được vai trò tài khoản.
            </div>
        <?php endif; ?>
    </nav>

    <div class="sidebar-user">
        <div class="dropdown">
            <button
                class="user-summary"
                type="button"
                data-bs-toggle="dropdown"
                aria-expanded="false"
            >
                <span class="user-avatar">
                    <?= htmlspecialchars($initials ?: 'ND', ENT_QUOTES, 'UTF-8') ?>
                </span>

                <span class="user-summary-text">
                    <strong><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></strong>
                    <small><?= htmlspecialchars($roleName ?: 'Tài khoản', ENT_QUOTES, 'UTF-8') ?></small>
                </span>

                <span class="user-chevron">⌃</span>
            </button>

            <ul class="dropdown-menu dropdown-menu-dark-custom w-100 mb-2 p-2">
                <li class="user-detail">
                    <strong><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></strong>
                    <small><?= htmlspecialchars($userCode, ENT_QUOTES, 'UTF-8') ?></small>
                </li>

                <li>
                    <a class="dropdown-item" href="profile.php">
                        Thông tin cá nhân
                    </a>
                </li>

                <li>
                    <a class="dropdown-item logout-link" href="../auth/logout.php">
                        Đăng xuất
                    </a>
                </li>
            </ul>
        </div>
    </div>
</aside>
