<?php
require_once 'require_admin.php';
$activeAdminPage = 'labor';
$adminPageTitle = 'Phân công lao động';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phân công lao động | MFGFlow</title>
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
                        <h1 style="font-size: 24px; font-weight: 700; color: #333;">Phân công lao động</h1>
                    </div>
                    <div class="admin-heading-actions">
                        <button class="button button-outline" id="refreshAssignments" type="button">Làm mới</button>
                        <button class="button button-primary" id="openAssignmentForm" type="button">+ Phân công</button>
                    </div>
                </section>

                <section class="summary-grid admin-summary-grid" aria-label="Thống kê nhân sự sản xuất">
                    <article class="summary-card">
                        <span class="summary-icon">NV</span>
                        <div><span style="font-size: 18px; font-weight: 600;">Tổng nhân viên sản xuất</span><strong id="totalWorkers">—</strong><small>Tài khoản đang hoạt động</small></div>
                    </article>
                    <article class="summary-card">
                        <span class="summary-icon">CA</span>
                        <div><span style="font-size: 18px; font-weight: 600;">Đang làm việc</span><strong id="workingNow">—</strong><small>Đang có ca mở hôm nay</small></div>
                    </article>
                    <article class="summary-card summary-card-attention">
                        <span class="summary-icon">!</span>
                        <div><span style="font-size: 18px; font-weight: 600;">Chưa vào ca</span><strong id="notClockedIn">—</strong><small>Chưa chấm công hôm nay</small></div>
                    </article>
                    <article class="summary-card">
                        <span class="summary-icon">LS</span>
                        <div><span style="font-size: 18px; font-weight: 600;">Phân công đang thực hiện</span><strong id="activeAssignments">—</strong><small>Lệnh đã giao cho nhân viên</small></div>
                    </article>
                </section>

                <section class="panel labor-panel">
                    <div class="panel-heading labor-heading">
                        <div>
                            <h2 style="font-size: 18px; font-weight: 600;">Danh sách phân công</h2>
                            <p id="assignmentCount">Đang tải dữ liệu phân công...</p>
                        </div>
                        <label class="table-search">
                            <span aria-hidden="true">⌕</span>
                            <input id="assignmentSearch" type="search" placeholder="Tìm nhân viên, lệnh, công việc..." aria-label="Tìm kiếm phân công">
                        </label>
                    </div>
                    <div class="table-scroll">
                        <table class="accounts-table labor-table">
                            <thead>
                                <tr>
                                    <th>NHÂN VIÊN</th>
                                    <th>BỘ PHẬN</th>
                                    <th>CÔNG VIỆC / LỆNH</th>
                                    <th>CA LÀM VIỆC</th>
                                    <th>TRẠNG THÁI</th>
                                    <th class="action-column">THAO TÁC</th>
                                </tr>
                            </thead>
                            <tbody id="assignmentRows">
                                <tr><td colspan="6">Đang tải danh sách phân công...</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <nav class="pagination labor-pagination" id="assignmentPagination" aria-label="Phân trang phân công"></nav>
                </section>
            </main>

    <dialog class="user-modal" id="laborModal" aria-labelledby="laborModalTitle">
        <form method="dialog" class="modal-dismiss"><button type="submit" aria-label="Đóng">×</button></form>
        <div class="modal-heading">
            <span class="modal-icon">+</span>
            <div><h2 id="laborModalTitle">Tạo phân công</h2><p>Chọn nhân viên, lệnh và ca làm việc.</p></div>
        </div>
        <form class="user-form" id="laborForm">
            <label>Nhân viên sản xuất<select id="assignmentWorker" name="worker_id" required></select></label>
            <label>Lệnh sản xuất<select id="assignmentOrder" name="order_id" required></select></label>
            <label>Bộ phận<input id="assignmentDepartment" name="department" type="text" maxlength="100" required value="Sản xuất"></label>
            <label>Công việc<input id="assignmentJob" name="job" type="text" maxlength="150" required placeholder="Ví dụ: Vận hành máy"></label>
            <label>Ca làm việc
                <select id="assignmentShift" name="shift" required>
                    <option value="SANG">Ca sáng</option>
                    <option value="CHIEU">Ca chiều</option>
                    <option value="DEM">Ca đêm</option>
                </select>
            </label>
            <div class="modal-actions">
                <button class="button button-outline" type="button" id="cancelLaborForm">Hủy</button>
                <button class="button button-primary" type="submit" id="saveAssignment">Lưu phân công</button>
            </div>
        </form>
    </dialog>

    <dialog class="user-modal labor-details-modal" id="assignmentDetailsModal" aria-labelledby="assignmentDetailsTitle">
        <form method="dialog" class="modal-dismiss"><button type="submit" aria-label="Đóng">×</button></form>
        <div class="modal-heading">
            <span class="modal-icon">i</span>
            <div><h2 id="assignmentDetailsTitle">Chi tiết phân công</h2><p>Thông tin nhân viên và lệnh sản xuất.</p></div>
        </div>
        <div class="labor-details" id="assignmentDetails"></div>
        <div class="modal-actions">
            <button class="button button-outline" type="button" id="closeAssignmentDetails">Đóng</button>
        </div>
    </dialog>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script src="../assets/js/admin-labor.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin-labor.js') ?>"></script>
</body>
</html>
