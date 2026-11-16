<?php
session_start();
if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'kehoach') { header("Location: ../index.php"); exit; }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Báo cáo Thống kê - Kế hoạch</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/baocao_kehoach.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="no-print"><?php include '../includes/header.php'; ?></div>

<div class="page-container">
    <div class="no-print" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 class="card-title">Báo cáo & Thống kê Kế hoạch</h2>
        <div>
            <button class="btn btn-white" onclick="exportCSV()">Xuất CSV</button>
            <button class="btn btn-dark-blue" onclick="window.print()">In / Xuất PDF</button>
        </div>
    </div>

    <!-- Header cho bản in A4 -->
    <div class="print-header">
        <h2>BÁO CÁO THỐNG KÊ KẾ HOẠCH</h2>
        <p><strong>Ngày lập:</strong> <span id="printDate"></span></p>
        <p><strong>Điều kiện lọc:</strong> <span id="printFilters"></span></p>
    </div>

    <div class="card no-print">
        <div class="card-body">
            <div class="filter-row">
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Loại báo cáo</label>
                    <select id="reportType" class="form-input" onchange="toggleFilters()">
                        <option value="req">Báo cáo Yêu cầu sản xuất</option>
                        <option value="plan">Báo cáo Kế hoạch sản xuất</option>
                        <option value="bom">Báo cáo Định mức BOM</option>
                        <option value="demand">Báo cáo Nhu cầu vật tư</option>
                        <option value="supply">Báo cáo Đáp ứng vật tư</option>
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
                <div class="form-group" style="flex:1;" id="boxSp">
                    <label class="form-label">Sản phẩm</label>
                    <select id="filterSp" class="form-input"><option value="">- Tất cả -</option></select>
                </div>
                <div class="form-group" style="flex:1;" id="boxVt">
                    <label class="form-label">Vật tư</label>
                    <select id="filterVt" class="form-input"><option value="">- Tất cả -</option></select>
                </div>
            </div>
            <button class="btn btn-dark-blue" onclick="generateReport()" style="width: 100%; margin-top: 10px;">XEM BÁO CÁO</button>
        </div>
    </div>

    <div class="card" id="chartCard" style="display: none;">
        <div class="card-body"><canvas id="reportChart" style="max-height: 300px;"></canvas></div>
    </div>

    <div class="card">
        <div class="card-body">
            <h4 class="card-title" id="tableTitle" style="margin-bottom: 15px;">Chi tiết số liệu</h4>
            <table class="table" id="reportTable">
                <thead><tr id="tableHead"></tr></thead>
                <tbody id="tableBody"></tbody>
            </table>
        </div>
    </div>
</div>

<script src="../assets/js/baocao_kehoach.js"></script>
</body></html>