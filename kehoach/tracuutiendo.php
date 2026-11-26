<?php
session_start();
if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'kehoach') { header("Location: ../index.php"); exit; }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Tra cứu Tiến độ - Kế hoạch</title>
    <link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/tracuu.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
</head>
<body>
<?php include '../includes/header.php'; ?>
<div class="page-container">
    <h2 class="card-title" style="margin-bottom: 24px;">Tra cứu Tiến độ & Sản lượng</h2>
    <div class="card">
        <div class="card-body">
            <div class="filter-row">
                <input type="text" id="searchInput" class="form-input" placeholder="Tìm mã lệnh, sản phẩm...">
                <select id="statusFilter" class="form-input">
                    <option value="">Tất cả trạng thái lệnh</option><option value="Đang thực hiện">Đang thực hiện</option><option value="Hoàn thành">Hoàn thành</option>
                </select>
            </div>
            <table class="table" id="dataTable">
                <thead><tr><th>Mã Lệnh</th><th>Sản phẩm</th><th>Trạng thái</th><th style="text-align:right">Chỉ tiêu</th><th style="text-align:right">Đạt</th><th style="text-align:right">Phế phẩm</th><th style="text-align:right">Tỷ lệ</th><th style="text-align:right">Lịch sử</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal-overlay" id="detailModal"><div class="modal-content large">
    <div class="modal-header"><h3 class="card-title" id="detailTitle">Lịch sử Tiến độ</h3><button class="close-btn" onclick="closeModal('detailModal')">&times;</button></div>
    <div class="modal-body">
        <table class="table"><thead><tr><th>Thời gian</th><th>Ca</th><th>Nhân viên</th><th style="text-align:right">SL Đạt</th><th style="text-align:right">Phế phẩm</th><th>Ghi chú</th></tr></thead><tbody id="v_history"></tbody></table>
    </div>
    <div class="modal-footer"><button class="btn btn-white" onclick="closeModal('detailModal')">Đóng</button></div>
</div></div>
<script src="../assets/js/tracuutiendo.js"></script>
<script src="../assets/js/pagination.js"></script>
</body></html>