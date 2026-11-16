<?php
session_start();
if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    header("Location: ../index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý vật tư - Quản đốc</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .page-container { padding: 24px; max-width: 1400px; margin: 0 auto; }
        .stats-row { display: flex; gap: 20px; margin-bottom: 24px; }
        .stat-card { flex: 1; padding: 20px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--bg-surface); }
        .stat-title { font-size: 13px; color: var(--text-muted); text-transform: uppercase; font-weight: 600; margin-bottom: 8px; }
        .stat-value { font-size: 24px; font-weight: 700; color: var(--color-primary); }
        .filter-row { display: flex; gap: 16px; margin-bottom: 20px; justify-content: space-between; }
        .filter-group { display: flex; gap: 12px; }
        
        /* Modal chung */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center; }
        .modal-overlay.show { display: flex; }
        .modal-content { background: var(--bg-surface); width: 600px; max-width: 95%; max-height: 90vh; border-radius: 8px; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
        .modal-content.large { width: 900px; }
        .modal-header { padding: 16px 24px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; background: #fff; }
        .modal-body { padding: 24px; overflow-y: auto; }
        .modal-footer { padding: 16px 24px; border-top: 1px solid var(--border-color); background: #f8fafc; display: flex; justify-content: flex-end; gap: 12px; }
        .close-btn { background: none; border: none; font-size: 20px; cursor: pointer; color: var(--text-muted); }
        
        .form-group { margin-bottom: 16px; }
        .form-label { display: block; font-weight: 600; font-size: 13px; color: var(--text-main); margin-bottom: 6px; }
        .form-input { width: 100%; }
        
        .nav-tabs { display: flex; border-bottom: 1px solid var(--border-color); margin-bottom: 20px; }
        .nav-tab { padding: 10px 20px; cursor: pointer; font-weight: 600; color: var(--text-muted); border-bottom: 2px solid transparent; }
        .nav-tab.active { color: var(--color-secondary); border-bottom-color: var(--color-secondary); }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
    </style>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 class="card-title">Quản lý vật tư</h2>
        <div>
            <button class="btn btn-outlined" id="btnManageTypes" style="display: none;" onclick="openTypeModal()">Quản lý Loại VT</button>
            <button class="btn btn-dark-blue" id="btnAddMaterial" style="display: none;" onclick="openMaterialModal()">+ Thêm vật tư mới</button>
        </div>
    </div>

    <!-- Thống kê -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-title">Tổng số vật tư</div>
            <div class="stat-value" id="stat-total">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Có tồn kho</div>
            <div class="stat-value" id="stat-instock">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Hết hàng</div>
            <div class="stat-value" id="stat-outstock" style="color: var(--color-tertiary);">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Số loại vật tư</div>
            <div class="stat-value" id="stat-types">0</div>
        </div>
    </div>

    <!-- Danh sách -->
    <div class="card">
        <div class="card-body" style="padding: 16px 24px;">
            <div class="filter-row">
                <div class="filter-group">
                    <input type="text" id="searchInput" class="form-input" placeholder="Tìm mã hoặc tên vật tư..." style="width: 250px;">
                    <select id="typeFilter" class="form-input" style="width: 200px;">
                        <option value="">Tất cả loại vật tư</option>
                    </select>
                    <select id="stockFilter" class="form-input" style="width: 150px;">
                        <option value="">Tình trạng tồn</option>
                        <option value="in_stock">Còn hàng</option>
                        <option value="out_stock">Hết hàng</option>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table" id="materialTable">
                    <thead>
                        <tr>
                            <th>Mã VT</th>
                            <th>Tên vật tư</th>
                            <th>Loại vật tư</th>
                            <th>Quy cách</th>
                            <th>ĐVT</th>
                            <th style="text-align: right;">Tổng tồn kho</th>
                            <th style="text-align: right;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Dữ liệu render bằng JS -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Thêm/Sửa Vật tư -->
<div class="modal-overlay" id="materialModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="card-title" id="materialModalTitle">Thêm vật tư mới</h3>
            <button class="close-btn" onclick="closeMaterialModal()">&times;</button>
        </div>
        <form id="materialForm" onsubmit="saveMaterial(event)">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Mã vật tư *</label>
                    <input type="text" id="fm_ma_vat_tu" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Tên vật tư *</label>
                    <input type="text" id="fm_ten_vat_tu" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Loại vật tư *</label>
                    <select id="fm_ma_loai_vt" class="form-input" required></select>
                </div>
                <div style="display: flex; gap: 16px;">
                    <div class="form-group" style="flex: 1;">
                        <label class="form-label">Đơn vị tính</label>
                        <input type="text" id="fm_don_vi_tinh" class="form-input">
                    </div>
                    <div class="form-group" style="flex: 2;">
                        <label class="form-label">Quy cách</label>
                        <input type="text" id="fm_quy_cach" class="form-input">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" onclick="closeMaterialModal()">Hủy</button>
                <button type="submit" class="btn btn-dark-blue">Lưu thông tin</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Xem Chi Tiết Tồn Kho & Nhu cầu (View only) -->
<div class="modal-overlay" id="detailModal">
    <div class="modal-content large">
        <div class="modal-header">
            <h3 class="card-title" id="detailModalTitle">Chi tiết Vật tư</h3>
            <button class="close-btn" onclick="closeDetailModal()">&times;</button>
        </div>
        <div class="modal-body" style="padding-top: 10px;">
            <div class="nav-tabs">
                <div class="nav-tab active" onclick="switchTab('tab-tonkho')">Tồn kho hiện tại</div>
                <div class="nav-tab" onclick="switchTab('tab-nhucau')">Nhu cầu sản xuất</div>
            </div>
            
            <!-- Tab Tồn kho -->
            <div id="tab-tonkho" class="tab-content active">
                <table class="table">
                    <thead>
                        <tr><th>Kho</th><th>Số lượng tồn</th><th>Cập nhật lần cuối</th></tr>
                    </thead>
                    <tbody id="v_stockList"></tbody>
                </table>
            </div>

            <!-- Tab Nhu cầu -->
            <div id="tab-nhucau" class="tab-content">
                <table class="table">
                    <thead>
                        <tr><th>Lệnh sản xuất</th><th>Trạng thái</th><th>Sản phẩm</th><th>Cần cấp</th><th>Đã cấp</th><th>Còn thiếu</th></tr>
                    </thead>
                    <tbody id="v_demandList"></tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-white" onclick="closeDetailModal()">Đóng</button>
        </div>
    </div>
</div>

<script src="../assets/js/vattu.js"></script>
</body>
</html>