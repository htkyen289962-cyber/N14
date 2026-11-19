<?php
require_once 'require_worker.php';
$activeWorkerPage = 'activity';
$workerPageTitle = 'Lịch sử hoạt động';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch sử hoạt động | MFGFlow</title>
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
                        <span class="eyebrow"><span>NHÂN VIÊN SẢN XUẤT · NHẬT KÝ CÁ NHÂN</span></span>
                        <h1>Lịch sử hoạt động</h1>
                        <p>Chỉ hiển thị các thao tác do tài khoản nhân viên sản xuất hiện tại thực hiện.</p>
                    </div>
                    <button type="button" class="button button-outline" id="refreshWorker">Làm mới</button>
                </section>
                <section class="panel worker-page-panel worker-activity">
                    <div class="panel-heading">
                        <div><h2>Hoạt động gần đây</h2><p><strong id="activityCount">—</strong> hoạt động được ghi nhận.</p></div>
                    </div>
                    <div class="worker-activity-list" id="activityList"><div class="worker-empty">Đang tải lịch sử...</div></div>
                </section>
            </main>
        </div>
    </div>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script src="../assets/js/production.js?v=<?= filemtime(__DIR__ . '/../assets/js/production.js') ?>"></script>
</body>
</html>
