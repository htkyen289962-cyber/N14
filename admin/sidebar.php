<?php
$activeAdminPage = $activeAdminPage ?? '';
$adminNavigation = [
    'ĐIỀU HÀNH' => [
        'overview' => ['Tổng quan', 'admin.php', '▦'],
        'approvals' => ['Phê duyệt', 'approvals.php', '✓'],
        'plans' => ['Kế hoạch sản xuất', 'plans.php', '▤'],
        'orders' => ['Đơn hàng sản xuất', 'orders.php', '▧'],
        'inventory' => ['Quản lý kho', 'inventory.php', '▣'],
        'labor' => ['Phân công lao động', 'labor.php', '⇄'],
        'reports' => ['Phân tích & báo cáo', 'reports.php', '▥'],
    ],
    'QUẢN TRỊ' => [
        'accounts' => ['Tài khoản & phân quyền', 'accounts.php', '♙'],
        'activity' => ['Nhật ký hoạt động', 'activity.php', '◴'],
        'backup' => ['Sao lưu dữ liệu', 'backup_page.php', '▧'],
    ],
];
?>
<aside class="sidebar">
    <a class="brand" href="admin.php">
        <span class="brand-mark">M</span>
        <span>MFG<span class="brand-light">Flow</span></span>
    </a>
    <?php foreach ($adminNavigation as $section => $items): ?>
        <span class="sidebar-caption"><?= htmlspecialchars($section) ?></span>
        <nav class="sidebar-nav" aria-label="<?= htmlspecialchars($section) ?>">
            <?php foreach ($items as $page => $item): ?>
                <a class="<?= $activeAdminPage === $page ? 'active' : '' ?>" href="<?= htmlspecialchars($item[1]) ?>">
                    <span aria-hidden="true"><?= htmlspecialchars($item[2]) ?></span>
                    <?= htmlspecialchars($item[0]) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endforeach; ?>
    <div class="sidebar-footer">
        <span>HỆ THỐNG</span>
        <strong>MFGFlow · cGMP-MES</strong>
        <small>Quản trị sản xuất</small>
    </div>
</aside>
