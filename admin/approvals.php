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
    <title>Phê duyệt nghiệp vụ | MFGFlow</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
</head>
<body>
    <div class="app-shell">
        <?php include 'sidebar.php'; ?>
        <div class="workspace">
            <?php include 'topbar.php'; ?>
            <main class="dashboard admin-dashboard">
                <div class="flash-message error" id="loadError" role="alert" hidden></div>
                <div class="flash-message success" id="loadNotice" role="status" hidden></div>
                <section class="admin-page-heading">
                    <div>
                        <span class="eyebrow"><span>ĐIỀU HÀNH · PHÊ DUYỆT</span></span>
                        <h1>Hàng đợi phê duyệt</h1>
                        <p>Xử lý kế hoạch/BOM, yêu cầu sản xuất, lệnh sản xuất và phiếu nhập xuất kho.</p>
                    </div>
                    <button class="button button-outline" id="refreshApprovals" type="button">Làm mới</button>
                </section>

                <section class="panel approvals-page-panel">
                    <div class="approval-page-toolbar">
                        <div>
                            <strong id="pendingTotal">—</strong>
                            <span> yêu cầu đang chờ xử lý</span>
                        </div>
                        <div class="approval-filters">
                            <label class="sr-only" for="approvalType">Lọc theo loại</label>
                            <select id="approvalType">
                                <option value="">Tất cả loại phiếu</option>
                                <option value="bom">Định mức BOM</option>
                                <option value="request">Kế hoạch sản xuất</option>
                                <option value="order">Lệnh sản xuất</option>
                                <option value="receipt">Phiếu nhập kho</option>
                                <option value="issue">Phiếu xuất kho</option>
                            </select>
                            <label class="table-search">
                                <span aria-hidden="true">⌕</span>
                                <input id="approvalSearch" type="search" placeholder="Tìm mã hoặc nội dung..." aria-label="Tìm trong yêu cầu phê duyệt">
                            </label>
                        </div>
                    </div>
                    <div class="approval-list approval-page-list" id="approvalList">
                        <div class="empty-state">Đang tải yêu cầu...</div>
                    </div>
                    <div class="empty-state" id="emptyApprovals" hidden>Không có yêu cầu nào phù hợp.</div>
                </section>
            </main>
        </div>
    </div>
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
    <script src="../assets/js/admin-approvals.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin-approvals.js') ?>"></script>
</body>
</html>
