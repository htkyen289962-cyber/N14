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
    <title>Tra cứu BOM</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/tracuubom.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <h2 class="card-title" style="margin-bottom: 24px;">Tra cứu BOM</h2>

    <div class="card">
        <div class="card-body" style="padding: 16px 24px;">
            <div class="filter-row">
                <input type="text" id="searchInput" class="form-input" placeholder="Tìm theo mã BOM, mã hoặc tên SP..." style="width: 300px;">
                <select id="statusFilter" class="form-input" style="width: 200px;">
                    <option value="">Tất cả trạng thái</option>
                    <option value="Chưa duyệt">Chưa duyệt</option>
                    <option value="Đã duyệt">Đã duyệt</option>
                    <option value="Hết hiệu lực">Hết hiệu lực</option>
                    <option value="Từ chối">Từ chối</option>
                </select>
            </div>

            <div class="table-responsive">
                <table class="table" id="bomTable">
                    <thead>
                        <tr>
                            <th>Mã BOM</th>
                            <th>Mã Sản phẩm</th>
                            <th>Tên sản phẩm</th>
                            <th>Phiên bản</th>
                            <th>Trạng thái</th>
                            <th>Ngày tạo</th>
                            <th>Hết hiệu lực</th>
                            <th style="text-align: right;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Render by JS -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Chi tiết BOM -->
<div class="modal-overlay" id="detailModal">
    <div class="modal-content large">
        <div class="modal-header">
            <h3 class="card-title" id="modalTitle">Chi tiết BOM</h3>
            <button class="close-btn" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="detail-group">
                <h4>Thông tin sản phẩm & BOM</h4>
                <div class="info-grid">
                    <div class="info-item"><div class="label">Mã BOM</div><div class="value" id="v_ma_bom"></div></div>
                    <div class="info-item"><div class="label">Phiên bản</div><div class="value" id="v_version"></div></div>
                    <div class="info-item"><div class="label">Sản phẩm</div><div class="value" id="v_san_pham"></div></div>
                    <div class="info-item"><div class="label">Trạng thái</div><div class="value" id="v_trang_thai"></div></div>
                    <div class="info-item"><div class="label">Ngày lập</div><div class="value" id="v_ngay_tao"></div></div>
                    <div class="info-item"><div class="label">Ngày hết hiệu lực</div><div class="value" id="v_ngay_het_hieu_luc"></div></div>
                    <div class="info-item" id="rejectionReasonField" style="display: none;"><div class="label">Lý do từ chối</div><div class="value" id="v_ly_do_tu_choi"></div></div>
                </div>
            </div>

            <div class="detail-group">
                <h4>Định mức vật tư cấu thành</h4>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mã VT</th>
                            <th>Tên vật tư</th>
                            <th>Quy cách</th>
                            <th>ĐVT</th>
                            <th style="text-align: right;">Định lượng</th>
                        </tr>
                    </thead>
                    <tbody id="v_materials"></tbody>
                </table>
            </div>

            <div class="detail-group" id="otherVersionsBlock" style="display: none;">
                <h4>Các phiên bản khác của sản phẩm này</h4>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mã BOM</th>
                            <th>Phiên bản</th>
                            <th>Trạng thái</th>
                            <th>Ngày tạo</th>
                            <th style="text-align: right;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="v_other_versions"></tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-white" onclick="closeModal()">Đóng</button>
        </div>
    </div>
</div>

<script src="../assets/js/tracuubom.js"></script>
<script src="../assets/js/pagination.js"></script>
</body>
</html>