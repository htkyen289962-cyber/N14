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
    <title>Tiến độ & Sản lượng - Quản đốc</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/tiendo.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <h2 class="card-title" style="margin-bottom: 20px;">Theo dõi Tiến độ & Sản lượng</h2>

    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-title">Lệnh đang thực hiện</div>
            <div class="stat-value" id="stat-active">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Lệnh hoàn thành</div>
            <div class="stat-value" id="stat-completed">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Tổng sản lượng đạt</div>
            <div class="stat-value" id="stat-yield">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Tổng phế phẩm</div>
            <div class="stat-value" id="stat-defect" style="color: var(--color-tertiary);">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Tổng hao hụt</div>
            <div class="stat-value" id="stat-loss">0</div>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="padding: 16px 24px;">
            <div class="filter-row">
                <input type="text" id="searchInput" class="form-input" placeholder="Tìm mã lệnh, mã hoặc tên SP..." style="width: 300px;">
                <select id="statusFilter" class="form-input" style="width: 200px;">
                    <option value="">Tất cả trạng thái</option>
                    <option value="Chờ thực hiện">Chờ thực hiện</option>
                    <option value="Đang thực hiện">Đang thực hiện</option>
                    <option value="Tạm dừng">Tạm dừng</option>
                    <option value="Hoàn thành">Hoàn thành</option>
                </select>
                <select id="alertFilter" class="form-input" style="width: 200px;">
                    <option value="">Tất cả tiến độ</option>
                    <option value="slow">Chậm tiến độ</option>
                    <option value="defect">Có phát sinh phế phẩm</option>
                    <option value="loss">Có phát sinh hao hụt</option>
                </select>
            </div>

            <div class="table-responsive">
                <table class="table" id="progressTable">
                    <thead>
                        <tr>
                            <th>Mã Lệnh</th>
                            <th>Sản phẩm</th>
                            <th style="text-align: right;">Chỉ tiêu</th>
                            <th style="text-align: right;">Đạt</th>
                            <th style="text-align: right;">Phế phẩm</th>
                            <th style="text-align: right;">Hao hụt</th>
                            <th>Tiến độ</th>
                            <th>Hạn hoàn thành</th>
                            <th style="text-align: right;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Chi Tiết Tiến Độ -->
<div class="modal-overlay" id="detailModal">
    <div class="modal-content large">
        <div class="modal-header">
            <h3 class="card-title" id="modalTitle">Chi tiết Tiến độ Lệnh</h3>
            <button class="close-btn" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="detail-group">
                <div class="info-grid">
                    <div class="info-item"><div class="label">Mã Lệnh</div><div class="value" id="v_ma_lenh"></div></div>
                    <div class="info-item"><div class="label">Sản phẩm</div><div class="value" id="v_san_pham"></div></div>
                    <div class="info-item"><div class="label">Trạng thái</div><div class="value" id="v_trang_thai"></div></div>
                    <div class="info-item"><div class="label">Chỉ tiêu SX</div><div class="value" id="v_chi_tieu"></div></div>
                    <div class="info-item"><div class="label">Đã hoàn thành</div><div class="value" id="v_tong_dat"></div></div>
                    <div class="info-item"><div class="label">Phế phẩm</div><div class="value" id="v_tong_loi" style="color: var(--color-tertiary);"></div></div>
                    <div class="info-item"><div class="label">Hao hụt</div><div class="value" id="v_tong_hao_hut"></div></div>
                </div>
            </div>

            <div class="detail-group">
                <h4>Lịch sử ghi nhận (Theo ca)</h4>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mã lần ghi</th>
                            <th>Thời gian</th>
                            <th>Ca làm việc</th>
                            <th>Nhân viên</th>
                            <th style="text-align: right;">SL Đạt</th>
                            <th style="text-align: right;">SL Phế phẩm</th>
                            <th style="text-align: right;">SL Hao hụt</th>
                            <th>Ghi chú</th>
                        </tr>
                    </thead>
                    <tbody id="v_history"></tbody>
                </table>
            </div>
                    <div class="detail-group">
                        <h4>Sự cố và hướng xử lý</h4>
                        <table class="table">
                            <thead><tr><th>Thời gian</th><th>Loại sự cố</th><th>Mô tả</th><th>Dừng (phút)</th><th>Trạng thái / xử lý</th></tr></thead>
                            <tbody id="v_incidents"></tbody>
                        </table>
                    </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-white" onclick="closeModal()">Đóng</button>
        </div>
    </div>
</div>

<script src="../assets/js/tiendo.js"></script>
<script src="../assets/js/pagination.js"></script>
</body>
</html>