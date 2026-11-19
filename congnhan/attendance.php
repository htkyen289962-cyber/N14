<?php
require_once 'require_worker.php';
$activeWorkerPage = 'attendance';
$workerPageTitle = 'Chấm công';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chấm công | MFGFlow</title>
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
                        <span class="eyebrow"><span>NHÂN VIÊN SẢN XUẤT · CHẤM CÔNG</span></span>
                        <h1>Chấm công theo ca</h1>
                        <p id="attendanceSummary">Đang tải trạng thái chấm công hôm nay...</p>
                    </div>
                    <button type="button" class="button button-outline" id="refreshWorker">Làm mới</button>
                </section>
                <section class="panel worker-page-panel" id="attendance">
                    <div class="panel-heading">
                        <div><h2>Ca làm việc hôm nay</h2><p>Chọn ca rồi ghi nhận thời điểm bắt đầu hoặc kết thúc.</p></div>
                    </div>
                    <div class="attendance-controls">
                        <label>Ca làm việc
                            <select id="attendanceShift">
                                <option value="SANG">Ca sáng</option>
                                <option value="CHIEU">Ca chiều</option>
                                <option value="DEM">Ca đêm</option>
                            </select>
                        </label>
                        <button class="button button-primary" type="button" data-attendance="clock_in">Bắt đầu ca</button>
                        <button class="button button-outline" type="button" data-attendance="clock_out">Kết thúc ca</button>
                    </div>
                    <div class="attendance-list" id="attendanceList"></div>
                </section>
            </main>
        </div>
    </div>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script src="../assets/js/production.js?v=<?= filemtime(__DIR__ . '/../assets/js/production.js') ?>"></script>
</body>
</html>
