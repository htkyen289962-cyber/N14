document.addEventListener('DOMContentLoaded', function () {
    var errorBox = document.getElementById('loadError');
    var noticeBox = document.getElementById('loadNotice');
    var toast = document.getElementById('toast');
    var tableBody = document.getElementById('assignmentRows');
    var searchInput = document.getElementById('assignmentSearch');
    var workerSelect = document.getElementById('assignmentWorker');
    var orderSelect = document.getElementById('assignmentOrder');
    var laborForm = document.getElementById('laborForm');
    var laborModal = document.getElementById('laborModal');
    var detailsModal = document.getElementById('assignmentDetailsModal');
    var csrfToken = '';
    var currentPage = 1;
    var assignments = [];
    var pagination = { page: 1, total_pages: 1, total: 0 };
    var toastTimer;
    var searchTimer;

    function api(payload, page) {
        var options = {
            method: payload ? 'POST' : 'GET',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        };
        var url = 'labor_api.php';
        if (payload) {
            payload.csrf_token = csrfToken;
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(payload);
        } else {
            url += '?page=' + encodeURIComponent(page || 1);
            if (searchInput.value.trim()) {
                url += '&q=' + encodeURIComponent(searchInput.value.trim());
            }
        }

        return fetch(url, options).then(function (response) {
            return response.text().then(function (body) {
                var result;
                try {
                    result = JSON.parse(body);
                } catch (error) {
                    throw new Error('API phân công không trả về JSON. Hãy kiểm tra nhật ký PHP/XAMPP.');
                }
                if (!response.ok) {
                    var apiError = new Error(result.error || 'Không thể xử lý phân công.');
                    apiError.status = response.status;
                    throw apiError;
                }
                return result;
            });
        });
    }

    function setText(id, value) {
        var element = document.getElementById(id);
        if (element) element.textContent = String(value);
    }

    function formatDate(value) {
        if (!value) return '—';
        var date = new Date(String(value).replace(' ', 'T'));
        return isNaN(date.getTime()) ? String(value) : date.toLocaleString('vi-VN');
    }

    function formatQuantity(value) {
        return (Number(value) || 0).toLocaleString('vi-VN');
    }

    function showToast(message) {
        toast.textContent = message;
        toast.classList.add('visible');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function () {
            toast.classList.remove('visible');
        }, 3500);
    }

    function addOption(select, value, label) {
        var option = document.createElement('option');
        option.value = value;
        option.textContent = label;
        select.appendChild(option);
    }

    function renderChoices(workers, orders) {
        workerSelect.replaceChildren();
        orderSelect.replaceChildren();
        addOption(workerSelect, '', 'Chọn nhân viên...');
        addOption(orderSelect, '', 'Chọn lệnh sản xuất...');
        workers.forEach(function (worker) {
            addOption(workerSelect, worker.ma_nguoi_dung, worker.ho_ten + ' · ' + worker.ma_nguoi_dung);
        });
        orders.forEach(function (order) {
            var label = order.ma_lenh + ' · ' + (order.ten_sp || 'Chưa gắn sản phẩm')
                + ' · ' + formatQuantity(order.so_luong_xuat) + ' ' + (order.don_vi_tinh || 'sản phẩm');
            addOption(orderSelect, order.ma_lenh, label);
        });
    }

    function statusLabel(status) {
        var labels = {
            WORKING: 'Đang làm',
            ASSIGNED: 'Được phân công',
            DONE: 'Hoàn thành'
        };
        return labels[status] || status;
    }

    function appendCell(row, text, className) {
        var cell = document.createElement('td');
        if (className) cell.className = className;
        cell.textContent = text;
        row.appendChild(cell);
        return cell;
    }

    function renderAssignments() {
        var term = searchInput.value.trim().toLocaleLowerCase('vi');
        var filtered = assignments.filter(function (item) {
            return [
                item.ho_ten,
                item.ma_nguoi_dung,
                item.bo_phan,
                item.cong_viec,
                item.ma_lenh,
                item.ca_lam_viec_ten,
                statusLabel(item.display_status)
            ].join(' ').toLocaleLowerCase('vi').indexOf(term) !== -1;
        });

        tableBody.replaceChildren();
        if (!filtered.length) {
            var emptyRow = document.createElement('tr');
            var emptyCell = document.createElement('td');
            emptyCell.colSpan = 6;
            emptyCell.className = 'empty-state';
            emptyCell.textContent = term || assignments.length
                ? 'Không có phân công nào khớp với nội dung tìm kiếm.'
                : 'Chưa có phân công lao động.';
            emptyRow.appendChild(emptyCell);
            tableBody.appendChild(emptyRow);
        }

        filtered.forEach(function (item) {
            var row = document.createElement('tr');
            var personCell = document.createElement('td');
            var name = document.createElement('strong');
            var id = document.createElement('small');
            name.textContent = item.ho_ten;
            id.textContent = item.ma_nguoi_dung;
            personCell.className = 'labor-person-cell';
            personCell.appendChild(name);
            personCell.appendChild(id);
            row.appendChild(personCell);

            appendCell(row, item.bo_phan || 'Sản xuất');

            var jobCell = document.createElement('td');
            var job = document.createElement('strong');
            var order = document.createElement('small');
            job.textContent = item.cong_viec || 'Lệnh sản xuất';
            order.textContent = item.ma_lenh;
            jobCell.className = 'labor-job-cell';
            jobCell.appendChild(job);
            jobCell.appendChild(order);
            row.appendChild(jobCell);

            appendCell(row, item.ca_lam_viec_ten || 'Chưa xếp ca');

            var statusCell = document.createElement('td');
            var badge = document.createElement('span');
            badge.className = 'labor-status labor-status-' + String(item.display_status).toLowerCase();
            badge.textContent = statusLabel(item.display_status);
            statusCell.appendChild(badge);
            row.appendChild(statusCell);

            var actionCell = document.createElement('td');
            var viewButton = document.createElement('button');
            viewButton.type = 'button';
            viewButton.className = 'button button-outline button-small';
            viewButton.dataset.viewAssignment = item.ma_tiep_nhan;
            viewButton.textContent = 'Xem';
            actionCell.appendChild(viewButton);
            row.appendChild(actionCell);
            tableBody.appendChild(row);
        });

        var start = pagination.total ? ((pagination.page - 1) * 10) + 1 : 0;
        var end = Math.min(pagination.page * 10, pagination.total);
        setText('assignmentCount', 'Hiển thị ' + start + '–' + end + ' / ' + pagination.total + ' phân công');
        renderPagination();
    }

    function renderPagination() {
        var nav = document.getElementById('assignmentPagination');
        nav.replaceChildren();
        if (pagination.total_pages <= 1) return;

        var previous = document.createElement('button');
        previous.type = 'button';
        previous.className = 'button button-outline button-small';
        previous.textContent = 'Trang trước';
        previous.disabled = pagination.page <= 1;
        previous.dataset.page = String(pagination.page - 1);
        nav.appendChild(previous);

        var pageLabel = document.createElement('span');
        pageLabel.textContent = 'Trang ' + pagination.page + ' / ' + pagination.total_pages;
        nav.appendChild(pageLabel);

        var next = document.createElement('button');
        next.type = 'button';
        next.className = 'button button-outline button-small';
        next.textContent = 'Trang sau';
        next.disabled = pagination.page >= pagination.total_pages;
        next.dataset.page = String(pagination.page + 1);
        nav.appendChild(next);
    }

    function renderDetails(item) {
        var container = document.getElementById('assignmentDetails');
        container.replaceChildren();
        [
            ['Nhân viên', item.ho_ten + ' · ' + item.ma_nguoi_dung],
            ['Bộ phận', item.bo_phan || 'Sản xuất'],
            ['Công việc', item.cong_viec || 'Lệnh sản xuất'],
            ['Lệnh sản xuất', item.ma_lenh],
            ['Số lượng lệnh', formatQuantity(item.so_luong_xuat)],
            ['Ca làm việc', item.ca_lam_viec_ten || 'Chưa xếp ca'],
            ['Trạng thái', statusLabel(item.display_status)],
            ['Thời gian phân công', formatDate(item.nhan_luc)]
        ].forEach(function (detail) {
            var row = document.createElement('div');
            var label = document.createElement('span');
            var value = document.createElement('strong');
            row.className = 'labor-detail-row';
            label.textContent = detail[0];
            value.textContent = detail[1] || '—';
            row.appendChild(label);
            row.appendChild(value);
            container.appendChild(row);
        });
        detailsModal.showModal();
    }

    function load(page) {
        errorBox.hidden = true;
        api(null, page || currentPage).then(function (result) {
            csrfToken = result.csrf_token;
            assignments = result.assignments;
            pagination = result.pagination;
            currentPage = pagination.page;
            renderChoices(result.workers, result.orders);
            setText('totalWorkers', result.stats.total_workers);
            setText('workingNow', result.stats.working_now);
            setText('notClockedIn', result.stats.not_clocked_in);
            setText('activeAssignments', result.stats.active_assignments);
            setText('dbStatus', 'Đã kết nối cơ sở dữ liệu');
            document.getElementById('dbStatus').classList.remove('offline');
            renderAssignments();
        }).catch(function (error) {
            errorBox.hidden = false;
            errorBox.textContent = error.message || 'Không thể tải dữ liệu phân công.';
            setText('dbStatus', 'Không tải được dữ liệu');
            document.getElementById('dbStatus').classList.add('offline');
            if (error.status === 401) {
                var loginLink = document.createElement('a');
                loginLink.href = '../auth/login.php';
                loginLink.className = 'error-link';
                loginLink.textContent = ' Đăng nhập lại';
                errorBox.appendChild(loginLink);
            }
        });
    }

    document.getElementById('openAssignmentForm').addEventListener('click', function () {
        laborForm.reset();
        document.getElementById('assignmentDepartment').value = 'Sản xuất';
        laborModal.showModal();
    });
    document.getElementById('cancelLaborForm').addEventListener('click', function () {
        laborModal.close();
    });
    document.getElementById('closeAssignmentDetails').addEventListener('click', function () {
        detailsModal.close();
    });
    document.getElementById('refreshAssignments').addEventListener('click', function () {
        load(currentPage);
    });
    searchInput.addEventListener('input', function () {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(function () {
            load(1);
        }, 250);
    });

    document.addEventListener('click', function (event) {
        var viewButton = event.target.closest('[data-view-assignment]');
        if (viewButton) {
            var selected = assignments.find(function (item) {
                return String(item.ma_tiep_nhan) === viewButton.dataset.viewAssignment;
            });
            if (selected) renderDetails(selected);
            return;
        }

        var pageButton = event.target.closest('[data-page]');
        if (pageButton && !pageButton.disabled) {
            load(Number(pageButton.dataset.page));
        }
    });

    laborForm.addEventListener('submit', function (event) {
        event.preventDefault();
        var submitButton = document.getElementById('saveAssignment');
        var form = new FormData(laborForm);
        errorBox.hidden = true;
        submitButton.disabled = true;

        api({
            action: 'assign_worker',
            worker_id: String(form.get('worker_id')),
            order_id: String(form.get('order_id')),
            department: String(form.get('department')).trim(),
            job: String(form.get('job')).trim(),
            shift: String(form.get('shift'))
        }).then(function (result) {
            laborModal.close();
            noticeBox.textContent = result.message;
            noticeBox.hidden = false;
            searchInput.value = '';
            load(1);
        }).catch(function (error) {
            showToast(error.message || 'Không thể lưu phân công.');
        }).finally(function () {
            submitButton.disabled = false;
        });
    });

    load(1);
});
