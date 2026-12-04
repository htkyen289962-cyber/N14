<?php
require_once 'require_admin.php';
$activeAdminPage = 'approvals';
$adminPageTitle = 'Phê duyệt';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phê duyệt nghiệp vụ</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
    <link rel="stylesheet" href="../assets/css/rejection-dialog.css?v=<?= filemtime(__DIR__ . '/../assets/css/rejection-dialog.css') ?>">
</head>
<body>
    <?php include '../includes/header.php'; ?>
            <main class="dashboard admin-dashboard">
                <div class="flash-message error" id="loadError" role="alert" hidden></div>
                <div class="flash-message success" id="loadNotice" role="status" hidden></div>
                <section class="admin-page-heading">
                    <div>
                        <h1>Phê duyệt</h1>
                    </div>
                    <button class="button button-outline" id="refreshApprovals" type="button">Làm mới</button>
                </section>

                <section class="panel approvals-page-panel">
                    <div class="approval-groups">
                        <section class="approval-group" aria-labelledby="pendingApprovalsTitle">
                            <div class="approval-group-heading">
                                <h2 id="pendingApprovalsTitle">Yêu cầu phê duyệt cần xử lý</h2>
                                <span class="approval-group-count" id="approvalCount-pending">0</span>
                            </div>
                            <div class="approval-group-filters">
                                <label class="table-search">
                                    <span aria-hidden="true">⌕</span>
                                    <input id="approvalSearchPending" type="search" placeholder="Tìm kiếm..." aria-label="Tìm yêu cầu cần phê duyệt">
                                </label>
                                <div class="approval-filter-row approval-filter-row-pending">
                                    <label class="sr-only" for="approvalTypePending">Loại hình tài liệu</label>
                                    <select id="approvalTypePending" aria-label="Lọc theo loại tài liệu">
                                        <option value="">Tất cả loại tài liệu</option>
                                        <option value="bom">Định mức BOM</option>
                                        <option value="order">Lệnh sản xuất</option>
                                        <option value="receipt">Phiếu nhập kho</option>
                                        <option value="issue">Phiếu xuất kho</option>
                                    </select>
                                    <label class="sr-only" for="approvalDatePending">Ngày lập</label>
                                    <input id="approvalDatePending" type="date" aria-label="Lọc theo ngày lập">
                                </div>
                            </div>
                            <div class="approval-list approval-page-list approval-group-list" id="approvalList-pending"></div>
                            <div class="empty-state approval-group-empty" id="approvalEmpty-pending">Đang tải yêu cầu...</div>
                        </section>

                        <section class="approval-group" aria-labelledby="approvalHistoryTitle">
                            <div class="approval-group-heading">
                                <h2 id="approvalHistoryTitle">Lịch sử phê duyệt</h2>
                                <span class="approval-group-count" id="approvalCount-history">0</span>
                            </div>
                            <div class="approval-group-filters">
                                <label class="table-search">
                                    <span aria-hidden="true">⌕</span>
                                    <input id="approvalSearchHistory" type="search" placeholder="Tìm kiếm..." aria-label="Tìm trong lịch sử phê duyệt">
                                </label>
                                <div class="approval-filter-row">
                                    <label class="sr-only" for="approvalTypeHistory">Loại hình tài liệu</label>
                                    <select id="approvalTypeHistory" aria-label="Lọc theo loại tài liệu">
                                        <option value="">Tất cả loại tài liệu</option>
                                        <option value="request">Yêu cầu sản xuất</option>
                                        <option value="plan">Kế hoạch sản xuất</option>
                                        <option value="bom">Định mức BOM</option>
                                        <option value="order">Lệnh sản xuất</option>
                                        <option value="receipt">Phiếu nhập kho</option>
                                        <option value="issue">Phiếu xuất kho</option>
                                    </select>
                                    <label class="sr-only" for="approvalStatusHistory">Trạng thái</label>
                                    <select id="approvalStatusHistory" aria-label="Lọc theo trạng thái">
                                        <option value="">Tất cả trạng thái</option>
                                        <option value="approved">Đã duyệt</option>
                                        <option value="rejected">Từ chối</option>
                                    </select>
                                    <label class="sr-only" for="approvalDateHistory">Ngày</label>
                                    <input id="approvalDateHistory" type="date" aria-label="Lọc theo ngày">
                                </div>
                            </div>
                            <div class="approval-list approval-page-list approval-group-list" id="approvalList-history"></div>
                            <div class="empty-state approval-group-empty" id="approvalEmpty-history">Đang tải lịch sử...</div>
                        </section>
                    </div>
                </section>
            </main>
    <dialog class="user-modal record-detail-modal" id="approvalDetailModal" aria-labelledby="approvalDetailTitle">
        <form method="dialog" class="modal-dismiss"><button type="submit" aria-label="Đóng">×</button></form>
        <div class="modal-heading">
            <span class="modal-icon">i</span>
            <div><h2 id="approvalDetailTitle">Chi tiết hồ sơ</h2><p id="approvalDetailSubtitle">Kiểm tra thông tin trước khi xử lý.</p></div>
        </div>
        <div class="record-detail-fields" id="approvalDetailFields"></div>
        <section class="record-detail-items-section">
            <h3>Danh sách chi tiết</h3>
            <div class="table-scroll">
                <table class="accounts-table record-items-table">
                    <thead><tr><th>MÃ</th><th>MẶT HÀNG</th><th>SỐ LƯỢNG</th><th>ĐƠN VỊ</th><th>GHI CHÚ</th></tr></thead>
                    <tbody id="approvalDetailItems"></tbody>
                </table>
            </div>
            <p class="record-no-items" id="approvalNoItems" hidden>Hồ sơ không có các dòng hàng chi tiết.</p>
        </section>
        <div class="modal-actions record-detail-actions">
            <span class="record-readonly-note" id="approvalReadOnlyNote" hidden>Hồ sơ này đã được xử lý.</span>
            <button class="button button-outline" type="button" id="rejectApproval" hidden>Từ chối</button>
            <button class="button button-primary" type="button" id="approveApproval" hidden>Phê duyệt</button>
            <button class="button button-outline" type="button" id="closeApprovalDetail">Đóng</button>
        </div>
    </dialog>
    <script src="../assets/js/rejection-dialog.js?v=<?= filemtime(__DIR__ . '/../assets/js/rejection-dialog.js') ?>"></script>
    <script src="../assets/js/admin-approvals.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin-approvals.js') ?>"></script>
</body>
</html>