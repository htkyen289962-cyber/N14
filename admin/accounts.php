<?php
require_once 'require_admin.php';
$activeAdminPage = 'accounts';
$adminPageTitle = 'Tài khoản & phân quyền';
$adminShowSearch = true;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tài khoản &amp; phân quyền | MFGFlow</title>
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
                        <span class="eyebrow"><span>QUẢN TRỊ · NGƯỜI DÙNG</span></span>
                        <h1>Tài khoản &amp; phân quyền</h1>
                        <p>Tạo tài khoản, gán vai trò và thiết lập quyền truy cập theo chức năng.</p>
                    </div>
                    <button class="button button-primary" type="button" data-open-modal>+ Tạo tài khoản</button>
                </section>

                <section class="summary-grid admin-summary-grid" aria-label="Thống kê tài khoản">
                    <article class="summary-card">
                        <span class="summary-icon">ND</span>
                        <div><span>Tài khoản hoạt động</span><strong id="activeUserCount">—</strong><small>Được phép truy cập</small></div>
                    </article>
                    <article class="summary-card">
                        <span class="summary-icon">TK</span>
                        <div><span>Tổng tài khoản</span><strong id="totalUserCount">—</strong><small>Tất cả trạng thái</small></div>
                    </article>
                </section>

                <section class="panel accounts-panel" id="accounts">
                    <div class="panel-heading accounts-heading">
                        <div>
                            <h2>Danh sách tài khoản</h2>
                            <p>Thay đổi vai trò hoặc trạng thái, sau đó lưu từng tài khoản.</p>
                        </div>
                        <button class="button button-primary button-small" type="button" data-open-modal>+ Thêm người dùng</button>
                    </div>
                    <div class="table-toolbar">
                        <span id="tableCount">Đang tải tài khoản...</span>
                        <label class="table-search">
                            <span aria-hidden="true">⌕</span>
                            <input type="search" id="accountSearch" placeholder="Lọc tài khoản..." aria-label="Lọc danh sách tài khoản">
                        </label>
                    </div>
                    <div class="table-scroll">
                        <table class="accounts-table">
                            <thead>
                                <tr>
                                    <th class="person-column">MÃ NHÂN VIÊN / HỌ TÊN</th>
                                    <th>TÊN ĐĂNG NHẬP</th>
                                    <th>VAI TRÒ</th>
                                    <th>TRẠNG THÁI</th>
                                    <th class="action-column">THAO TÁC</th>
                                </tr>
                            </thead>
                            <tbody id="accountRows">
                                <tr id="loadingRow"><td colspan="5">Đang tải tài khoản...</td></tr>
                                <tr class="no-results" id="noResults" hidden><td colspan="5">Không tìm thấy tài khoản phù hợp.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="table-footer">
                        <span id="tableFooter">—</span>
                        <div class="pagination">
                            <button type="button" id="previousPage" disabled>Trước</button>
                            <span id="pageLabel" aria-live="polite">Trang 1 / 1</span>
                            <button type="button" id="nextPage" disabled>Tiếp</button>
                        </div>
                    </div>
                </section>

                <section class="panel permissions-panel" id="permissions">
                    <div class="panel-heading">
                        <div>
                            <h2>Ma trận quyền CRUD</h2>
                            <p>Quyền tạo, xem, sửa và xóa áp dụng cho toàn bộ tài khoản của vai trò được chọn.</p>
                        </div>
                        <label class="permission-role">Vai trò
                            <select id="permissionRole" aria-label="Chọn vai trò để phân quyền"></select>
                        </label>
                    </div>
                    <div class="table-scroll">
                        <table class="permission-table">
                            <thead><tr><th>CHỨC NĂNG</th><th>TẠO</th><th>XEM</th><th>SỬA</th><th>XÓA</th></tr></thead>
                            <tbody id="permissionRows"><tr><td colspan="5">Đang tải quyền...</td></tr></tbody>
                        </table>
                    </div>
                    <div class="permission-footer">
                        <span id="permissionNote" role="status"></span>
                        <button class="button button-primary" type="button" id="savePermissions">Lưu phân quyền</button>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <dialog class="user-modal" id="userModal" aria-labelledby="modalTitle">
        <form method="dialog" class="modal-dismiss"><button type="submit" aria-label="Đóng">×</button></form>
        <div class="modal-heading">
            <span class="modal-icon">+</span>
            <div><h2 id="modalTitle">Tạo tài khoản</h2><p>Tài khoản mới sẽ được lưu vào hệ thống.</p></div>
        </div>
        <form class="user-form" id="newUserForm">
            <label>Họ và tên<input type="text" name="full_name" required maxlength="100" placeholder="Nguyễn Văn An"></label>
            <label>Tên đăng nhập<input type="text" name="username" required maxlength="50" autocomplete="username" placeholder="nguyenvana"></label>
            <label>Mật khẩu khởi tạo<input type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Tối thiểu 8 ký tự"></label>
            <label>Vai trò<select name="role_id" id="newUserRole" required></select></label>
            <div class="modal-actions">
                <button class="button button-outline" type="button" data-close-modal>Hủy</button>
                <button class="button button-primary" id="createUserButton" type="submit">Tạo tài khoản</button>
            </div>
        </form>
    </dialog>
    <script src="../assets/js/admin.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin.js') ?>"></script>
</body>
</html>
