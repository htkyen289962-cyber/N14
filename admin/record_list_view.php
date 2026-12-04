<?php
require_once 'require_admin.php';
$adminPageTitle = $recordPageTitle;
$tableColumns = $recordColumns;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($recordPageTitle, ENT_QUOTES, 'UTF-8') ?> | MFGFlow</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
    <link rel="stylesheet" href="../assets/css/rejection-dialog.css?v=<?= filemtime(__DIR__ . '/../assets/css/rejection-dialog.css') ?>">
</head>
<body>
    <?php include '../includes/header.php'; ?>
            <main class="dashboard admin-dashboard record-dashboard" data-resource="<?= htmlspecialchars($recordResource, ENT_QUOTES, 'UTF-8') ?>">
                <div class="flash-message error" id="recordError" role="alert" hidden></div>
                <div class="flash-message success" id="recordNotice" role="status" hidden></div>
                <section class="admin-page-heading">
                    <div>
                        <h1><?= htmlspecialchars($recordPageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                    </div>
                    <div class="admin-heading-actions">
                        <?php if ($recordResource === 'inventory'): ?>
                            <span class="connection-badge">Chỉ xem · Không chỉnh sửa</span>
                        <?php endif; ?>
                        <?php if ($recordResource === 'requests'): ?>
                            <button class="button button-primary" id="openRequestForm" type="button">+ Tạo yêu cầu sản xuất</button>
                        <?php endif; ?>
                        <button class="button button-outline" id="refreshRecords" type="button">Làm mới</button>
                    </div>
                </section>

                <section class="panel records-panel">
                    <div class="records-toolbar">
                        <div class="records-result-count"><strong id="recordTotal">—</strong><span> bản ghi</span></div>
                        <div class="records-filters">
                            <?php if ($recordResource !== 'inventory'): ?>
                                <label class="record-filter-label" for="recordMonth">Tháng
                                    <input id="recordMonth" type="month" aria-label="Lọc theo tháng">
                                </label>
                                <label class="sr-only" for="recordStatus">Trạng thái</label>
                                <select id="recordStatus" aria-label="Lọc theo trạng thái">
                                    <option value="">Tất cả trạng thái</option>
                                    <?php foreach ($recordStatuses as $value => $label): ?>
                                        <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <label class="sr-only" for="recordWarehouse">Kho</label>
                                <select id="recordWarehouse" aria-label="Lọc theo kho">
                                    <option value="">Tất cả kho</option>
                                </select>
                            <?php endif; ?>
                            <label class="table-search">
                                <span aria-hidden="true">⌕</span>
                                <input id="recordSearch" type="search" placeholder="<?= $recordResource === 'inventory' ? 'Tìm tên, mã mặt hàng hoặc kho...' : ($recordResource === 'requests' ? 'Tìm mã yêu cầu, mục đích hoặc người lập...' : 'Tìm mã, sản phẩm hoặc người lập...') ?>" aria-label="Tìm kiếm">
                            </label>
                        </div>
                    </div>
                    <div class="table-scroll">
                        <table class="accounts-table records-table">
                            <thead><tr>
                                <?php foreach ($tableColumns as $column): ?>
                                    <th><?= htmlspecialchars($column, ENT_QUOTES, 'UTF-8') ?></th>
                                <?php endforeach; ?>
                                <th class="action-column">THAO TÁC</th>
                            </tr></thead>
                            <tbody id="recordRows">
                                <tr><td colspan="<?= count($tableColumns) + 1 ?>">Đang tải dữ liệu...</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="records-footer">
                        <span id="recordRange">Đang tải...</span>
                        <nav class="pagination" id="recordPagination" aria-label="Phân trang dữ liệu"></nav>
                    </div>
                </section>
            </main>

    <dialog class="user-modal record-detail-modal" id="recordDetailModal" aria-labelledby="recordDetailTitle">
        <form method="dialog" class="modal-dismiss"><button type="submit" aria-label="Đóng">×</button></form>
        <div class="modal-heading">
            <span class="modal-icon">i</span>
            <div><h2 id="recordDetailTitle">Chi tiết</h2><p id="recordDetailSubtitle">Thông tin hồ sơ sản xuất.</p></div>
        </div>
        <div class="record-detail-fields" id="recordDetailFields"></div>
        <section class="record-detail-items-section">
            <h3 id="recordItemsTitle">Danh sách chi tiết</h3>
            <div class="table-scroll">
                <table class="accounts-table record-items-table">
                    <thead><tr><th>MÃ</th><th>MẶT HÀNG</th><th>SỐ LƯỢNG</th><th>ĐƠN VỊ</th><th>GHI CHÚ</th></tr></thead>
                    <tbody id="recordDetailItems"></tbody>
                </table>
            </div>
            <p class="record-no-items" id="recordNoItems" hidden>Không có dòng chi tiết.</p>
        </section>
        <div class="modal-actions record-detail-actions">
            <span class="record-readonly-note" id="recordReadonlyNote" hidden>Admin chỉ có quyền xem dữ liệu này.</span>
            <button class="button button-outline" type="button" id="rejectRecord" hidden>Từ chối</button>
            <button class="button button-primary" type="button" id="approveRecord" hidden>Phê duyệt</button>
            <button class="button button-outline" type="button" id="closeRecordDetail">Đóng</button>
        </div>
    </dialog>

    <?php if ($recordResource === 'requests'): ?>
    <dialog class="user-modal" id="requestModal" aria-labelledby="requestModalTitle">
        <form method="dialog" class="modal-dismiss"><button type="submit" aria-label="Đóng">×</button></form>
        <div class="modal-heading">
            <span class="modal-icon">+</span>
            <div><h2 id="requestModalTitle">Tạo yêu cầu sản xuất</h2></div>
        </div>
        <form class="user-form" id="requestForm">
            <label>Mục đích<textarea id="requestPurpose" name="purpose" maxlength="500" required placeholder="Ví dụ: Sản xuất bàn làm việc đợt 2"></textarea></label>
            <label>Ngày cần hoàn thành<input id="requestDueDate" name="due_date" type="date" required></label>
            <label>Sản phẩm<select id="requestProduct" name="product_id" required></select></label>
            <button class="button button-outline" id="openProductForm" type="button">+ Thêm sản phẩm</button>
            <label>Số lượng<input id="requestQuantity" name="quantity" type="number" min="0.001" step="0.001" required></label>
            <label>Ghi chú sản phẩm<textarea id="requestItemNote" name="item_note" maxlength="500"></textarea></label>
            <div class="modal-actions">
                <button class="button button-outline" type="button" id="cancelRequestForm">Hủy</button>
                <button class="button button-primary" type="submit" id="saveRequest">Gửi yêu cầu</button>
            </div>
        </form>
    </dialog>
    <dialog class="user-modal" id="newProductModal" aria-labelledby="newProductTitle">
        <form method="dialog" class="modal-dismiss"><button type="submit" aria-label="Đóng">×</button></form>
        <div class="modal-heading">
            <span class="modal-icon">+</span>
            <div><h2 id="newProductTitle">Thêm sản phẩm</h2></div>
        </div>
        <form class="user-form" id="newProductForm">
            <label>Tên sản phẩm<input id="newProductName" name="product_name" maxlength="150" required></label>
            <label>Đơn vị tính<input id="newProductUnit" name="unit" maxlength="30" required placeholder="Ví dụ: cái"></label>
            <label>Loại sản phẩm<select id="newProductCategory" name="category_id" required></select></label>
            <button class="button button-outline" id="openCategoryForm" type="button">+ Thêm loại sản phẩm</button>
            <div class="modal-actions">
                <button class="button button-outline" type="button" id="cancelNewProduct">Hủy</button>
                <button class="button button-primary" type="submit" id="saveNewProduct">Lưu sản phẩm</button>
            </div>
        </form>
    </dialog>
    <dialog class="user-modal" id="newCategoryModal" aria-labelledby="newCategoryTitle">
        <form method="dialog" class="modal-dismiss"><button type="submit" aria-label="Đóng">×</button></form>
        <div class="modal-heading">
            <span class="modal-icon">+</span>
            <div><h2 id="newCategoryTitle">Thêm loại sản phẩm</h2></div>
        </div>
        <form class="user-form" id="newCategoryForm">
            <label>Tên loại sản phẩm<input id="newCategoryName" name="category_name" maxlength="100" required placeholder="Ví dụ: Sofa"></label>
            <div class="modal-actions">
                <button class="button button-outline" type="button" id="cancelNewCategory">Hủy</button>
                <button class="button button-primary" type="submit" id="saveNewCategory">Lưu loại sản phẩm</button>
            </div>
        </form>
    </dialog>
    <?php endif; ?>

    <div class="toast" id="recordToast" role="status" aria-live="polite"></div>
    <script src="../assets/js/rejection-dialog.js?v=<?= filemtime(__DIR__ . '/../assets/js/rejection-dialog.js') ?>"></script>
    <script src="../assets/js/admin-records.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin-records.js') ?>"></script>
</body>
</html>
