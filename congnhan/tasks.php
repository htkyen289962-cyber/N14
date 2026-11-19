<?php
require_once 'require_worker.php';
$activeWorkerPage = 'tasks';
$workerPageTitle = 'Lệnh của tôi';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lệnh của tôi | MFGFlow</title>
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
                        <span class="eyebrow"><span>NHÂN VIÊN SẢN XUẤT · THỰC HIỆN LỆNH</span></span>
                        <h1>Lệnh sản xuất của tôi</h1>
                        <p>Ghi nhận sản phẩm đạt, phế phẩm và ca làm việc cho từng lệnh đã nhận.</p>
                    </div>
                    <button type="button" class="button button-outline" id="refreshWorker">Làm mới</button>
                </section>
                <section class="panel worker-page-panel">
                    <div class="panel-heading">
                        <div><h2>Lệnh đang thực hiện</h2><p><strong id="activeCount">—</strong> lệnh được giao cho bạn.</p></div>
                    </div>
                    <div class="worker-order-list" id="myOrders"><div class="worker-empty">Đang tải công việc...</div></div>
                </section>
            </main>
        </div>
    </div>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script src="../assets/js/production.js?v=<?= filemtime(__DIR__ . '/../assets/js/production.js') ?>"></script>
</body>
</html>
