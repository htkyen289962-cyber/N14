document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('userModal');
    var accountRows = document.getElementById('accountRows');
    var noResults = document.getElementById('noResults');
    var accountSearch = document.getElementById('accountSearch');
    var globalSearch = document.getElementById('globalSearch');
    var newUserForm = document.getElementById('newUserForm');
    var newUserRole = document.getElementById('newUserRole');
    var loadError = document.getElementById('loadError');
    var loadNotice = document.getElementById('loadNotice');
    var toast = document.getElementById('toast');
    var permissionRole = document.getElementById('permissionRole');
    var permissionRows = document.getElementById('permissionRows');
    var savePermissionsButton = document.getElementById('savePermissions');
    var previousPage = document.getElementById('previousPage');
    var nextPage = document.getElementById('nextPage');
    var csrfToken = '';
    var dashboardData = null;
    var toastTimer;
    var currentFilter = '';
    var currentPage = 1;
    var selectedPermissionRole = '';
    var actionLetters = ['C', 'R', 'U', 'D'];
    var pageSize = 10;

    function showToast(message) {
        toast.textContent = message;
        toast.classList.add('visible');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function () {
            toast.classList.remove('visible');
        }, 3200);
    }

    function requestApi(payload) {
        var options = {
            method: payload ? 'POST' : 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        };
        if (payload) {
            payload.csrf_token = csrfToken;
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(payload);
        }

        return fetch('api.php', options).then(function (response) {
            return response.text().then(function (body) {
                var data;
                try {
                    data = JSON.parse(body);
                } catch (error) {
                    throw new Error('API không trả về JSON (HTTP ' + response.status + '). Hãy kiểm tra nhật ký lỗi PHP/XAMPP.');
                }
                if (!response.ok) {
                    var error = new Error(data.error || 'Không thể hoàn tất yêu cầu.');
                    error.status = response.status;
                    throw error;
                }
                return data;
            });
        });
    }

    function showLoadError(error) {
        loadError.hidden = false;
        loadError.textContent = error.message || 'Không thể tải dữ liệu quản trị.';
        if (window.location.protocol === 'file:') {
            loadError.textContent = 'Hãy mở trang qua XAMPP: http://localhost/Demohtqlsx/N14_htqlsx/admin/accounts.php';
        }
        if (error.status === 401) {
            var loginLink = document.createElement('a');
            loginLink.href = '../auth/login.php';
            loginLink.textContent = ' Đăng nhập lại';
            loginLink.className = 'error-link';
            loadError.appendChild(loginLink);
        }
    }

    function formatDate(value) {
        if (!value) return '—';
        var match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
        return match ? match[3] + '/' + match[2] + '/' + match[1] : String(value);
    }

    function setTextIfPresent(id, value) {
        var element = document.getElementById(id);
        if (element) element.textContent = String(value);
    }

    function makeOption(value, label, selected) {
        var option = document.createElement('option');
        option.value = value;
        option.textContent = label;
        option.selected = Boolean(selected);
        return option;
    }

    function renderUsers() {
        accountRows.replaceChildren();
        dashboardData.users.forEach(function (user) {
            var row = document.createElement('tr');
            var personCell = document.createElement('td');
            var userCode = document.createElement('strong');
            var fullName = document.createElement('span');
            var usernameCell = document.createElement('td');
            var roleCell = document.createElement('td');
            var roleSelect = document.createElement('select');
            var statusCell = document.createElement('td');
            var statusSelect = document.createElement('select');
            var userId = String(user.ma_nguoi_dung);

            row.className = 'account-row';
            row.dataset.userId = userId;
            row.dataset.search = [
                user.ma_nguoi_dung,
                user.ho_ten,
                user.ten_dang_nhap,
                user.ten_vai_tro
            ].join(' ').toLocaleLowerCase('vi');

            personCell.className = 'person-cell';
            userCode.textContent = user.ma_nguoi_dung;
            fullName.textContent = user.ho_ten;
            personCell.appendChild(userCode);
            personCell.appendChild(fullName);
            row.appendChild(personCell);

            usernameCell.textContent = user.ten_dang_nhap;
            row.appendChild(usernameCell);

            roleSelect.className = 'compact-select role-select';
            roleSelect.setAttribute('aria-label', 'Vai trò ' + user.ho_ten);
            dashboardData.roles.forEach(function (role) {
                roleSelect.appendChild(makeOption(role.ma_vai_tro, role.ten_vai_tro, role.ma_vai_tro === user.ma_vai_tro));
            });
            roleCell.appendChild(roleSelect);
            row.appendChild(roleCell);

            statusSelect.className = 'compact-select status-select';
            statusSelect.setAttribute('aria-label', 'Trạng thái ' + user.ho_ten);
            statusSelect.appendChild(makeOption('ACTIVE', 'Đang hoạt động', user.trang_thai === 'ACTIVE'));
            statusSelect.appendChild(makeOption('LOCKED', 'Đã khóa', user.trang_thai !== 'ACTIVE'));
            if (userId === String(dashboardData.profile.ma_nguoi_dung)) statusSelect.disabled = true;
            statusCell.appendChild(statusSelect);
            row.appendChild(statusCell);

            var actionCell = document.createElement('td');
            var saveButton = document.createElement('button');
            saveButton.className = 'save-button';
            saveButton.type = 'button';
            saveButton.dataset.saveUser = '';
            saveButton.textContent = 'Lưu';
            saveButton.setAttribute('aria-label', 'Lưu tài khoản ' + user.ma_nguoi_dung);
            actionCell.appendChild(saveButton);
            row.appendChild(actionCell);
            accountRows.appendChild(row);
        });

        accountRows.appendChild(noResults);
        applyAccountFilter(currentFilter);
    }

    function renderPending() {
        var list = document.getElementById('approvalList');
        if (!list) return;
        var empty = document.getElementById('emptyApprovals');
        list.replaceChildren();

        dashboardData.pending.forEach(function (item) {
            var article = document.createElement('article');
            var copy = document.createElement('div');
            var meta = document.createElement('div');
            var code = document.createElement('strong');
            var type = document.createElement('span');
            var date = document.createElement('span');
            var title = document.createElement('h3');
            var description = document.createElement('p');
            var actions = document.createElement('div');
            var reject = document.createElement('button');
            var approve = document.createElement('button');

            article.className = 'approval-item';
            article.dataset.documentId = item.document_id;
            article.dataset.documentType = item.document_type;
            copy.className = 'approval-copy';
            meta.className = 'document-meta';
            code.textContent = item.document_id;
            type.textContent = item.document_type_name;
            date.textContent = formatDate(item.created_at);
            meta.appendChild(code);
            meta.appendChild(type);
            meta.appendChild(date);
            title.textContent = item.description || item.document_type_name;
            description.textContent = 'Người lập: ' + (item.creator_name || 'Không xác định');
            copy.appendChild(meta);
            copy.appendChild(title);
            copy.appendChild(description);

            actions.className = 'approval-actions';
            reject.className = 'button button-small button-outline review-action';
            reject.type = 'button';
            reject.dataset.decision = 'reject';
            reject.textContent = 'Từ chối';
            approve.className = 'button button-small button-primary review-action';
            approve.type = 'button';
            approve.dataset.decision = 'approve';
            approve.textContent = 'Phê duyệt';
            actions.appendChild(reject);
            actions.appendChild(approve);
            article.appendChild(copy);
            article.appendChild(actions);
            list.appendChild(article);
        });

        document.getElementById('pendingCount').textContent = String(dashboardData.stats.pending);
        document.getElementById('pendingLabel').textContent = String(dashboardData.stats.pending);
        document.getElementById('pendingStatCount').textContent = String(dashboardData.stats.pending);
        empty.hidden = dashboardData.pending.length > 0;
        if (dashboardData.pending.length === 0) list.replaceChildren();
    }

    function renderActivity() {
        var list = document.getElementById('activityList');
        if (!list) return;
        var empty = document.getElementById('emptyActivity');
        list.replaceChildren();

        dashboardData.activity.forEach(function (item) {
            var article = document.createElement('article');
            var top = document.createElement('div');
            var title = document.createElement('strong');
            var date = document.createElement('time');
            var description = document.createElement('p');
            var reviewer = document.createElement('span');

            article.className = 'activity-item';
            top.className = 'activity-top';
            title.textContent = activityActionLabel(item.hanh_dong) + ' · '
                + activityEntityLabel(item.document_type_name) + ' ' + (item.document_id || '');
            date.textContent = formatDate(item.created_at);
            description.textContent = item.chi_tiet || 'Đã ghi nhận hoạt động quản trị.';
            reviewer.className = 'activity-date';
            reviewer.textContent = 'Người thực hiện: ' + (item.actor_name || 'Không xác định');
            top.appendChild(title);
            top.appendChild(date);
            article.appendChild(top);
            article.appendChild(description);
            article.appendChild(reviewer);
            list.appendChild(article);
        });

        empty.hidden = dashboardData.activity.length > 0;
    }

    function activityActionLabel(action) {
        var labels = {
            APPROVE: 'Phê duyệt',
            REJECT: 'Từ chối',
            CREATE: 'Tạo mới',
            UPDATE: 'Cập nhật',
            UPDATE_PERMISSIONS: 'Cập nhật phân quyền',
            UPSERT: 'Cập nhật',
            EXPORT: 'Xuất báo cáo'
        };
        return labels[action] || action;
    }

    function activityEntityLabel(entityType) {
        var labels = {
            request: 'yêu cầu sản xuất',
            receipt: 'phiếu nhập kho',
            issue: 'phiếu xuất kho',
            bom: 'kế hoạch/BOM',
            order: 'lệnh sản xuất',
            account: 'tài khoản',
            role: 'vai trò',
            transaction: 'giao dịch',
            equipment: 'thiết bị',
            production_report: 'báo cáo sản xuất'
        };
        return labels[entityType] || entityType;
    }

    function renderProfile() {
        var profile = dashboardData.profile;
        var initial = Array.from(profile.ho_ten || '?')[0] || '?';
        var roleName = profile.ten_vai_tro || 'Quản trị viên';
        setTextIfPresent('headerRole', roleName);
        setTextIfPresent('headerAvatar', initial);
        setTextIfPresent('profileInitial', initial);
        setTextIfPresent('profileId', profile.ma_nguoi_dung);
        setTextIfPresent('profileName', profile.ho_ten);
        setTextIfPresent('profileRole', roleName);
        setTextIfPresent('profileUsername', profile.ten_dang_nhap);
        setTextIfPresent('profileStatus', profile.trang_thai === 'ACTIVE' ? '● Đang hoạt động' : 'Đã khóa');
        setTextIfPresent('profileCreated', formatDate(profile.ngay_tao));
        setTextIfPresent('systemRole', roleName);
        setTextIfPresent('activeUserCount', dashboardData.stats.active_users);
        setTextIfPresent('activeOrderCount', dashboardData.stats.active_orders);
        setTextIfPresent('totalUserCount', dashboardData.users.length);
    }

    function renderRoles() {
        newUserRole.replaceChildren();
        permissionRole.replaceChildren();
        var permissionRoleExists = dashboardData.roles.some(function (role) {
            return role.ma_vai_tro === selectedPermissionRole;
        });
        var defaultPermissionRole = dashboardData.roles.find(function (role) {
            return role.ma_vai_tro !== dashboardData.profile.ma_vai_tro;
        });
        var roleToSelect = permissionRoleExists
            ? selectedPermissionRole
            : (defaultPermissionRole ? defaultPermissionRole.ma_vai_tro : dashboardData.profile.ma_vai_tro);
        dashboardData.roles.forEach(function (role) {
            newUserRole.appendChild(makeOption(role.ma_vai_tro, role.ten_vai_tro, false));
            permissionRole.appendChild(makeOption(
                role.ma_vai_tro,
                role.ten_vai_tro,
                role.ma_vai_tro === roleToSelect
            ));
        });
        selectedPermissionRole = permissionRole.value;
        renderPermissions();
    }

    function applyAccountFilter(value) {
        currentFilter = value || '';
        currentPage = 1;
        renderAccountPage();
    }

    function renderAccountPage() {
        var term = currentFilter.trim().toLocaleLowerCase('vi');
        var rows = Array.prototype.slice.call(accountRows.querySelectorAll('.account-row'));
        var matches = rows.filter(function (row) {
            return row.dataset.search.indexOf(term) !== -1;
        });
        var pageCount = Math.max(1, Math.ceil(matches.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        var firstIndex = (currentPage - 1) * pageSize;
        var lastIndex = Math.min(firstIndex + pageSize, matches.length);
        rows.forEach(function (row) {
            row.hidden = true;
        });
        matches.slice(firstIndex, lastIndex).forEach(function (row) {
            row.hidden = false;
        });

        noResults.hidden = matches.length > 0;
        var rangeStart = matches.length ? firstIndex + 1 : 0;
        var rangeEnd = matches.length ? lastIndex : 0;
        var countText = 'Hiển thị ' + rangeStart + '–' + rangeEnd + ' / ' + matches.length + ' tài khoản';
        document.getElementById('tableCount').textContent = countText;
        document.getElementById('tableFooter').textContent = countText;
        document.getElementById('pageLabel').textContent = 'Trang ' + currentPage + ' / ' + pageCount;
        previousPage.disabled = currentPage <= 1;
        nextPage.disabled = currentPage >= pageCount;
    }

    function renderPermissions() {
        if (!dashboardData) return;
        var roleId = permissionRole.value;
        var isAdminRole = roleId === dashboardData.profile.ma_vai_tro;
        permissionRows.replaceChildren();

        dashboardData.functions.forEach(function (func) {
            var row = document.createElement('tr');
            var nameCell = document.createElement('th');
            nameCell.scope = 'row';
            nameCell.textContent = func.ten_cn;
            row.appendChild(nameCell);

            var grants = dashboardData.permissions[roleId] && dashboardData.permissions[roleId][func.ma_cn]
                ? dashboardData.permissions[roleId][func.ma_cn]
                : '';
            actionLetters.forEach(function (letter) {
                var cell = document.createElement('td');
                var checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.className = 'permission-checkbox';
                checkbox.dataset.functionId = func.ma_cn;
                checkbox.dataset.permission = letter;
                checkbox.checked = grants.indexOf(letter) !== -1;
                checkbox.disabled = isAdminRole;
                checkbox.setAttribute('aria-label', func.ten_cn + ' - ' + letter);
                cell.appendChild(checkbox);
                row.appendChild(cell);
            });
            permissionRows.appendChild(row);
        });

        document.getElementById('permissionNote').textContent = isAdminRole
            ? 'Vai trò quản trị viên hiện tại được bảo vệ và chỉ xem được.'
            : 'Các thay đổi áp dụng cho toàn bộ người dùng thuộc vai trò này.';
        savePermissionsButton.disabled = isAdminRole || dashboardData.functions.length === 0;
    }

    function loadDashboard() {
        loadError.hidden = true;
        requestApi(null).then(function (data) {
            dashboardData = data;
            csrfToken = data.csrf_token;
            renderProfile();
            renderRoles();
            renderUsers();
            renderPending();
            renderActivity();
        }).catch(showLoadError);
    }

    openModalButtons();

    function openModalButtons() {
        document.querySelectorAll('[data-open-modal]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (!dashboardData) {
                    showToast('Chờ tải dữ liệu vai trò từ cơ sở dữ liệu.');
                    return;
                }
                modal.showModal();
            });
        });
        document.querySelectorAll('[data-close-modal]').forEach(function (button) {
            button.addEventListener('click', function () {
                modal.close();
            });
        });
    }

    if (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) modal.close();
        });
    }

    if (accountSearch) {
        accountSearch.addEventListener('input', function () {
            applyAccountFilter(accountSearch.value);
            globalSearch.value = accountSearch.value;
        });
    }

    if (globalSearch) {
        globalSearch.addEventListener('input', function () {
            applyAccountFilter(globalSearch.value);
            accountSearch.value = globalSearch.value;
        });
    }

    permissionRole.addEventListener('change', function () {
        selectedPermissionRole = permissionRole.value;
        renderPermissions();
    });

    previousPage.addEventListener('click', function () {
        if (currentPage > 1) {
            currentPage -= 1;
            renderAccountPage();
        }
    });

    nextPage.addEventListener('click', function () {
        currentPage += 1;
        renderAccountPage();
    });

    savePermissionsButton.addEventListener('click', function () {
        var permissions = {};
        dashboardData.functions.forEach(function (func) {
            permissions[func.ma_cn] = { C: 0, R: 0, U: 0, D: 0 };
        });
        permissionRows.querySelectorAll('.permission-checkbox').forEach(function (checkbox) {
            permissions[checkbox.dataset.functionId][checkbox.dataset.permission] = checkbox.checked ? 1 : 0;
        });

        savePermissionsButton.disabled = true;
        requestApi({
            action: 'update_permissions',
            role_id: permissionRole.value,
            permissions: permissions
        }).then(function (result) {
            loadNotice.textContent = result.message;
            loadNotice.hidden = false;
            loadDashboard();
        }).catch(function (error) {
            showToast(error.message);
            savePermissionsButton.disabled = false;
        });
    });

    document.addEventListener('click', async function (event) {
        var saveButton = event.target.closest('[data-save-user]');
        if (saveButton) {
            var row = saveButton.closest('.account-row');
            saveButton.disabled = true;
            requestApi({
                action: 'update_user',
                user_id: row.dataset.userId,
                role_id: row.querySelector('.role-select').value,
                status: row.querySelector('.status-select').value
            }).then(function (result) {
                loadNotice.textContent = result.message;
                loadNotice.hidden = false;
                loadDashboard();
            }).catch(function (error) {
                showToast(error.message);
                saveButton.disabled = false;
            });
            return;
        }

        var reviewButton = event.target.closest('.review-action');
        if (reviewButton) {
            var approval = reviewButton.closest('.approval-item');
            var decision = reviewButton.dataset.decision;
            var reason = '';
            if (decision === 'reject') {
                reason = await window.showRejectionDialog({
                    title: 'Từ chối hồ sơ',
                    description: 'Hồ sơ ' + approval.dataset.documentId +
                        '. Hãy nêu rõ lý do để người lập biết nội dung cần điều chỉnh.'
                });
                if (reason === null) return;
            }

            approval.querySelectorAll('button').forEach(function (button) {
                button.disabled = true;
            });
            requestApi({
                action: 'review_document',
                document_id: approval.dataset.documentId,
                document_type: approval.dataset.documentType,
                decision: decision,
                reason: reason
            }).then(function (result) {
                loadNotice.textContent = result.message;
                loadNotice.hidden = false;
                loadDashboard();
            }).catch(function (error) {
                showToast(error.message);
                approval.querySelectorAll('button').forEach(function (button) {
                    button.disabled = false;
                });
            });
        }
    });

    if (newUserForm) {
        newUserForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var formData = new FormData(newUserForm);
            var submitButton = document.getElementById('createUserButton');
            submitButton.disabled = true;
            requestApi({
                action: 'create_user',
                full_name: String(formData.get('full_name')).trim(),
                username: String(formData.get('username')).trim(),
                password: String(formData.get('password')),
                role_id: String(formData.get('role_id'))
            }).then(function (result) {
                modal.close();
                newUserForm.reset();
                loadNotice.textContent = result.message;
                loadNotice.hidden = false;
                loadDashboard();
            }).catch(function (error) {
                showToast(error.message);
            }).finally(function () {
                submitButton.disabled = false;
            });
        });
    }

    document.addEventListener('keydown', function (event) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            globalSearch.focus();
        }
        if (event.key === 'Escape' && modal.open) modal.close();
    });

    loadDashboard();
});
