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
    <title>Tiếp nhận yêu cầu sản xuất</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/yeucau.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
    <link rel="stylesheet" href="../assets/css/rejection-dialog.css?v=<?= filemtime(__DIR__ . '/../assets/css/rejection-dialog.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <h2 class="card-title" style="margin-bottom: 24px;">Tiếp nhận Yêu cầu Sản xuất</h2>

    <!-- Thống kê tổng quan -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-title">Chờ tiếp nhận</div>
            <div class="stat-value" id="st_cho">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Đã tiếp nhận (Đang lên KH)</div>
            <div class="stat-value" id="st_da">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Từ chối</div>
            <div class="stat-value" id="st_tu_choi" style="color: var(--color-tertiary);">0</div>
        </div>
    </div>

    <!-- Bảng danh sách yêu cầu -->
    <div class="card">
        <div class="card-body">
            <div class="filter-row">
                <input type="text" id="searchInput" class="form-input" placeholder="Tìm mã yêu cầu, mục đích..." style="width: 300px;">
                <select id="statusFilter" class="form-input" style="width: 200px;">
                    <option value="">Tất cả trạng thái</option>
                    <option value="Chờ duyệt">Chờ tiếp nhận</option>
                    <option value="Đã duyệt">Đã tiếp nhận</option>
                    <option value="Từ chối">Từ chối</option>
                </select>
                <input type="date" id="dateFilter" class="form-input" style="width: 180px;">
            </div>

            <div class="table-responsive">
                <table class="table" id="dataTable">
                    <thead>
                        <tr>
                            <th>Mã YC</th>
                            <th>Ngày YC</th>
                            <th>Hạn hoàn thành</th>
                            <th>Người lập</th>
                            <th>Mục đích</th>
                            <th>Trạng thái</th>
                            <th style="text-align: right;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Chi tiết & Xét duyệt -->
<div class="modal-overlay" id="detailModal">
    <div class="modal-content large">
        <div class="modal-header">
            <h3 class="card-title" id="modalTitle">Chi tiết Yêu cầu</h3>
            <button class="close-btn" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="info-grid">
                <div class="info-item"><div class="label">Mã Yêu Cầu</div><div class="value" id="v_ma"></div></div>
                <div class="info-item"><div class="label">Ngày YC</div><div class="value" id="v_ngay"></div></div>
                <div class="info-item"><div class="label">Hạn HT</div><div class="value" id="v_han"></div></div>
                <div class="info-item"><div class="label">Người lập</div><div class="value" id="v_nguoi"></div></div>
                <div class="info-item"><div class="label">Trạng thái</div><div class="value" id="v_tt"></div></div>
                <div class="info-item" style="grid-column: span 3;"><div class="label">Mục đích</div><div class="value" id="v_muc_dich"></div></div>
                <div class="info-item" id="rejectionReasonField" style="grid-column: span 3; display: none;"><div class="label">Lý do từ chối</div><div class="value" id="v_ly_do_tu_choi"></div></div>
            </div>

            <div class="detail-group">
                <h4>1. Danh sách Sản phẩm yêu cầu</h4>
                <table class="table">
                    <thead><tr><th>Mã SP</th><th>Tên sản phẩm</th><th>ĐVT</th><th style="text-align: right;">Số lượng</th><th>Tình trạng BOM</th></tr></thead>
                    <tbody id="v_products"></tbody>
                </table>
            </div>

            <div class="detail-group">
                <h4>2. Đối chiếu Vật tư (Dự kiến)</h4>
                <table class="table">
                    <thead><tr><th>Mã VT</th><th>Tên vật tư</th><th>ĐVT</th><th style="text-align: right;">Tổng cần</th><th style="text-align: right;">Tồn kho</th><th>Đánh giá</th></tr></thead>
                    <tbody id="v_materials"></tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer" id="modalActions">
            <!-- Render nút động -->
        </div>
    </div>
</div>

<script src="../assets/js/rejection-dialog.js?v=<?= filemtime(__DIR__ . '/../assets/js/rejection-dialog.js') ?>"></script>
<script src="../assets/js/yeucau.js?v=<?= filemtime(__DIR__ . '/../assets/js/yeucau.js') ?>"></script>
<script src="../assets/js/pagination.js"></script>
</body>
</html>