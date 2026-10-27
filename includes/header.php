
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$headerTitle = $headerTitle ?? 'Tổng quan hệ thống';
$headerUserName = (string) ($_SESSION['ho_ten'] ?? $_SESSION['ten_dang_nhap'] ?? 'Người dùng');
$headerRoleName = (string) ($_SESSION['ten_vai_tro'] ?? $_SESSION['vai_tro'] ?? 'Tài khoản');

$headerInitials = '';
foreach (preg_split('/\s+/u', trim($headerUserName)) as $part) {
    if ($part !== '') {
        $headerInitials .= mb_substr($part, 0, 1, 'UTF-8');
    }
}
$headerInitials = mb_strtoupper(
    mb_substr($headerInitials, 0, 2, 'UTF-8'),
    'UTF-8'
);
?>

<header class="app-header">
    <div class="header-page-title">
        <h1><?= htmlspecialchars($headerTitle, ENT_QUOTES, 'UTF-8') ?></h1>
        <p>SMART MES · Hệ thống quản lý sản xuất</p>
    </div>

    <div class="header-user">
        <div class="header-user-info">
            <strong><?= htmlspecialchars($headerUserName, ENT_QUOTES, 'UTF-8') ?></strong>
            <small><?= htmlspecialchars($headerRoleName, ENT_QUOTES, 'UTF-8') ?></small>
        </div>

        <div class="header-avatar">
            <?= htmlspecialchars($headerInitials ?: 'ND', ENT_QUOTES, 'UTF-8') ?>
        </div>
    </div>
</header>
