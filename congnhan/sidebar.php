<?php
$activeWorkerPage = $activeWorkerPage ?? '';
$workerNavigation = [
    'CÔNG VIỆC' => [
        'overview' => ['Tổng quan', 'index.php', '▦'],
        'attendance' => ['Chấm công', 'attendance.php', '◷'],
        'available' => ['Lệnh có thể nhận', 'available.php', '＋'],
        'tasks' => ['Lệnh của tôi', 'tasks.php', '⚙'],
        'activity' => ['Lịch sử hoạt động', 'activity.php', '◴'],
    ],
];
?>
<aside class="sidebar">
    <a class="brand" href="index.php">
        <span class="brand-mark">M</span>
        <span>MFG<span class="brand-light">Flow</span></span>
    </a>
    <?php foreach ($workerNavigation as $section => $items): ?>
        <span class="sidebar-caption"><?= htmlspecialchars($section) ?></span>
        <nav class="sidebar-nav" aria-label="<?= htmlspecialchars($section) ?>">
            <?php foreach ($items as $page => $item): ?>
                <a class="<?= $activeWorkerPage === $page ? 'active' : '' ?>" href="<?= htmlspecialchars($item[1]) ?>">
                    <span aria-hidden="true"><?= htmlspecialchars($item[2]) ?></span>
                    <?= htmlspecialchars($item[0]) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endforeach; ?>
    <div class="sidebar-footer">
        <span>VAI TRÒ</span>
        <strong>Nhân viên Sản xuất</strong>
        <small>MFGFlow · cGMP-MES</small>
    </div>
</aside>
