<?php
require_once 'require_worker.php';
$activeWorkerPage = 'available';
$workerPageTitle = 'Lệnh được phân công';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lệnh được phân công</title>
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
                        <h1>Lệnh sản xuất được phân công</h1>
                    </div>
                    <button type="button" class="button button-outline" id="refreshWorker">Làm mới</button>
                </section>
                <section class="panel worker-page-panel">
                    <div class="panel-heading">
                        <div>
                            <h2>Danh sách lệnh chờ nhận</h2>
                            <p><strong id="availableCount">—</strong> lệnh được phân công cho bạn.</p>
                        </div>
                    </div>

                    <div class="worker-filter-bar">
                        <div class="worker-filter-controls">
                            <label class="worker-filter-field" for="filterStatusSelect">
                                <span>Trạng thái</span>
                                <select id="filterStatusSelect" aria-label="Chọn trạng thái lệnh">
                                    <option value="">Tất cả</option>
                                    <option value="pending">Chờ nhận</option>
                                    <option value="in_progress">Đang thực hiện</option>
                                    <option value="completed">Hoàn thành</option>
                                </select>
                            </label>

                            <label class="worker-filter-field" for="filterDateInput">
                                <span>Ngày</span>
                                <input type="date" id="filterDateInput" aria-label="Chọn ngày lệnh">
                            </label>
                        </div>

                         <button type="button" class="button button-outline button-small" id="resetAvailableFilter">Xóa lọc</button>
                    </div>

                    <div class="worker-order-list" id="availableOrders"><div class="worker-empty">Đang tải lệnh sản xuất...</div></div>
                </section>
            </main>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script src="../assets/js/production.js?v=<?= filemtime(__DIR__ . '/../assets/js/production.js') ?>"></script>
</body>
</html>