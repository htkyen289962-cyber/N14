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
    <title>Tra cứu Nhu cầu Vật tư</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/vattu_kehoach.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <h2 class="card-title" style="margin-bottom: 20px;">Tra cứu Nhu cầu Vật tư</h2>

    <!-- Thống kê -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-title">Tổng Nhu Cầu Tích Lũy</div>
            <div class="stat-value" id="st_demand">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Mặt hàng tồn kho thấp</div>
            <div class="stat-value" id="st_low" style="color: #d97706;">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Mặt hàng Thiếu hụt</div>
            <div class="stat-value" id="st_shortage" style="color: var(--color-tertiary);">0</div>
        </div>
    </div>

    <!-- Danh sách đối chiếu -->
    <div class="card">
        <div class="card-body">
            <div class="filter-row">
                <input type="text" id="searchInput" class="form-input" placeholder="Tìm mã hoặc tên vật tư..." style="width: 250px;">
                <select id="typeFilter" class="form-input" style="width: 200px;"><option value="">Tất cả loại vật tư</option></select>
                <select id="statusFilter" class="form-input" style="width: 200px;">
                    <option value="">Tất cả tình trạng</option>
                    <option value="du">Đủ vật tư</option>
                    <option value="thieu">Thiếu hụt</option>
                </select>
            </div>

            <div class="table-responsive">
                <table class="table" id="dataTable">
                    <thead>
                        <tr>
                            <th>Mã VT</th>
                            <th>Tên vật tư</th>
                            <th>Loại vật tư</th>
                            <th>ĐVT</th>
                            <th style="text-align: right;">Tồn kho</th>
                            <th style="text-align: right;">Tổng nhu cầu</th>
                            <th>Tình trạng</th>
                            <th style="text-align: right;">Chi tiết</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Chi Tiết Vật Tư & Đối chiếu Nhu cầu -->
<div class="modal-overlay" id="detailModal">
    <div class="modal-content large">
        <div class="modal-header">
            <h3 class="card-title" id="modalTitle">Chi tiết Vật tư & Nhu cầu</h3>
            <button class="close-btn" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body" style="padding-top: 10px;">
            <div class="nav-tabs">
                <div class="nav-tab active" onclick="switchTab('tab-nhucau')">Nhu cầu từ Kế hoạch</div>
                <div class="nav-tab" onclick="switchTab('tab-tonkho')">Tồn kho hiện tại</div>
            </div>
            
            <div id="tab-nhucau" class="tab-content active">
                <table class="table">
                    <thead><tr><th>Mã Kế hoạch</th><th>Trạng thái KH</th><th>Sản phẩm</th><th style="text-align: right;">SL Sản phẩm</th><th style="text-align: right;">Nhu cầu Vật tư</th></tr></thead>
                    <tbody id="v_demandList"></tbody>
                </table>
            </div>

            <div id="tab-tonkho" class="tab-content">
                <table class="table">
                    <thead><tr><th>Kho</th><th style="text-align: right;">Số lượng tồn</th><th>Cập nhật lần cuối</th></tr></thead>
                    <tbody id="v_stockList"></tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer"><button class="btn btn-white" onclick="closeModal()">Đóng</button></div>
    </div>
</div>

<script src="../assets/js/vattu_kehoach.js"></script>
<script src="../assets/js/pagination.js"></script>
</body>
</html>