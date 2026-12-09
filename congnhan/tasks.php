<?php
require_once 'require_worker.php';
$activeWorkerPage = 'tasks';$workerPageTitle = 'Lệnh của tôi';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lệnh của tôi</title>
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
                <h1>Lệnh sản xuất của tôi</h1>
                <p>Theo dõi sản lượng đạt, phế phẩm và cập nhật tiến độ theo ca làm việc.</p>
            </div>
            <button type="button" class="button button-outline" id="refreshWorker">Làm mới</button>
        </section>

        <section class="panel worker-page-panel">
            <div class="panel-heading">
                <div>
                    <h2>Lệnh đang thực hiện</h2>
                    <p><strong id="activeCount">—</strong> lệnh hiển thị trong danh sách của bạn.</p>
                </div>
            </div>

            <div class="worker-filter-bar">
                <div class="worker-filter-controls">
                    <label class="worker-filter-field" for="filterTaskSearchInput">
                        <span>Tìm kiếm</span>
                        <input type="search" id="filterTaskSearchInput" placeholder="Mã lệnh hoặc tên SP..." aria-label="Tìm mã lệnh hoặc tên sản phẩm">
                    </label>

                    <label class="worker-filter-field" for="filterTaskStatusSelect">
                        <span>Tiến độ</span>
                        <select id="filterTaskStatusSelect" aria-label="Lọc theo tiến độ lệnh">
                            <option value="">Tất cả</option>
                            <option value="unfinished">Còn phải ghi nhận</option>
                            <option value="completed">Đã đủ mục tiêu</option>
                        </select>
                    </label>

                    <label class="worker-filter-field" for="filterTaskShiftSelect">
                        <span>Ca làm việc</span>
                        <select id="filterTaskShiftSelect" aria-label="Lọc theo ca làm việc">
                            <option value="">Tất cả ca</option>
                            <option value="SANG">Ca sáng</option>
                            <option value="CHIEU">Ca chiều</option>
                            <option value="DEM">Ca đêm</option>
                        </select>
                    </label>
                </div>

                <button type="button" class="button button-outline button-small" id="resetTaskFilter">Xóa lọc</button>
            </div>

            <div class="worker-order-list worker-tasks-grid" id="myOrders">
                <div class="worker-empty">Đang tải công việc...</div>
            </div>

            <div class="worker-pagination" id="myOrdersPagination" hidden></div>
        </section>
    </main>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script src="../assets/js/production.js?v=<?= filemtime(__DIR__ . '/../assets/js/production.js') ?>"></script>
</body>
</html>