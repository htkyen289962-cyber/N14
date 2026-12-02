<?php
session_start();
if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    header("Location: ../index.php");
    exit;
}

if (strtolower((string) ($_SESSION['vai_tro'] ?? '')) !== 'quandoc') {
    http_response_code(403);
    exit('Trang này chỉ dành cho Quản đốc.');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tổng quan - Quản đốc</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <h2 class="card-title" style="margin-bottom: 20px;">Tổng quan Sản xuất</h2>

    <!-- Thống kê tổng quan (Nhấn vào card để chuyển trang) -->
    <div class="dashboard-stats">
        <a href="tiepnhankh.php" class="stat-card">
            <div class="stat-title">Kế hoạch đã duyệt</div>
            <div class="stat-value" id="st_kh">0</div>
        </a>
        <a href="lenhsx.php" class="stat-card">
            <div class="stat-title">Tổng Lệnh SX</div>
            <div class="stat-value" id="st_lenh">0</div>
        </a>
        <a href="lenhsx.php" class="stat-card">
            <div class="stat-title">Lệnh đang chạy</div>
            <div class="stat-value" id="st_lenh_dang">0</div>
        </a>
        <a href="lenhsx.php" class="stat-card">
            <div class="stat-title">Lệnh hoàn thành</div>
            <div class="stat-value" id="st_lenh_xong">0</div>
        </a>
        <a href="tiendo.php" class="stat-card">
            <div class="stat-title">Tổng SL Đạt</div>
            <div class="stat-value" id="st_dat">0</div>
        </a>
        <a href="tiendo.php" class="stat-card">
            <div class="stat-title">Tổng Phế phẩm</div>
            <div class="stat-value" id="st_loi" style="color: var(--color-tertiary);">0</div>
        </a>
    </div>

    <!-- Bố cục 2 cột -->
    <div class="dashboard-grid">
        <!-- Cột trái (Biểu đồ & Danh sách) -->
        <div class="dashboard-left">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Sản lượng 7 ngày gần nhất</h3></div>
                <div class="card-body">
                    <canvas id="yieldChart" style="max-height: 300px; width: 100%;"></canvas>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Lệnh SX Đang thực hiện</h3></div>
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Mã Lệnh</th><th>Sản phẩm</th><th style="text-align:right">Chỉ tiêu</th><th style="text-align:right">Đã đạt</th><th>Hạn Đăng ký</th></tr></thead>
                            <tbody id="v_active_orders"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cột phải (Cảnh báo & Hoạt động) -->
        <div class="dashboard-right">
            <div class="card">
                <div class="card-header"><h3 class="card-title" style="color: var(--color-tertiary);">Cần chú ý</h3></div>
                <div class="card-body alert-box" id="v_alerts">
                    <!-- JS Render Alerts -->
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Hoạt động gần đây</h3></div>
                <div class="card-body activity-box" id="v_activities">
                    <!-- JS Render Activities -->
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/dashboard_quandoc.js"></script>
</body>
</html>