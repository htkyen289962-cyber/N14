<?php
session_start();
if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') { header("Location: ../index.php"); exit; }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Tồn kho & Kiểm kê</title>
    <link rel="stylesheet" href="../assets/css/pagination.css">
    <link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/kho.css">
</head>
<body>
<?php include '../includes/header.php'; ?>
<div class="page-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 class="card-title">Quản lý Tồn kho & Kiểm kê</h2>
        <button class="btn btn-dark-blue" onclick="openKiemKe()">+ Ghi nhận Kiểm kê</button>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="filter-row">
                <input type="text" id="search" class="form-input" placeholder="Tìm mã, tên hàng..." oninput="renderTable()">
                <select id="khoFilter" class="form-input" onchange="renderTable()"><option value="">Tất cả kho</option></select>
                <select id="loaiFilter" class="form-input" onchange="renderTable()">
                    <option value="">Tất cả loại hàng</option><option value="Vật tư">Vật tư</option><option value="Thành phẩm">Thành phẩm</option>
                </select>
            </div>
            <table class="table" id="dataTable">
                <thead><tr><th>Kho</th><th>Phân loại</th><th>Mã hàng</th><th>Tên hàng</th><th>ĐVT</th><th style="text-align:right">Tồn kho</th><th>Cập nhật</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal-overlay" id="kkModal"><div class="modal-content large">
    <div class="modal-header"><h3 class="card-title">Ghi nhận Kiểm Kê</h3><button class="close-btn" onclick="closeModal('kkModal')">&times;</button></div>
    <div class="modal-body">
        <div style="display:flex; gap:15px; margin-bottom:15px;">
            <select id="kk_kho" class="form-input" onchange="loadKK()"></select>
            <select id="kk_loai" class="form-input" onchange="loadKK()"><option value="Vật tư">Vật tư</option><option value="Thành phẩm">Thành phẩm</option></select>
            <input type="text" id="kk_ghi_chu" class="form-input" placeholder="Ghi chú kiểm kê..." style="flex:1;">
        </div>
        <table class="table">
            <thead><tr><th>Mã hàng</th><th>Tên hàng</th><th>Tồn hệ thống</th><th width="150">Tồn thực tế</th><th width="100">Chênh lệch</th></tr></thead>
            <tbody id="kk_items"></tbody>
        </table>
    </div>
    <div class="modal-footer"><button class="btn btn-white" onclick="closeModal('kkModal')">Hủy</button><button class="btn btn-dark-blue" onclick="saveKK()">Lưu kiểm kê</button></div>
</div></div>
<script src="../assets/js/pagination.js"></script>
<script src="../assets/js/tonkho.js"></script>
</body></html>