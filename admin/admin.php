<?php
require_once 'require_admin.php';
$activeAdminPage = 'overview';
$adminPageTitle = 'Tổng quan';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tổng quan</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
</head>
<body>
    <?php include '../includes/header.php'; ?>
            <main class="dashboard admin-dashboard admin-overview">
                <div class="flash-message error" id="loadError" role="alert" hidden></div>
                <section class="admin-page-heading">
                    <div>
                        <h1 style="font-size: 24px; font-weight: 700; color: #333;">Tổng quan điều hành</h1>
                    </div>
                    <label class="record-filter-label overview-month-filter" for="overviewMonthSelect">Tháng
                        <input id="overviewMonthSelect" type="month" aria-label="Chọn tháng tổng quan">
                    </label>
                </section>

                <section class="summary-grid admin-summary-grid" aria-label="Chỉ số điều hành">
                    <article class="summary-card">
                        <span class="summary-icon">SX</span>
                        <div><span style="font-size: 18px; font-weight: 600;">Đơn hàng sản xuất</span><strong id="overviewOrderCount">—</strong><small>Tổng lệnh trong hệ thống</small></div>
                    </article>
                    <article class="summary-card">
                        <span class="summary-icon">✓</span>
                        <div><span style="font-size: 18px; font-weight: 600;">Sản lượng thực tế</span><strong id="overviewActualUnits">—</strong><small>Trong tháng hiện tại</small></div>
                    </article>
                    <article class="summary-card">
                        <span class="summary-icon">◷</span>
                        <div><span style="font-size: 18px; font-weight: 600;">Tiến độ sản xuất</span><strong id="overviewProgress">—</strong><small>Thực tế / kế hoạch tháng</small></div>
                    </article>
                    <article class="summary-card summary-card-attention">
                        <span class="summary-icon">!</span>
                        <div><span style="font-size: 18px; font-weight: 600;">Tỷ lệ lỗi</span><strong id="overviewDefectRate">—</strong><small>Phế phẩm / tổng sản lượng</small></div>
                    </article>
                </section>

                <section class="overview-chart-grid" aria-label="Phân tích sản xuất">
                    <article class="panel overview-chart-panel">
                        <div class="panel-heading">
                            <div><h2 style="font-size: 18px; font-weight: 600;">Sản lượng sản xuất</h2></div>
                            <span class="connection-badge" id="overviewStatus">Đang tải...</span>
                        </div>
                        <div class="report-legend">
                            <span style="font-size: 18px; font-weight: 600;"><i class="legend-plan"></i>Kế hoạch</span>
                            <span ><i class="legend-actual"></i>Thực tế</span>
                        </div>
                        <div class="overview-production-chart" id="overviewProductionChart" role="img" aria-label="Biểu đồ sản lượng kế hoạch và thực tế"></div>
                    </article>
                    <article class="panel overview-chart-panel quality-panel">
                        <div class="panel-heading">
                            <div><h2 style="font-size: 18px; font-weight: 600;">Tỷ lệ chất lượng</h2><p id="overviewQualityMonth">Tháng hiện tại</p></div>
                        </div>
                        <div class="quality-chart">
                            <div class="quality-donut" id="overviewQualityDonut">
                                <span id="overviewGoodRate">—</span>
                            </div>
                            <div class="quality-legend">
                                <span><i class="legend-good"></i>Đạt chuẩn <strong id="overviewGoodLegend">—</strong></span>
                                <span><i class="legend-scrap"></i>Không đạt <strong id="overviewScrapLegend">—</strong></span>
                            </div>
                        </div>
                    </article>
                </section>

                <section class="overview-section" aria-label="Nhân viên và đơn hàng đang thực thi">
                    <div class="overview-lists-grid">
                        <article class="panel overview-list-panel">
                            <div class="panel-heading">
                                <div><h2>Nhân viên đang có</h2></div>
                                <span class="overview-list-count" id="overviewEmployeeCount">—</span>
                            </div>
                            <div class="overview-entity-list" id="overviewEmployeeList"></div>
                            <div class="empty-state" id="overviewEmployeeEmpty" hidden>Chưa có nhân viên đang hoạt động.</div>
                        </article>
                        <article class="panel overview-list-panel">
                            <div class="panel-heading">
                                <div><h2>Đơn hàng đang thực thi</h2></div>
                                <span class="overview-list-count" id="overviewRunningOrderCount">—</span>
                            </div>
                            <div class="overview-entity-list" id="overviewRunningOrderList"></div>
                            <div class="empty-state" id="overviewRunningOrderEmpty" hidden>Chưa có lệnh sản xuất đang thực hiện.</div>
                        </article>
                    </div>
                </section>
            </main>
    <dialog class="user-modal record-detail-modal" id="overviewDetailModal" aria-labelledby="overviewDetailTitle">
        <form method="dialog" class="modal-dismiss"><button type="submit" aria-label="Đóng">×</button></form>
        <div class="modal-heading">
            <span class="modal-icon">i</span>
            <div><h2 id="overviewDetailTitle">Chi tiết</h2><p id="overviewDetailSubtitle">Thông tin hiện tại.</p></div>
        </div>
        <div class="flash-message error" id="overviewDetailError" role="alert" hidden></div>
        <div class="record-detail-fields" id="overviewDetailFields"></div>
        <section class="record-detail-items-section" id="overviewDetailItemsSection" hidden>
            <h3 id="overviewDetailItemsTitle">Chi tiết liên quan</h3>
            <div class="table-scroll">
                <table class="accounts-table record-items-table">
                    <thead><tr><th>MÃ</th><th>MẶT HÀNG</th><th>SỐ LƯỢNG</th><th>ĐƠN VỊ</th><th>GHI CHÚ</th></tr></thead>
                    <tbody id="overviewDetailItems"></tbody>
                </table>
            </div>
            <p class="record-no-items" id="overviewDetailNoItems" hidden>Không có dữ liệu liên quan.</p>
        </section>
        <div class="modal-actions record-detail-actions">
            <button class="button button-outline" type="button" id="closeOverviewDetail">Đóng</button>
        </div>
    </dialog>
    <script src="../assets/js/admin-overview.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin-overview.js') ?>"></script>
</body>
</html>
