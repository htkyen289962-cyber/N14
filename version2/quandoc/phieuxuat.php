<?php
session_start();
if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') { header("Location: ../index.php"); exit; }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Phiếu xuất kho vật tư</title>
    <link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/kho.css">
</head>
<body>
<?php include '../includes/header.php'; ?>
<div class="page-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 class="card-title">Phiếu xuất kho vật tư</h2>
        <button class="btn btn-dark-blue" onclick="openCreateModal()">+ Lập phiếu xuất</button>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="filter-row">
                <input type="text" id="search" class="form-input" placeholder="Tìm mã phiếu, mã lệnh..." oninput="renderTable()">
                <select id="statusFilter" class="form-input" onchange="renderTable()">
                    <option value="">Tất cả trạng thái</option><option value="Chờ duyệt">Chờ duyệt</option><option value="Đã duyệt">Đã duyệt</option><option value="Từ chối">Từ chối</option>
                </select>
            </div>
            <table class="table" id="dataTable">
                <thead><tr><th>Mã Phiếu</th><th>Mã Lệnh</th><th>Kho xuất</th><th>Người lập</th><th>Ngày lập</th><th>Trạng thái</th><th style="text-align:right">Thao tác</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Lập phiếu -->
<div class="modal-overlay" id="createModal"><div class="modal-content large">
    <div class="modal-header"><h3 class="card-title">Lập Phiếu Xuất Vật Tư</h3><button class="close-btn" onclick="closeModal('createModal')">&times;</button></div>
    <div class="modal-body">
        <div class="form-group"><label class="form-label">Chọn Kho xuất *</label><select id="fm_kho" class="form-input" onchange="loadMaterials()"></select></div>
        <div class="form-group"><label class="form-label">Chọn Lệnh sản xuất *</label><select id="fm_lenh" class="form-input" onchange="loadMaterials()"></select></div>
        <div class="form-group"><label class="form-label">Ghi chú</label><input type="text" id="fm_ghi_chu" class="form-input"></div>
        <table class="table" style="margin-top: 15px;">
            <thead><tr><th>Mã VT</th><th>Tên VT</th><th>Cần cấp</th><th>Tồn kho</th><th width="120">Thực xuất</th></tr></thead>
            <tbody id="fm_materials"></tbody>
        </table>
    </div>
    <div class="modal-footer">
        <button class="btn btn-white" onclick="closeModal('createModal')">Hủy</button>
        <button class="btn btn-dark-blue" onclick="savePhieu()">Lưu phiếu xuất</button>
    </div>
</div></div>

<!-- Modal Chi tiết/Duyệt -->
<div class="modal-overlay" id="detailModal"><div class="modal-content large">
    <div class="modal-header"><h3 class="card-title">Chi tiết Phiếu Xuất</h3><button class="close-btn" onclick="closeModal('detailModal')">&times;</button></div>
    <div class="modal-body">
        <div class="info-grid" style="margin-bottom:15px; display:grid; grid-template-columns:1fr 1fr; gap:10px; font-weight:bold;">
            <div id="v_ma"></div><div id="v_tt"></div>
        </div>
        <table class="table">
            <thead><tr><th>Mã VT</th><th>Tên VT</th><th>ĐVT</th><th>Yêu cầu</th><th>Thực xuất</th></tr></thead>
            <tbody id="v_items"></tbody>
        </table>
    </div>
    <div class="modal-footer" id="v_actions"></div>
</div></div>
<script src="../assets/js/phieuxuat.js"></script>
</body></html>