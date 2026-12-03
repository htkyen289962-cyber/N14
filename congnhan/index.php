<?php
require_once 'require_worker.php';
$activeWorkerPage = 'overview';
$workerPageTitle = 'Tổng quan';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tổng quan sản xuất | MFGFlow</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
    <link rel="stylesheet" href="../assets/css/production.css?v=<?= filemtime(__DIR__ . '/../assets/css/production.css') ?>">
</head>
<body>
    <?php include '../includes/header.php'; ?>
            <main class="dashboard admin-dashboard worker-dashboard">
                <div class="flash-message error" id="loadError" role="alert" hidden></div>
                <div class="flash-message success" id="loadNotice" role="status" hidden></div>
                <section class="admin-page-heading">
                    <div>
                        <h1 style="font-size: 24px; font-weight: 700; color: #333;">Tổng quan</h1>
                    </div>
                    <button type="button" class="button button-outline" id="refreshWorker">Làm mới</button>
                </section>

                <section class="summary-grid admin-summary-grid" aria-label="Tổng quan ca làm">
                    <article class="summary-card">
                        <span class="summary-icon">LS</span>
                        <div><span style="font-size: 18px; font-weight: 600;">Lệnh có thể nhận</span><strong id="workerAvailableCount">—</strong><small>Đã được duyệt</small></div>
                    </article>
                    <article class="summary-card">
                        <span class="summary-icon">SX</span>
                        <div><span style="font-size: 18px; font-weight: 600;">Lệnh đang thực hiện</span><strong id="workerActiveCount">—</strong><small>Được giao cho bạn</small></div>
                    </article>
                    <article class="summary-card">
                        <span class="summary-icon">✓</span>
                        <div><span style="font-size: 18px; font-weight: 600;">Sản phẩm đạt hôm nay</span><strong id="todayGood">—</strong><small>Đã ghi nhận</small></div>
                    </article>
                    <article class="summary-card">
                        <span class="summary-icon">!</span>
                        <div><span style="font-size: 18px; font-weight: 600;">Phế phẩm hôm nay</span><strong id="todayScrap">—</strong><small>Đã ghi nhận</small></div>
                    </article>
                </section>

                <section class="overview-section" aria-labelledby="workerActionsTitle">
                    <div class="section-title">
                        <div><h2 id="workerActionsTitle" style="font-size: 18px; font-weight: 600;">Nghiệp vụ sản xuất</h2></div>
                    </div>
                    <div class="workflow-grid worker-workflow-grid">
                        <a class="workflow-card" href="available.php">
                            <span class="workflow-icon">＋</span>
                            <span class="workflow-content" style="font-size: 18px; font-weight: 600; "><strong>Lệnh có thể nhận</strong></span>
                            <strong class="workflow-value" id="availableCount">—</strong>
                            <span class="workflow-arrow" aria-hidden="true">→</span>
                        </a>
                        <a class="workflow-card" href="tasks.php">
                            <span class="workflow-icon">⚙</span>
                            <span class="workflow-content" style="font-size: 18px; font-weight: 600; "><strong>Lệnh của tôi</strong></span>
                            <strong class="workflow-value" id="activeCount">—</strong>
                            <span class="workflow-arrow" aria-hidden="true">→</span>
                        </a>
                        <a class="workflow-card" href="activity.php">
                            <span class="workflow-icon">◴</span>
                            <span class="workflow-content" style="font-size: 18px; font-weight: 600; "><strong>Lịch sử hoạt động</strong></span>
                            <strong class="workflow-value" id="activityCount">—</strong>
                            <span class="workflow-arrow" aria-hidden="true">→</span>
                        </a>
                    </div>
                </section>
            </main>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script src="../assets/js/production.js?v=<?= filemtime(__DIR__ . '/../assets/js/production.js') ?>"></script>
</body>
</html>
