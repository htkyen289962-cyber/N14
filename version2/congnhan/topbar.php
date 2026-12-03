<?php
$workerPageTitle = $workerPageTitle ?? 'Sản xuất';
$workerName = (string) ($_SESSION['ten_nguoi_dung'] ?? 'Nhân viên sản xuất');
$workerRoleName = (string) ($_SESSION['vai_tro_name'] ?? 'Nhân viên Sản xuất');
$workerInitial = function_exists('mb_substr')
    ? mb_substr($workerName, 0, 1, 'UTF-8')
    : substr($workerName, 0, 1);
?>
<header class="site-header">
    <div class="topbar">
        <span class="breadcrumb">NHÂN VIÊN SẢN XUẤT <span aria-hidden="true">/</span> <?= htmlspecialchars($workerPageTitle) ?></span>
        <span class="role-pill" id="headerRole"><?= htmlspecialchars($workerRoleName) ?></span>
        <a class="header-avatar" href="../auth/profile.php" aria-label="Hồ sơ cá nhân"><?= htmlspecialchars($workerInitial) ?></a>
        <a class="button button-outline" href="../auth/logout.php">Đổi tài khoản</a>
    </div>
    <div class="system-bar">
        <span>VAI TRÒ: <b id="systemRole"><?= htmlspecialchars($workerRoleName) ?></b></span>
        <span>TRẠNG THÁI: <b class="online" id="dbStatus">Đang kết nối...</b></span>
    </div>
</header>
