<?php
session_start();
if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'kehoach') {
    header("Location: ../index.php"); exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Lập Kế hoạch Sản xuất</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/lapkehoach.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include '../includes/header.php'; ?>

<div class="page-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <h2 class="card-title">Lập Kế hoạch Sản xuất</h2>
        <button class="btn btn-dark-blue" onclick="openCreateModal()">+ Lập kế hoạch mới</button>
    </div>

    <div class="stats-row">
        <div class="stat-card"><div class="stat-title">Chờ duyệt</div><div class="stat-value" id="st_cho">0</div></div>
        <div class="stat-card"><div class="stat-title">Đã duyệt</div><div class="stat-value" id="st_da">0</div></div>
        <!-- <div class="stat-card"><div class="stat-title">Đang thực hiện</div><div class="stat-value" id="st_dang">0</div></div> -->
        <div class="stat-card"><div class="stat-title">Từ chối</div><div class="stat-value" id="st_tu_choi" style="color: var(--color-tertiary);">0</div></div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="filter-row">
                <input type="text" id="searchInput" class="form-input" placeholder="Tìm mã KH, mã YC..." style="width: 250px;">
                <select id="statusFilter" class="form-input" style="width: 180px;">
                    <option value="">Tất cả trạng thái</option>
                    <option value="Chờ duyệt">Chờ duyệt</option>
                    <option value="Đã duyệt">Đã duyệt</option>
                    <!-- <option value="Đang thực hiện">Đang thực hiện</option> -->
                    <option value="Từ chối">Từ chối</option>
                </select>
            </div>
            <div class="table-responsive">
                <table class="table" id="dataTable">
                    <thead><tr><th>Mã KH</th><th>Yêu Cầu</th><th>Người lập</th><th>Ngày lập</th><th>Dự kiến HT</th><th>Trạng thái</th><th style="text-align: right;">Thao tác</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lập / Sửa KH -->
<div class="modal-overlay" id="createModal"><div class="modal-content large">
    <div class="modal-header"><h3 class="card-title" id="createModalTitle">Tạo Kế hoạch Sản xuất</h3><button class="close-btn" onclick="closeModal('createModal')">&times;</button></div>
    <div class="modal-body">
        <input type="hidden" id="fm_ma_ke_hoach">
        <div class="form-group"><label class="form-label">Chọn Yêu cầu sản xuất *</label>
            <select id="fm_yeu_cau" class="form-input" onchange="loadRequestProducts()"><option value="">-- Chọn YC --</option></select>
        </div>
        <div style="display:flex; gap:16px;">
            <div class="form-group" style="flex:1;"><label class="form-label">Dự kiến hoàn thành *</label><input type="date" id="fm_thoi_gian" class="form-input"></div>
            <div class="form-group" style="flex:2;"><label class="form-label">Ghi chú chung</label><input type="text" id="fm_ghi_chu" class="form-input"></div>
        </div>
        
        <h4 style="margin-top: 15px; margin-bottom: 10px; font-size: 14px;">Phân bổ Sản lượng & BOM</h4>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Sản phẩm</th><th>YC</th><th width="150">SL Kế hoạch</th><th width="200">Áp dụng BOM</th></tr></thead>
                <tbody id="fm_products"></tbody>
            </table>
        </div>
    </div>
    <div class="modal-footer">
        <button class="btn btn-white" onclick="closeModal('createModal')">Hủy</button>
        <button class="btn btn-dark-blue" id="btnSavePlan" onclick="savePlan()">Lưu & Gửi duyệt</button>
    </div>
</div></div>

<!-- Modal Chi tiết -->
<div class="modal-overlay" id="detailModal"><div class="modal-content large">
    <div class="modal-header"><h3 class="card-title">Chi tiết Kế hoạch</h3><button class="close-btn" onclick="closeModal('detailModal')">&times;</button></div>
    <div class="modal-body">
        <div class="info-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; font-weight: 600; margin-bottom: 15px;">
            <div id="v_ma"></div><div id="v_yc"></div><div id="v_tt"></div>
            <div id="v_ngay"></div><div id="v_han"></div>
            <div style="grid-column: span 3;" id="v_ghi_chu"></div>
            <div style="grid-column: span 3; color: var(--color-tertiary); display: none;" id="v_ly_do_tu_choi"></div>
        </div>
        <h4 style="margin-bottom: 10px; font-size: 14px;">Sản phẩm kế hoạch</h4>
        <table class="table" style="margin-bottom: 20px;">
            <thead><tr><th>Mã SP</th><th>Tên sản phẩm</th><th>ĐVT</th><th style="text-align: right;">Số lượng</th><th>Mã BOM</th></tr></thead>
            <tbody id="v_items"></tbody>
        </table>
        <h4 style="margin-bottom: 10px; font-size: 14px;">Vật tư dự tính (Đối chiếu tồn kho)</h4>
        <table class="table">
            <thead><tr><th>Mã VT</th><th>Tên VT</th><th style="text-align: right;">Cần sử dụng</th><th style="text-align: right;">Tồn kho</th><th>Đánh giá</th></tr></thead>
            <tbody id="v_materials"></tbody>
        </table>
    </div>
    <div class="modal-footer">
        <button class="btn btn-white" onclick="closeModal('detailModal')">Đóng</button>
        <button class="btn btn-dark-blue" id="btnEditPlan" onclick="openEditModal()" style="display: none;">Sửa</button>
        <button class="btn btn-red" id="btnDeletePlan" onclick="deletePlan()" style="display: none;">Xóa</button>
    </div>
</div></div>

<script src="../assets/js/lapkehoach.js?v=<?= filemtime(__DIR__ . '/../assets/js/lapkehoach.js') ?>"></script>
<script src="../assets/js/pagination.js"></script>
</body>
</html>