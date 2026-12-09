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
    <title>Lịch sử hoạt động</title>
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
                <h1>Lịch sử hoạt động</h1>
                <p>Theo dõi các thao tác phân công, nhận lệnh, ghi nhận tiến độ và chấm công theo thời gian.</p>
            </div>
            <button type="button" class="button button-outline" id="refreshWorker">Làm mới</button>
        </section>

        <section class="panel worker-page-panel worker-activity">
            <div class="panel-heading">
                <div>
                    <h2>Nhật ký hoạt động</h2>
                    <p><strong id="activityCount">—</strong> hoạt động được ghi nhận.</p>
                </div>
            </div>

            <div class="worker-filter-bar">
                <div class="worker-filter-controls">
                    <label class="worker-filter-field" for="filterActivitySearchInput">
                        <span>Tìm kiếm</span>
                        <input type="search" id="filterActivitySearchInput" placeholder="Mã lệnh, nội dung..." aria-label="Tìm kiếm trong lịch sử hoạt động">
                    </label>

                    <label class="worker-filter-field" for="filterActivityActionSelect">
                        <span>Loại hành động</span>
                        <select id="filterActivityActionSelect" aria-label="Lọc theo loại hành động">
                            <option value="">Tất cả</option>
                            <option value="ASSIGNED">Được phân công</option>
                            <option value="ACCEPT">Nhận lệnh</option>
                            <option value="REPORT_PROGRESS">Ghi nhận tiến độ</option>
                            <option value="CLOCK_IN">Bắt đầu ca</option>
                            <option value="CLOCK_OUT">Kết thúc ca</option>
                        </select>
                    </label>

                    <label class="worker-filter-field" for="filterActivityDateInput">
                        <span>Ngày</span>
                        <input type="date" id="filterActivityDateInput" aria-label="Lọc theo ngày hoạt động">
                    </label>
                </div>

                <button type="button" class="button button-outline button-small" id="resetActivityFilter">Xóa lọc</button>
            </div>

            <div class="worker-activity-list activity-feed" id="activityList">
                <div class="worker-empty">Đang tải lịch sử...</div>
            </div>

            <div class="worker-pagination" id="activityPagination" hidden></div>
        </section>
    </main>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script src="../assets/js/production.js?v=<?= filemtime(__DIR__ . '/../assets/js/production.js') ?>"></script>
</body>
</html>