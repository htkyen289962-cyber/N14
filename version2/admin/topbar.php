<?php
$adminPageTitle = $adminPageTitle ?? 'Quản trị';
$adminUserName = (string) ($_SESSION['ten_nguoi_dung'] ?? 'Quản trị viên');
$adminUserRole = (string) ($_SESSION['vai_tro_name'] ?? 'Quản trị viên');
if (strtoupper((string) ($_SESSION['vai_tro'] ?? '')) === 'VT01') {
    $adminUserRole = 'Quản trị viên (đại diện Giám đốc)';
}
$adminUserInitial = function_exists('mb_substr')
    ? mb_substr($adminUserName, 0, 1, 'UTF-8')
    : substr($adminUserName, 0, 1);
?>
<header class="site-header">
    <div class="topbar">
        <span class="breadcrumb">ADMIN <span aria-hidden="true">/</span> <?= htmlspecialchars($adminPageTitle) ?></span>
        <?php if (!empty($adminShowSearch)): ?>
            <label class="global-search">
                <span aria-hidden="true">⌕</span>
                <input id="globalSearch" type="search" placeholder="Tìm tài khoản..." aria-label="Tìm kiếm tài khoản">
            </label>
        <?php endif; ?>
        <span class="role-pill" id="headerRole"><?= htmlspecialchars($adminUserRole) ?></span>
        <a class="header-avatar" id="headerAvatar" href="../auth/profile.php" aria-label="Hồ sơ Admin"><?= htmlspecialchars($adminUserInitial) ?></a>
        <a class="button button-outline" href="../auth/logout.php">Đổi tài khoản</a>
    </div>
    <div class="system-bar">
        <span>VAI TRÒ: <b id="systemRole"><?= htmlspecialchars($adminUserRole) ?></b></span>
        <span>TRẠNG THÁI: <b class="online" id="dbStatus">Đã kết nối</b></span>
    </div>
</header>
