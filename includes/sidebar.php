<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Lấy mã vai trò từ session
$ma_vai_tro = $_SESSION['ma_vai_tro'] ?? null;

// Ánh xạ menu
$menus = [];
if ($ma_vai_tro === 'VT01') {
    $menus = [
        ['Tổng quan hệ thống', 'view-dashboard'],
        ['Quản lý người dùng', 'view-users'],
    ];
} elseif ($ma_vai_tro === 'VT02') {
    $menus = [
        ['Tổng Quan Sản Xuất', 'view-dashboard'],
        ['Lệnh Sản Xuất', 'view-orders'],
        ['Nhập Xuất & Tồn Kho', 'view-inventory'],
    ];
} elseif ($ma_vai_tro === 'VT03') {
    $menus = [
        ['Tổng quan kế hoạch', 'view-dashboard'],
        ['Quản lý vật tư & sản phẩm', 'view-items'],
        ['Quản lý BOM', 'view-bom'],
    ];
} elseif ($ma_vai_tro === 'VT04') {
    $menus = [
        ['Cập nhật tiến độ ca', 'view-progress'],
    ];
}
?>

<aside class="app-sidebar p-3 d-flex flex-column position-fixed" style="min-height: 100vh; background-color: var(--primary-gray); width: 260px; z-index: 1030;">
    <!-- Logo / Tiêu đề -->
    <a class="sidebar-brand text-decoration-none mb-4 pb-3" style="border-bottom: 1px solid #e5e7eb;" href="#">
        <h5 class="fw-bold m-0 text-white" style="letter-spacing: 0.5px; font-size: 20px; text-transform: uppercase;">
            Hệ Thống Quản Lý<br>Sản Xuất
        </h5>
    </a>

    <!-- Menu Điều hướng -->
    <nav class="sidebar-nav flex-column nav mb-auto mt-2">
        <?php foreach ($menus as $index => $item): ?>
            <a
                class="nav-link text-white fw-bold mb-3 <?= $index === 0 ? 'active' : '' ?>"
                onclick="switchTab('<?= htmlspecialchars($item[1], ENT_QUOTES, 'UTF-8') ?>', this)"
                style="cursor: pointer; border-radius: 8px; padding: 14px 18px; font-size: 15px; transition: all 0.2s;"
            >
                <?= htmlspecialchars($item[0], ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>

        <?php if (empty($menus)): ?>
            <div class="text-warning small mt-3 px-3">Chưa phân quyền tài khoản.</div>
        <?php endif; ?>
    </nav>
</aside>

<style>
/* CSS Cục bộ cho Sidebar đảm bảo giống mẫu */
.sidebar-nav .nav-link {
    color: #ffffff !important;
}
.sidebar-nav .nav-link:hover {
    color: #ffffff !important;
}
.sidebar-nav .nav-link.active {
    background-color: var(--active-gold) !important;
    color: #0f172a !important;
    box-shadow: 0 4px 6px rgba(0,0,0,0.15);
}
</style>