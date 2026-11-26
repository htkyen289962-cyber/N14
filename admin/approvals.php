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
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
</head>
<body>
    <?php include '../includes/header.php'; ?>
            <main class="dashboard admin-dashboard">
                <div class="flash-message error" id="loadError" role="alert" hidden></div>
                <div class="flash-message success" id="loadNotice" role="status" hidden></div>
                <section class="admin-page-heading">
                    <div>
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
                            <label class="table-search">
                                <span aria-hidden="true">⌕</span>
                                <input id="approvalSearch" type="search" placeholder="Tìm mã hoặc nội dung..." aria-label="Tìm trong yêu cầu phê duyệt">
                            </label>
                        </div>
                    </div>
                    <div class="approval-groups">
                        <section class="approval-group" aria-labelledby="requestGroupTitle">
                            <div class="approval-group-heading">
                                <h2 id="requestGroupTitle">Yêu cầu sản xuất</h2>
                                <span class="approval-group-count" id="approvalCount-requests">0</span>
                            </div>
                            <div class="approval-list approval-page-list approval-group-list" id="approvalList-requests"></div>
                            <div class="empty-state approval-group-empty" id="approvalEmpty-requests">Đang tải yêu cầu...</div>
                        </section>
                        <section class="approval-group" aria-labelledby="warehouseGroupTitle">
                            <div class="approval-group-heading">
                                <h2 id="warehouseGroupTitle">Phiếu nhập / xuất kho</h2>
                                <span class="approval-group-count" id="approvalCount-warehouse">0</span>
                            </div>
                            <div class="approval-list approval-page-list approval-group-list" id="approvalList-warehouse"></div>
                            <div class="empty-state approval-group-empty" id="approvalEmpty-warehouse">Đang tải phiếu kho...</div>
                        </section>
                        <section class="approval-group" aria-labelledby="bomGroupTitle">
                            <div class="approval-group-heading">
                                <h2 id="bomGroupTitle">Định mức BOM</h2>
                                <span class="approval-group-count" id="approvalCount-bom">0</span>
                            </div>
                            <div class="approval-list approval-page-list approval-group-list" id="approvalList-bom"></div>
                            <div class="empty-state approval-group-empty" id="approvalEmpty-bom">Đang tải BOM...</div>
                        </section>
                        <section class="approval-group" aria-labelledby="planGroupTitle">
                            <div class="approval-group-heading">
                                <h2 id="planGroupTitle">Kế hoạch sản xuất</h2>
                                <span class="approval-group-count" id="approvalCount-plans">0</span>
                            </div>
                            <div class="approval-list approval-page-list approval-group-list" id="approvalList-plans"></div>
                            <div class="empty-state approval-group-empty" id="approvalEmpty-plans">Đang tải kế hoạch...</div>
                        </section>
                        <section class="approval-group" aria-labelledby="orderGroupTitle">
                            <div class="approval-group-heading">
                                <h2 id="orderGroupTitle">Lệnh sản xuất</h2>
                                <span class="approval-group-count" id="approvalCount-orders">0</span>
                            </div>
                            <div class="approval-list approval-page-list approval-group-list" id="approvalList-orders"></div>
                            <div class="empty-state approval-group-empty" id="approvalEmpty-orders">Đang tải lệnh...</div>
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
    <script src="../assets/js/admin-approvals.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin-approvals.js') ?>"></script>
</body>
</html>
