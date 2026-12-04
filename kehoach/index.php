<?php
// Gọi session để kiểm tra đăng nhập
require_once '../config/session.php';

// Kiểm tra bảo mật: Nếu chưa có session user_id thì đẩy về lại trang login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

if (strtolower((string) ($_SESSION['vai_tro'] ?? '')) !== 'kehoach') {
    http_response_code(403);
    exit('Trang này chỉ dành cho Nhân viên Kế hoạch.');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Tổng quan</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard_kehoach.css?v=<?= filemtime(__DIR__ . '/../assets/css/dashboard_kehoach.css') ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<?php include '../includes/header.php'; ?>

<div class="page-container">
    <h2 class="card-title" style="margin-bottom: 20px;">Tổng quan Kế hoạch Sản xuất</h2>

    <!-- Thống kê tổng quan -->
    <div class="dashboard-stats">
        <a href="tiepnhanyc.php" class="stat-card">
            <div class="stat-title">Yêu cầu chờ tiếp nhận</div>
            <div class="stat-value" id="st_yc_cho">0</div>
        </a>
        <a href="tiepnhanyc.php" class="stat-card">
            <div class="stat-title">Yêu cầu đã tiếp nhận</div>
            <div class="stat-value" id="st_yc_da">0</div>
        </a>
        <a href="lapkehoach.php" class="stat-card">
            <div class="stat-title">Tổng Kế hoạch</div>
            <div class="stat-value" id="st_kh_tong">0</div>
        </a>
        <a href="lapkehoach.php" class="stat-card">
            <div class="stat-title">Kế hoạch chờ duyệt</div>
            <div class="stat-value" id="st_kh_cho">0</div>
        </a>
        <a href="dinhmuc.php" class="stat-card">
            <div class="stat-title">BOM đang hiệu lực</div>
            <div class="stat-value" id="st_bom_hl">0</div>
        </a>
        <a href="vattu.php" class="stat-card">
            <div class="stat-title">Vật tư thiếu hụt</div>
            <div class="stat-value" id="st_vt_thieu" style="color: var(--color-tertiary);">0</div>
        </a>
    </div>

    <!-- Bố cục 2 cột -->
    <div class="dashboard-grid">
        <!-- Cột trái -->
        <div class="dashboard-left">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Yêu cầu Sản xuất (7 ngày qua)</h3></div>
                <div class="card-body"><canvas id="reqChart" style="max-height: 280px; width: 100%;"></canvas></div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Kế hoạch Mới lập</h3></div>
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Mã KH</th><th>Sản phẩm</th><th style="text-align:right">Số lượng</th><th>Ngày lập</th><th>Hạn HT</th><th>Trạng thái</th></tr></thead>
                            <tbody id="v_active_plans"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title" style="color: var(--color-tertiary);">Vật tư Thiếu hụt (Cần nhập)</h3></div>
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Mã VT</th><th>Tên VT</th><th>ĐVT</th><th style="text-align:right">Nhu cầu</th><th style="text-align:right">Tồn kho</th><th style="text-align:right">Còn thiếu</th></tr></thead>
                            <tbody id="v_shortage"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cột phải -->
        <div class="dashboard-right">
            <div class="card">
                <div class="card-header"><h3 class="card-title" style="color: #d97706;">Cần chú ý</h3></div>
                <div class="card-body alert-box" id="v_alerts"></div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Hoạt động gần đây</h3></div>
                <div class="card-body activity-box" id="v_activities"></div>
            </div>
        </div>
    </div>
</div>

<dialog class="dashboard-detail-modal" id="dashboardDetailModal" aria-labelledby="dashboardDetailTitle">
    <form method="dialog" class="dashboard-detail-dismiss">
        <button type="submit" aria-label="Đóng">×</button>
    </form>
    <h3 id="dashboardDetailTitle">Chi tiết</h3>
    <div class="dashboard-detail-error" id="dashboardDetailError" role="alert" hidden></div>
    <div class="dashboard-detail-body" id="dashboardDetailBody"></div>
</dialog>

<script src="../assets/js/dashboard_kehoach.js?v=<?= filemtime(__DIR__ . '/../assets/js/dashboard_kehoach.js') ?>"></script>
</body></html>