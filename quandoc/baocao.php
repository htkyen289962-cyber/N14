<?php
session_start();
if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    header("Location: ../index.php"); exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Báo cáo thống kê</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/baocao.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="no-print">
    <?php include '../includes/header.php'; ?>
</div>

<div class="page-container" id="reportArea">
    <div class="no-print" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 class="card-title">Báo cáo & Thống kê Sản xuất</h2>
        <div>
            <button class="btn btn-white" onclick="exportCSV()">Xuất CSV</button>
            <button class="btn btn-dark-blue" onclick="window.print()">In</button>
        </div>
    </div>

    <!-- Tiêu đề bản in (Ẩn trên web) -->
    <div class="print-header">
        <h2>BÁO CÁO THỐNG KÊ SẢN XUẤT</h2>
        <p><strong>Ngày lập:</strong> <span id="printDate"></span></p>
        <p><strong>Điều kiện lọc:</strong> <span id="printFilters"></span></p>
    </div>

    <!-- Vùng Bộ Lọc -->
    <div class="card no-print">
        <div class="card-body">
            <div class="filter-row">
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Loại báo cáo</label>
                    <select id="reportType" class="form-input" onchange="toggleFilters()">
                        <option value="overview">Tổng quan sản xuất</option>
                        <option value="progress">Tiến độ & Sản lượng</option>
                        <option value="material">Sử dụng vật tư theo lệnh</option>
                        <option value="import">Nhập kho thành phẩm</option>
                        <option value="inventory">Tồn kho cảnh báo</option>
                    </select>
                </div>
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Từ ngày</label>
                    <input type="date" id="startDate" class="form-input">
                </div>
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Đến ngày</label>
                    <input type="date" id="endDate" class="form-input">
                </div>
            </div>
            <div class="filter-row" id="extraFilters">
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Sản phẩm</label>
                    <select id="filterSp" class="form-input"><option value="">- Tất cả -</option></select>
                </div>
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Lệnh sản xuất</label>
                    <select id="filterLenh" class="form-input"><option value="">- Tất cả -</option></select>
                </div>
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Kho hàng</label>
                    <select id="filterKho" class="form-input"><option value="">- Tất cả -</option></select>
                </div>
            </div>
            <button class="btn btn-dark-blue" onclick="generateReport()" style="width: 100%; margin-top: 10px;">XEM BÁO CÁO</button>
        </div>
    </div>

    <!-- Biểu đồ -->
    <div class="card" id="chartCard" style="display: none;">
        <div class="card-body">
            <canvas id="reportChart" style="max-height: 350px;"></canvas>
        </div>
    </div>

    <!-- Bảng số liệu -->
    <div class="card">
        <div class="card-body">
            <h4 class="card-title" id="tableTitle" style="margin-bottom: 15px;">Chi tiết số liệu</h4>
            <div class="table-responsive">
                <table class="table" id="reportTable">
                    <thead><tr id="tableHead"></tr></thead>
                    <tbody id="tableBody"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/pagination.js"></script>
<script src="../assets/js/baocao.js"></script>
</body>
</html>