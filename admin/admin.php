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
    <title>Tổng quan | MFGFlow</title>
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

                <section class="overview-section" aria-labelledby="adminActionsTitle">
                    <div class="section-title">
                        <div><h2 id="adminActionsTitle" style="font-size: 18px; font-weight: 600;">Nghiệp vụ Admin</h2></div>
                    </div>
                    <div class="workflow-grid">
                        <a class="workflow-card" href="approvals.php">
                            <span class="workflow-icon">✓</span>
                            <span class="workflow-content" style="font-size: 18px; font-weight: 600;"> <strong>Phê duyệt</strong><small>Duyệt kế hoạch/BOM, lệnh sản xuất và yêu cầu kho.</small></span>
                            <span class="workflow-value" id="workflowPending">—</span>
                            <span class="workflow-arrow" aria-hidden="true">→</span>
                        </a>
                        <a class="workflow-card" href="reports.php">
                            <span class="workflow-icon">▥</span>
                            <span class="workflow-content" style="font-size: 18px; font-weight: 600;"><strong>Phân tích &amp; báo cáo</strong><small>Xem sản lượng đạt, lỗi và xuất thống kê sản xuất.</small></span>
                            <span class="workflow-arrow" aria-hidden="true">→</span>
                        </a>
                        <a class="workflow-card" href="plans.php">
                            <span class="workflow-icon">▤</span>
                            <span class="workflow-content" style="font-size: 18px; font-weight: 600;"><strong>Kế hoạch sản xuất</strong><small>Xem kế hoạch, mở chi tiết và duyệt hoặc từ chối kế hoạch chờ xử lý.</small></span>
                            <span class="workflow-arrow" aria-hidden="true">→</span>
                        </a>
                        <a class="workflow-card" href="orders.php">
                            <span class="workflow-icon">▧</span>
                            <span class="workflow-content" style="font-size: 18px; font-weight: 600;"><strong>Đơn hàng sản xuất</strong><small>Theo dõi tiến độ; chỉ xử lý các lệnh đang chờ duyệt.</small></span>
                            <span class="workflow-arrow" aria-hidden="true">→</span>
                        </a>
                        <a class="workflow-card" href="inventory.php">
                            <span class="workflow-icon">▣</span>
                            <span class="workflow-content" style="font-size: 18px; font-weight: 600;"><strong>Quản lý kho</strong><small>Tra cứu tồn kho nguyên vật liệu và thành phẩm ở chế độ chỉ xem.</small></span>
                            <span class="workflow-arrow" aria-hidden="true">→</span>
                        </a>
                        <a class="workflow-card" href="labor.php">
                            <span class="workflow-icon">⇄</span>
                            <span class="workflow-content" style="font-size: 18px; font-weight: 600;"><strong>Phân công lao động</strong><small>Giao nhân viên vào lệnh, bộ phận và ca sản xuất.</small></span>
                            <span class="workflow-arrow" aria-hidden="true">→</span>
                        </a>
                        <a class="workflow-card" href="accounts.php">
                            <span class="workflow-icon">♙</span>
                            <span class="workflow-content" style="font-size: 18px; font-weight: 600;"><strong>Tài khoản &amp; phân quyền</strong><small>Tạo tài khoản, gán vai trò và thiết lập quyền CRUD.</small></span>
                            <span class="workflow-arrow" aria-hidden="true">→</span>
                        </a>
                    </div>
                </section>
            </main>
    <script src="../assets/js/admin-overview.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin-overview.js') ?>"></script>
</body>
</html>
