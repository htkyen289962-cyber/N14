<?php
session_start();
$activePage = 'kho';
$pageTitle = 'Phiếu xuất kho';
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phiếu xuất kho - MFGFlow</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/kho.css">
    <link rel="stylesheet" href="../assets/css/pagination.css">
</head>

<body>
    <div class="app-shell">
        <?php
        if (file_exists(__DIR__ . '/../includes/header.php')) {
            include __DIR__ . '/../includes/header.php';
        }
        ?>

        <main class="workspace">
            <div class="page-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2 class="card-title">Phiếu xuất kho</h2>
                    <button class="btn btn-dark-blue" onclick="openModalCreateXuat()">+ Lập phiếu xuất</button>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="filter-row">
                            <input type="text" id="searchInput" class="form-input" style="flex: 2;" placeholder="Tìm mã phiếu (PX...), mã lệnh (LSX...), lý do xuất...">
                            <select id="loaiFilter" class="form-input" style="flex: 1;">
                                <option value="">Tất cả loại xuất</option>
                                <option value="Xuat san xuat">Xuất sản xuất</option>
                                <option value="Xuat ban giao">Xuất bàn giao</option>
                            </select>
                            <select id="statusFilter" class="form-input" style="flex: 1;">
                                <option value="">Tất cả trạng thái</option>
                                <option value="Đã duyệt">Đã duyệt</option>
                                <option value="Chờ duyệt">Chờ duyệt</option>
                                <option value="Từ chối">Từ chối</option>
                            </select>
                        </div>

                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>MÃ PHIẾU</th>
                                        <th>MÃ LỆNH</th>
                                        <th>LOẠI XUẤT</th>
                                        <th>KHO XUẤT</th>
                                        <th>NGƯỜI LẬP</th>
                                        <th>NGƯỜI DUYỆT</th>
                                        <th>NGÀY LẬP</th>
                                        <th>TRẠNG THÁI</th>
                                        <th>THAO TÁC</th>
                                    </tr>
                                </thead>
                                <tbody id="phieuXuatBody">
                                    <tr>
                                        <td colspan="9" style="text-align:center;">Đang tải dữ liệu...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Lập Phiếu Xuất -->
    <div class="modal-overlay" id="modalCreateXuat">
        <div class="modal-content large">
            <div class="modal-header">
                <h3 class="card-title">Lập phiếu xuất kho</h3>
                <button type="button" class="close-btn" onclick="closeModal('modalCreateXuat')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formCreateXuat">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div class="form-group">
                            <label class="form-label">Kho xuất *</label>
                            <select id="inputMaKho" class="form-input" required></select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Mã lệnh sản xuất</label>
                            <select id="inputMaLenh" class="form-input"></select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Loại xuất *</label>
                            <select id="inputLoaiXuat" class="form-input" required>
                                <option value="Xuat san xuat">Xuất sản xuất</option>
                                <option value="Xuat ban giao">Xuất bàn giao</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ngày lập *</label>
                            <input type="datetime-local" id="inputNgayLap" class="form-input" required>
                        </div>
                        <div class="form-group" style="grid-column: 1 / -1;">
                            <label class="form-label">Lý do xuất</label>
                            <input type="text" id="inputLyDoXuat" class="form-input" placeholder="Nhập lý do xuất kho...">
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin: 16px 0 8px;">
                        <label class="form-label" style="margin: 0;">Danh sách mặt hàng xuất kho</label>
                        <button type="button" class="btn btn-white" onclick="addRowItemXuat()">+ Thêm dòng</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Vật tư / Thành phẩm</th>
                                    <th style="width: 130px;">Số lượng</th>
                                    <th>Ghi chú</th>
                                    <th style="width: 80px; text-align: center;">Xóa</th>
                                </tr>
                            </thead>
                            <tbody id="createItemsBody"></tbody>
                        </table>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" onclick="closeModal('modalCreateXuat')">Hủy</button>
                <button type="button" class="btn btn-dark-blue" onclick="submitCreateXuat()">Lưu phiếu xuất</button>
            </div>
        </div>
    </div>

    <!-- Modal Chi Tiết Phiếu Xuất -->
    <div class="modal-overlay" id="modalDetailXuat">
        <div class="modal-content large">
            <div class="modal-header">
                <h3 class="card-title" id="detailTitleXuat">Chi tiết phiếu xuất</h3>
                <button type="button" class="close-btn" onclick="closeModal('modalDetailXuat')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="info-grid" id="detailInfoXuat" style="margin-bottom: 20px;"></div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width: 60px;">STT</th>
                                <th>Mã hàng</th>
                                <th>Tên vật tư / sản phẩm</th>
                                <th>Số lượng</th>
                                <th>Ghi chú</th>
                            </tr>
                        </thead>
                        <tbody id="detailItemsXuat"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <div id="detailActionBtnsXuat" style="display: flex; gap: 12px;"></div>
                <button type="button" class="btn btn-white" onclick="closeModal('modalDetailXuat')">Đóng</button>
            </div>
        </div>
    </div>

    <script src="../assets/js/pagination.js"></script>
    <script src="../assets/js/phieuxuat.js?v=<?= filemtime(__DIR__ . '/../assets/js/phieuxuat.js') ?>"></script>
</body>

</html>