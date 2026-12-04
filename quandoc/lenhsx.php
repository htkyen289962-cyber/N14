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
    <title>Quản lý Lệnh sản xuất</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/lenhsx.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <div class="page-container">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 class="card-title">Quản lý Lệnh sản xuất</h2>
            <button class="btn btn-dark-blue" onclick="openCreateModal()">+ Tạo lệnh sản xuất</button>
        </div>

        <div class="card">
            <div class="card-body" style="padding: 16px 24px;">
                <div class="filter-row">
                    <input type="text" id="searchInput" class="form-input" placeholder="Tìm mã lệnh, SP..." style="width: 250px;">
                    <select id="statusFilter" class="form-input" style="width: 180px;">
                        <option value="">Tất cả trạng thái</option>
                        <option value="Chờ duyệt">Chờ duyệt Admin</option>
                        <option value="Chờ thực hiện">Chờ thực hiện</option>
                        <option value="Đang thực hiện">Đang thực hiện</option>
                        <option value="Hoàn thành">Hoàn thành</option>
                        <option value="Hủy">Hủy</option>
                    </select>
                </div>

                <div class="table-responsive">
                    <table class="table" id="orderTable">
                        <thead>
                            <tr>
                                <th>Mã Lệnh</th>
                                <th>Mã SP</th>
                                <th>Tên sản phẩm</th>
                                <th>Số lượng</th>
                                <th>Bắt đầu</th>
                                <th>Hoàn thành</th>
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

    <!-- Modal Tạo Lệnh -->
    <div class="modal-overlay" id="createModal">
        <div class="modal-content" style="max-height: 90vh; display: flex; flex-direction: column;">
            <div class="modal-header" style="flex-shrink: 0;">
                <h3 class="card-title">Tạo Lệnh Sản Xuất</h3>
                <button type="button" class="close-btn" onclick="closeCreateModal()">&times;</button>
            </div>
            <form id="createForm" onsubmit="saveOrder(event)" style="display: flex; flex-direction: column; overflow: hidden; flex: 1;">
                <div class="modal-body" style="overflow-y: auto; flex: 1;">
                    <div class="form-group" style="margin-bottom: 20px; font-size: 15px;">
                        <span style="font-weight: 600; color: var(--text-main);">Mã lệnh sản xuất: </span>
                        <span id="text_ma_lenh" style="font-weight: bold; color: var(--color-secondary);">Đang cấp mã...</span>
                        <input type="hidden" id="fm_ma_lenh">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kế hoạch đã duyệt *</label>
                        <select id="fm_ma_ke_hoach" class="form-input" required onchange="handlePlanChange()">
                            <option value="">-- Chọn kế hoạch --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sản phẩm cần sản xuất *</label>
                        <select id="fm_ma_sp" class="form-input" required onchange="handleProductChange()">
                            <option value="">-- Chọn sản phẩm --</option>
                        </select>
                    </div>
                    <div style="display: flex; gap: 16px;">
                        <div class="form-group" style="flex: 1;">
                            <label class="form-label">Mã BOM áp dụng</label>
                            <input type="text" id="fm_ma_bom" class="form-input" readonly style="background: #f1f5f9;">
                        </div>
                        <div class="form-group" style="flex: 1;">
                            <label class="form-label">Số lượng mục tiêu</label>
                            <input type="number" id="fm_so_luong" class="form-input" required min="0.001" step="0.001">
                        </div>
                    </div>
                    <div style="display: flex; gap: 16px;">
                        <div class="form-group" style="flex: 1;">
                            <label class="form-label">Ngày bắt đầu *</label>
                            <input type="date" id="fm_ngay_bd" class="form-input" required>
                        </div>
                        <div class="form-group" style="flex: 1;">
                            <label class="form-label">Hạn hoàn thành *</label>
                            <input type="date" id="fm_ngay_kt" class="form-input" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="flex-shrink: 0; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #e2e8f0; padding: 14px 24px; background: #fff;">
                    <button type="button" class="btn btn-white" onclick="closeCreateModal()">Hủy</button>
                    <button type="submit" class="btn btn-dark-blue">Lưu &amp; Gửi duyệt</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Chi tiết Lệnh -->
    <div class="modal-overlay" id="detailModal">
        <div class="modal-content large">
            <div class="modal-header">
                <h3 class="card-title" id="detailModalTitle">Chi tiết Lệnh</h3>
                <button type="button" class="close-btn" onclick="closeDetailModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="detail-group">
                    <h4>Thông tin lệnh sản xuất</h4>
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="label">Mã Lệnh</div>
                            <div class="value" id="v_ma_lenh"></div>
                        </div>
                        <div class="info-item">
                            <div class="label">Sản phẩm</div>
                            <div class="value" id="v_san_pham"></div>
                        </div>
                        <div class="info-item">
                            <div class="label">Số lượng SX</div>
                            <div class="value" id="v_so_luong"></div>
                        </div>
                        <div class="info-item">
                            <div class="label">Mã BOM</div>
                            <div class="value" id="v_ma_bom"></div>
                        </div>
                        <div class="info-item">
                            <div class="label">Từ Kế hoạch</div>
                            <div class="value" id="v_ma_kh"></div>
                        </div>
                        <div class="info-item">
                            <div class="label">Trạng thái</div>
                            <div class="value" id="v_trang_thai"></div>
                        </div>
                        <div class="info-item" id="rejectionReasonField" style="display: none;">
                            <div class="label">Lý do từ chối</div>
                            <div class="value" id="v_ly_do_tu_choi"></div>
                        </div>
                    </div>
                </div>
                <div class="detail-group">
                    <h4>Danh sách vật tư dự kiến cấp</h4>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Mã VT</th>
                                <th>Tên vật tư</th>
                                <th>ĐVT</th>
                                <th style="text-align: right;">Cần cấp</th>
                            </tr>
                        </thead>
                        <tbody id="v_materials"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" onclick="closeDetailModal()">Đóng</button>
            </div>
        </div>
    </div>

    <script src="../assets/js/lenhsx.js"></script>
    <script src="../assets/js/pagination.js"></script>
</body>

</html>