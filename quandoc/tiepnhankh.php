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
    <title>Tiếp nhận kế hoạch - Quản đốc</title>
    <!-- Liên kết CSS hệ thống -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Liên kết CSS dành riêng cho trang Tiếp nhận kế hoạch -->
    <link rel="stylesheet" href="../assets/css/tiepnhankh.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <div class="page-container">
        <h2 class="card-title" style="margin-bottom: 20px;">Tiếp nhận kế hoạch sản xuất</h2>

        <!-- Stats Section -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-title">Tổng kế hoạch</div>
                <div class="stat-value" id="stat-total">0</div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Chờ duyệt</div>
                <div class="stat-value" id="stat-pending">0</div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Đã phê duyệt</div>
                <div class="stat-value" id="stat-approved">0</div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Từ chối</div>
                <div class="stat-value" id="stat-rejected">0</div>
            </div>
        </div>

        <!-- Main Card -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Danh sách kế hoạch chờ xử lý</h3>
            </div>
            <div class="card-body" style="padding: 16px 24px;">
                <div class="filter-row">
                    <input type="text" id="searchInput" class="form-input" placeholder="Tìm mã KH hoặc mã YC..." style="width: 250px;">
                    <select id="statusFilter" class="form-input" style="width: 180px;">
                        <option value="">Tất cả trạng thái</option>
                        <option value="Chờ duyệt">Chờ duyệt</option>
                        <option value="Đã duyệt">Đã duyệt</option>
                        <option value="Từ chối">Từ chối</option>
                    </select>
                </div>

                <div class="table-responsive">
                    <table class="table" id="planTable">
                        <thead>
                            <tr>
                                <th>Mã Kế hoạch</th>
                                <th>Mã Yêu cầu</th>
                                <th>Người lập</th>
                                <th>Ngày lập</th>
                                <th>Dự kiến thực hiện</th>
                                <th>Trạng thái</th>
                                <th style="text-align: right;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Dữ liệu được render qua JS -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Chi tiết kế hoạch -->
    <div class="modal-overlay" id="detailModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="card-title" id="modalTitle">Chi tiết Kế hoạch</h3>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="detail-group">
                    <h4>Thông tin chung</h4>
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="label">Mã kế hoạch</div>
                            <div class="value" id="v_ma_kh"></div>
                        </div>
                        <div class="info-item">
                            <div class="label">Mã yêu cầu SX</div>
                            <div class="value" id="v_ma_yc"></div>
                        </div>
                        <div class="info-item">
                            <div class="label">Người lập</div>
                            <div class="value" id="v_nguoi_lap"></div>
                        </div>
                        <div class="info-item">
                            <div class="label">Ngày lập</div>
                            <div class="value" id="v_ngay_lap"></div>
                        </div>
                        <div class="info-item">
                            <div class="label">Dự kiến thực hiện</div>
                            <div class="value" id="v_du_kien"></div>
                        </div>
                        <div class="info-item">
                            <div class="label">Mục đích yêu cầu</div>
                            <div class="value" id="v_muc_dich"></div>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="label">Ghi chú kế hoạch</div>
                        <div class="value" id="v_ghi_chu"></div>
                    </div>
                </div>

                <div class="detail-group">
                    <h4>Sản phẩm & BOM</h4>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Mã SP</th>
                                <th>Tên sản phẩm</th>
                                <th>ĐVT</th>
                                <th>Mã BOM</th>
                                <th>SL Dự kiến</th>
                            </tr>
                        </thead>
                        <tbody id="v_products"></tbody>
                    </table>
                </div>

                <div class="detail-group">
                    <h4>Nhu cầu vật tư & Tồn kho</h4>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Mã VT</th>
                                <th>Tên vật tư</th>
                                <th>ĐVT</th>
                                <th>Số lượng cần</th>
                                <th>Tồn kho hiện tại</th>
                                <th>Đánh giá</th>
                            </tr>
                        </thead>
                        <tbody id="v_materials"></tbody>
                    </table>
                </div>

                <div id="rejectReasonBlock">
                    <label class="info-item">
                        <div class="label" style="color: var(--color-tertiary);">Vui lòng nhập lý do từ chối:</div>
                        <textarea id="txtRejectReason" class="form-textarea" placeholder="Nhập lý do..."></textarea>
                    </label>
                </div>
            </div>
            <div class="modal-footer" id="modalActionButtons">
                <button class="btn btn-white" onclick="closeModal()">Đóng</button>
                <button class="btn btn-red" id="btnShowReject" onclick="showRejectInput()">Từ chối</button>
                <button class="btn btn-red" id="btnConfirmReject" onclick="processPlan('tuchoi')" style="display:none;">Xác nhận Từ chối</button>
                <button class="btn btn-dark-blue" id="btnApprove" onclick="processPlan('duyet')">Phê duyệt</button>
            </div>
        </div>
    </div>

    <!-- Liên kết file JS -->
    <script src="../assets/js/tiepnhankh.js"></script>
    <script src="../assets/js/pagination.js"></script>
</body>

</html>