<?php
session_start();
if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'kehoach') { header("Location: ../index.php"); exit; }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Tra cứu Kho - Kế hoạch</title>
    <link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/tracuu.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
</head>
<body>
<?php include '../includes/header.php'; ?>
<div class="page-container">
    <h2 class="card-title" style="margin-bottom: 24px;">Tra cứu Phiếu Xuất / Nhập Kho</h2>
    <div class="card">
        <div class="card-body">
            <div class="filter-row">
                <input type="text" id="searchInput" class="form-input" placeholder="Tìm mã phiếu, mã lệnh, kho...">
                <select id="typeFilter" class="form-input"><option value="">Tất cả loại phiếu</option><option value="Nhap">Phiếu Nhập</option><option value="Xuat">Phiếu Xuất</option></select>
                <select id="statusFilter" class="form-input"><option value="">Tất cả trạng thái</option><option value="Chờ duyệt">Chờ duyệt</option><option value="Đã duyệt">Đã duyệt</option></select>
            </div>
            <table class="table" id="dataTable">
                <thead><tr><th>Mã Phiếu</th><th>Loại Phiếu</th><th>Kho</th><th>Mã Lệnh</th><th>Người lập</th><th>Ngày lập</th><th>Trạng thái</th><th style="text-align:right">Chi tiết</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal-overlay" id="detailModal"><div class="modal-content large">
    <div class="modal-header"><h3 class="card-title">Chi tiết Phiếu Kho</h3><button class="close-btn" onclick="closeModal('detailModal')">&times;</button></div>
    <div class="modal-body">
        <div class="info-grid" style="margin-bottom: 15px;">
            <div class="info-item"><div class="label">Mã Phiếu</div><div class="value" id="v_ma"></div></div>
            <div class="info-item"><div class="label">Loại phiếu</div><div class="value" id="v_loai"></div></div>
            <div class="info-item"><div class="label">Trạng thái</div><div class="value" id="v_tt"></div></div>
            <div class="info-item"><div class="label">Ngày lập</div><div class="value" id="v_ngay"></div></div>
            <div class="info-item"><div class="label">Lệnh SX</div><div class="value" id="v_lenh"></div></div>
            <div class="info-item"><div class="label">Kho</div><div class="value" id="v_kho"></div></div>
            <div class="info-item"><div class="label">Người lập</div><div class="value" id="v_lap"></div></div>
            <div class="info-item"><div class="label">Người duyệt</div><div class="value" id="v_duyet"></div></div>
            <div class="info-item" style="grid-column: span 3;"><div class="label">Lý do/Ghi chú</div><div class="value" id="v_lydo"></div></div>
        </div>
        <table class="table"><thead><tr><th>Mã Hàng</th><th>Tên Hàng</th><th>ĐVT</th><th style="text-align:right">Yêu cầu</th><th style="text-align:right">Thực tế</th></tr></thead><tbody id="v_items"></tbody></table>
    </div>
    <div class="modal-footer"><button class="btn btn-white" onclick="closeModal('detailModal')">Đóng</button></div>
</div></div>
<script src="../assets/js/tracuukho.js"></script>
<script src="../assets/js/pagination.js"></script>
</body></html>