<?php
require_once 'require_admin.php';
$activeAdminPage = 'reports';
$adminPageTitle = 'Phân tích & báo cáo sản xuất';
?>
<?php
$currentMonth = date('Y-m');
$defaultExportStart = date('Y-m-01');
$defaultExportEnd = date('Y-m-t');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phân tích &amp; báo cáo sản xuất</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
</head>
<body>
    <?php include '../includes/header.php'; ?>
            <main class="dashboard admin-dashboard">
                <div class="flash-message error" id="loadError" role="alert" hidden></div>
                <section class="admin-page-heading">
                    <div>
                        <h1 style="font-size: 24px; font-weight: 700; color: #333;">Phân tích sản xuất</h1>
                    </div>
                    <div class="admin-heading-actions report-heading-actions">
                       <!-- Bộ chọn tháng báo cáo -->
                        <label class="record-filter-label" for="reportMonthSelect">Tháng
                            <input id="reportMonthSelect" type="month" value="<?= htmlspecialchars($currentMonth, ENT_QUOTES, 'UTF-8') ?>" aria-label="Chọn tháng báo cáo">
                        </label>
                        <button class="button button-outline" id="refreshReport" type="button">Làm mới báo cáo</button>
                    </div>
                </section>

                <section class="summary-grid report-summary-grid" aria-label="Chỉ số sản xuất tháng hiện tại">
                    <article class="summary-card">
                        <span class="summary-icon">✓</span>
                        <div><span style="font-size: 18px; font-weight: 600;" >Sản phẩm đạt · <b id="reportMonth">—</b></span><strong id="reportGoodUnits">—</strong><small>Trong tháng hiện tại</small></div>
                    </article>
                    <article class="summary-card summary-card-attention">
                        <span class="summary-icon">!</span>
                        <div><span style="font-size: 18px; font-weight: 600;">Phế phẩm</span><strong id="reportScrapUnits">—</strong><small>Trong tháng hiện tại</small></div>
                    </article>
                    <article class="summary-card">
                        <span class="summary-icon">%</span>
                        <div><span style="font-size: 18px; font-weight: 600;">Tỷ lệ lỗi</span><strong id="reportDefectRate">—</strong><small>Phế phẩm / tổng sản lượng</small></div>
                    </article>
                    <article class="summary-card">
                        <span class="summary-icon">Σ</span>
                        <div><span style="font-size: 18px; font-weight: 600;">Sản lượng đạt · 6 tháng</span><strong id="reportSixMonthGood">—</strong><small>Toàn bộ ca đã ghi nhận</small></div>
                    </article>
                </section>

                <section class="panel report-panel">
                    <div class="panel-heading">
                        <div><h2 id="reportChartTitle" style="font-size: 18px; font-weight: 600;">Sản lượng theo tháng</h2><p id="reportPeriod">Sáu tháng gần nhất</p></div>
                        <span class="connection-badge" id="reportStatus">Đang tải...</span>
                    </div>
                    <div class="report-mode-tabs" role="tablist" aria-label="Chế độ báo cáo">
                        <button type="button" class="active" data-report-mode="quantity" role="tab" aria-selected="true">Sản lượng</button>
                        <button type="button" data-report-mode="quality" role="tab" aria-selected="false">Chất lượng</button>
                        <button type="button" data-report-mode="efficiency" role="tab" aria-selected="false">Hiệu suất</button>
                    </div>
                    <div class="report-legend" id="reportLegend" aria-label="Chú giải biểu đồ"></div>
                    <div class="report-chart" id="reportChart" role="img" aria-label="Biểu đồ sản lượng đạt và phế phẩm"></div>
                    <div class="table-scroll">
                        <table class="report-table">
                            <thead><tr><th>THÁNG</th><th>KẾ HOẠCH</th><th>SẢN PHẨM ĐẠT</th><th>PHẾ PHẨM</th><th>TỔNG THỰC TẾ</th><th>TIẾN ĐỘ</th></tr></thead>
                            <tbody id="reportRows"><tr><td colspan="6">Đang tải dữ liệu...</td></tr></tbody>
                        </table>
                    </div>
                </section>

                <section class="report-analysis-grid" aria-label="Phân tích nghiệp vụ sản xuất">
                    <article class="panel">
                        <div class="panel-heading">
                            <div><h2 style="font-size: 18px; font-weight: 600;">Tình trạng lệnh sản xuất</h2></div>
                        </div>
                        <div class="report-donut-wrap">
                            <div class="report-donut" id="orderStatusDonut"><strong id="orderStatusTotal">—</strong><span>tổng lệnh</span></div>
                            <div class="report-donut-legend" id="orderStatusLegend"></div>
                        </div>
                    </article>
                    <article class="panel">
                        <div class="panel-heading">
                            <div><h2 style="font-size: 18px; font-weight: 600;">Hiệu suất theo nhân viên</h2></div>
                        </div>
                        <div class="worker-performance-list" id="workerPerformance">
                            <div class="worker-empty">Đang tải dữ liệu...</div>
                        </div>
                    </article>
                </section>

                <section class="panel report-export-panel">
                    <div>
                        <h2 style="font-size: 18px; font-weight: 600;">Xuất báo cáo chi tiết</h2>
                    </div>
                    <!-- Form xuất CSV có ngày mặc định và hỗ trợ chọn loại báo cáo nếu export.php hỗ trợ -->
                    <form class="report-export-form" action="export.php" method="get">
                        <label>Từ ngày<input type="date" name="start" id="exportStart" value="<?= htmlspecialchars($defaultExportStart, ENT_QUOTES, 'UTF-8') ?>" required></label>
                        <label>Đến ngày<input type="date" name="end" id="exportEnd" value="<?= htmlspecialchars($defaultExportEnd, ENT_QUOTES, 'UTF-8') ?>" required></label>
                        <button class="button button-primary" type="submit">Xuất CSV</button>
                    </form>
                </section>
            </main>
    <script src="../assets/js/admin-reports.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin-reports.js') ?>"></script>
</body>
</html>
