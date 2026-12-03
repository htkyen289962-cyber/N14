<?php
session_start();
if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'kehoach') { header("Location: ../index.php"); exit; }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Tra cứu Lệnh Sản xuất - Kế hoạch</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/tracuu.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include '../includes/header.php'; ?>
<div class="page-container">
    <h2 class="card-title" style="margin-bottom: 24px;">Tra cứu Lệnh Sản xuất</h2>
    <div class="card">
        <div class="card-body">
            <div class="filter-row">
                <input type="text" id="searchInput" class="form-input" placeholder="Tìm mã lệnh, sản phẩm...">
                <select id="statusFilter" class="form-input">
                    <option value="">Tất cả trạng thái</option>
                    <option value="Chờ thực hiện">Chờ thực hiện</option>
                    <option value="Đang thực hiện">Đang thực hiện</option>
                    <option value="Hoàn thành">Hoàn thành</option>
                    <option value="Hủy">Hủy</option>
                </select>
                <input type="date" id="dateFilter" class="form-input" title="Lọc theo ngày bắt đầu">
            </div>
            <div class="table-responsive">
                <table class="table" id="dataTable">
                    <thead><tr><th>Mã Lệnh</th><th>Sản phẩm</th><th>ĐVT</th><th style="text-align:right">Chỉ tiêu SX</th><th>Ngày bắt đầu</th><th>Hạn HT</th><th>Trạng thái</th><th style="text-align:right">Tra cứu</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="detailModal"><div class="modal-content large">
    <div class="modal-header"><h3 class="card-title">Chi tiết Lệnh Sản xuất</h3><button class="close-btn" onclick="closeModal('detailModal')">&times;</button></div>
    <div class="modal-body">
        <div class="info-grid">
            <div class="info-item"><div class="label">Mã Lệnh</div><div class="value" id="v_ma"></div></div>
            <div class="info-item"><div class="label">Sản phẩm</div><div class="value" id="v_sp"></div></div>
            <div class="info-item"><div class="label">BOM Áp dụng</div><div class="value" id="v_bom"></div></div>
            <div class="info-item"><div class="label">Chỉ tiêu SX</div><div class="value" id="v_sl"></div></div>
            <div class="info-item"><div class="label">Ngày bắt đầu</div><div class="value" id="v_bd"></div></div>
            <div class="info-item"><div class="label">Hạn HT</div><div class="value" id="v_han"></div></div>
            <div class="info-item"><div class="label">Trạng thái</div><div class="value" id="v_tt"></div></div>
            <div class="info-item"><div class="label">Người lập</div><div class="value" id="v_nguoi"></div></div>
        </div>
        <h4 style="margin-top:20px; margin-bottom:10px; font-size:14px;">Vật tư cần cấp (Định mức)</h4>
        <table class="table"><thead><tr><th>Mã VT</th><th>Tên VT</th><th>ĐVT</th><th style="text-align:right">Cần cấp</th><th>Ghi chú</th></tr></thead><tbody id="v_vt"></tbody></table>
    </div>
    <div class="modal-footer"><button class="btn btn-white" onclick="closeModal('detailModal')">Đóng</button></div>
</div></div>
<script src="../assets/js/tracuulenh.js"></script>
<script src="../assets/js/pagination.js"></script>
</body></html>