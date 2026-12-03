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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý định mức BOM - Kế hoạch</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dinhmuc.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <h2 class="card-title">Quản lý định mức nguyên vật liệu (BOM)</h2>
        <button class="btn btn-dark-blue" onclick="openCreateModal()">+ Tạo định mức mới</button>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="filter-row">
                <input type="text" id="searchInput" class="form-input" placeholder="Tìm mã BOM, sản phẩm..." style="width: 250px;">
                <select id="statusFilter" class="form-input" style="width: 180px;">
                    <option value="">Tất cả trạng thái</option>
                    <option value="Chưa duyệt">Chưa duyệt (Chờ duyệt)</option>
                    <option value="Đã duyệt">Đã duyệt</option>
                    <option value="Từ chối">Từ chối</option>
                    <option value="Hết hiệu lực">Hết hiệu lực</option>
                </select>
            </div>
            
            <div class="table-responsive">
                <table class="table" id="dataTable">
                    <thead><tr><th>Mã BOM</th><th>Sản phẩm</th><th>Phiên bản</th><th>Trạng thái</th><th>Ngày tạo</th><th>Người lập</th><th style="text-align: right;">Thao tác</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Thêm/Sửa BOM -->
<div class="modal-overlay" id="formModal">
    <div class="modal-content large">
        <div class="modal-header"><h3 class="card-title" id="formTitle">Tạo Định mức BOM</h3><button class="close-btn" onclick="closeModal('formModal')">&times;</button></div>
        <div class="modal-body">
            <input type="hidden" id="fm_ma_bom">
            <div style="display:flex; gap:16px;">
                <div class="form-group" style="flex:2;"><label class="form-label">Sản phẩm *</label><select id="fm_sp" class="form-input"></select></div>
                <div class="form-group" style="flex:1;"><label class="form-label">Phiên bản *</label><input type="text" id="fm_version" class="form-input" value="1.0"></div>
            </div>
            <div style="display:flex; gap:16px;">
                <div class="form-group" style="flex:1;"><label class="form-label">Ngày tạo *</label><input type="date" id="fm_ngay_tao" class="form-input"></div>
                <div class="form-group" style="flex:1;"><label class="form-label">Hết hiệu lực (Bỏ trống nếu vô thời hạn)</label><input type="date" id="fm_hsd" class="form-input"></div>
            </div>
            <div class="form-group"><label class="form-label">Ghi chú</label><input type="text" id="fm_ghi_chu" class="form-input"></div>

            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: 20px; margin-bottom: 10px;">
                <h4 style="font-size: 14px; font-weight: 600;">Danh sách vật tư cấu thành</h4>
                <button class="btn btn-outlined" onclick="addMaterialRow()">+ Thêm vật tư</button>
            </div>
            <table class="table">
                <thead><tr><th>Vật tư</th><th width="150">ĐVT</th><th width="150">Định lượng</th><th width="80" style="text-align:center;">Xóa</th></tr></thead>
                <tbody id="fm_materials"></tbody>
            </table>
        </div>
        <div class="modal-footer"><button class="btn btn-white" onclick="closeModal('formModal')">Hủy</button><button class="btn btn-dark-blue" onclick="saveBOM()">Lưu BOM & Gửi duyệt</button></div>
    </div>
</div>

<!-- Modal Chi tiết BOM -->
<div class="modal-overlay" id="detailModal">
    <div class="modal-content large">
        <div class="modal-header"><h3 class="card-title" id="detailTitle">Chi tiết BOM</h3><button class="close-btn" onclick="closeModal('detailModal')">&times;</button></div>
        <div class="modal-body">
            <div class="info-grid">
                <div class="info-item"><div class="label">Mã BOM</div><div class="value" id="v_ma"></div></div>
                <div class="info-item"><div class="label">Sản phẩm</div><div class="value" id="v_sp"></div></div>
                <div class="info-item"><div class="label">Phiên bản</div><div class="value" id="v_ver"></div></div>
                <div class="info-item"><div class="label">Trạng thái</div><div class="value" id="v_tt"></div></div>
                <div class="info-item"><div class="label">Ngày hiệu lực</div><div class="value" id="v_date"></div></div>
                <div class="info-item"><div class="label">Ghi chú</div><div class="value" id="v_ghi_chu"></div></div>
            </div>

            <h4 style="margin-top:20px; font-size:14px; font-weight:600;">Định mức vật tư</h4>
            <table class="table"><thead><tr><th>Mã VT</th><th>Tên vật tư</th><th>ĐVT</th><th style="text-align:right;">Định lượng</th></tr></thead><tbody id="v_items"></tbody></table>

            <div id="box_history" style="display:none; margin-top:20px;">
                <h4 style="font-size:14px; font-weight:600;">Lịch sử phiên bản</h4>
                <table class="table"><thead><tr><th>Mã BOM</th><th>Phiên bản</th><th>Ngày hiệu lực</th><th>Trạng thái</th><th style="text-align:right">Xem</th></tr></thead><tbody id="v_history"></tbody></table>
            </div>
        </div>
        <div class="modal-footer" id="v_actions"></div>
    </div>
</div>

<div class="modal-overlay" id="materialModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="card-title">Thêm vật tư mới</h3>
            <button class="close-btn" type="button" onclick="closeModal('materialModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="materialForm">
                <div class="form-group">
                    <label class="form-label" for="newMaterialId">Mã vật tư *</label>
                    <input type="text" id="newMaterialId" class="form-input" maxlength="20" required placeholder="Ví dụ: VTU014">
                </div>
                <div class="form-group">
                    <label class="form-label" for="newMaterialName">Tên vật tư *</label>
                    <input type="text" id="newMaterialName" class="form-input" maxlength="150" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="newMaterialUnit">Đơn vị tính</label>
                    <input type="text" id="newMaterialUnit" class="form-input" maxlength="30" placeholder="Ví dụ: tấm">
                </div>
                <div class="form-group">
                    <label class="form-label" for="newMaterialSpec">Quy cách</label>
                    <input type="text" id="newMaterialSpec" class="form-input" maxlength="255">
                </div>
                <div class="form-group">
                    <label class="form-label" for="newMaterialType">Loại vật tư *</label>
                    <select id="newMaterialType" class="form-input" required></select>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-white" type="button" onclick="closeModal('materialModal')">Hủy</button>
            <button class="btn btn-dark-blue" type="submit" form="materialForm" id="saveMaterialButton">Lưu vật tư</button>
        </div>
    </div>
</div>

<div class="modal-overlay" id="materialTypeModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="card-title">Thêm loại vật tư mới</h3>
            <button class="close-btn" type="button" onclick="closeModal('materialTypeModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="materialTypeForm">
                <div class="form-group">
                    <label class="form-label" for="newMaterialTypeId">Mã loại vật tư *</label>
                    <input type="text" id="newMaterialTypeId" class="form-input" maxlength="20" required placeholder="Ví dụ: LVT07">
                </div>
                <div class="form-group">
                    <label class="form-label" for="newMaterialTypeName">Tên loại vật tư *</label>
                    <input type="text" id="newMaterialTypeName" class="form-input" maxlength="100" required>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-white" type="button" onclick="closeModal('materialTypeModal')">Hủy</button>
            <button class="btn btn-dark-blue" type="submit" form="materialTypeForm" id="saveMaterialTypeButton">Lưu loại vật tư</button>
        </div>
    </div>
</div>

<script src="../assets/js/dinhmuc.js?v=<?= filemtime(__DIR__ . '/../assets/js/dinhmuc.js') ?>"></script>
<script src="../assets/js/pagination.js"></script>
</body>
</html>