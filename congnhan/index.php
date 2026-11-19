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
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
    <link rel="stylesheet" href="../assets/css/production.css?v=<?= filemtime(__DIR__ . '/../assets/css/production.css') ?>">
</head>
<body>
    <div class="app-shell">
        <?php include 'sidebar.php'; ?>
        <div class="workspace">
            <?php include 'topbar.php'; ?>
            <main class="dashboard admin-dashboard worker-dashboard">
                <div class="flash-message error" id="loadError" role="alert" hidden></div>
                <div class="flash-message success" id="loadNotice" role="status" hidden></div>
                <section class="admin-page-heading">
                    <div>
                        <span class="eyebrow"><span>USE CASE · NHÂN VIÊN SẢN XUẤT</span></span>
                        <h1>Tổng quan công việc</h1>
                        <p>Xin chào, <?= htmlspecialchars((string) ($_SESSION['ten_nguoi_dung'] ?? '')); ?>. Theo dõi ca làm và tiến độ sản xuất của bạn.</p>
                    </div>
                    <button type="button" class="button button-outline" id="refreshWorker">Làm mới</button>
                </section>

                <section class="summary-grid admin-summary-grid" aria-label="Tổng quan ca làm">
                    <article class="summary-card">
                        <span class="summary-icon">LS</span>
                        <div><span>Lệnh có thể nhận</span><strong id="workerAvailableCount">—</strong><small>Đã được duyệt</small></div>
                    </article>
                    <article class="summary-card">
                        <span class="summary-icon">SX</span>
                        <div><span>Lệnh đang thực hiện</span><strong id="workerActiveCount">—</strong><small>Được giao cho bạn</small></div>
                    </article>
                    <article class="summary-card">
                        <span class="summary-icon">✓</span>
                        <div><span>Sản phẩm đạt hôm nay</span><strong id="todayGood">—</strong><small>Đã ghi nhận</small></div>
                    </article>
                    <article class="summary-card">
                        <span class="summary-icon">!</span>
                        <div><span>Phế phẩm hôm nay</span><strong id="todayScrap">—</strong><small>Đã ghi nhận</small></div>
                    </article>
                </section>

                <section class="overview-section" aria-labelledby="workerActionsTitle">
                    <div class="section-title">
                        <div><span class="eyebrow">CHỨC NĂNG THEO USE CASE</span><h2 id="workerActionsTitle">Nghiệp vụ sản xuất</h2></div>
                    </div>
                    <div class="workflow-grid worker-workflow-grid">
                        <a class="workflow-card" href="attendance.php">
                            <span class="workflow-icon">◷</span>
                            <span class="workflow-content"><strong>Chấm công</strong><small id="attendanceSummary">Đang tải trạng thái ca hôm nay...</small></span>
                            <span class="workflow-arrow" aria-hidden="true">→</span>
                        </a>
                        <a class="workflow-card" href="available.php">
                            <span class="workflow-icon">＋</span>
                            <span class="workflow-content"><strong>Lệnh có thể nhận</strong><small>Chỉ hiển thị lệnh sản xuất đã được duyệt.</small></span>
                            <strong class="workflow-value" id="availableCount">—</strong>
                            <span class="workflow-arrow" aria-hidden="true">→</span>
                        </a>
                        <a class="workflow-card" href="tasks.php">
                            <span class="workflow-icon">⚙</span>
                            <span class="workflow-content"><strong>Lệnh của tôi</strong><small>Ghi nhận sản lượng đạt và phế phẩm theo ca.</small></span>
                            <strong class="workflow-value" id="activeCount">—</strong>
                            <span class="workflow-arrow" aria-hidden="true">→</span>
                        </a>
                        <a class="workflow-card" href="activity.php">
                            <span class="workflow-icon">◴</span>
                            <span class="workflow-content"><strong>Lịch sử hoạt động</strong><small>Nhật ký riêng của tài khoản nhân viên.</small></span>
                            <strong class="workflow-value" id="activityCount">—</strong>
                            <span class="workflow-arrow" aria-hidden="true">→</span>
                        </a>
                    </div>
                </section>
            </main>
        </div>
    </div>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script src="../assets/js/production.js?v=<?= filemtime(__DIR__ . '/../assets/js/production.js') ?>"></script>
</body>
</html>
