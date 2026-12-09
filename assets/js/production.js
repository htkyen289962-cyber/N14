document.addEventListener('DOMContentLoaded', function () {
    var csrfToken = '';
    var data = null;
    var toastTimer;
    var myOrdersPage = 1;
    var MY_ORDERS_PAGE_SIZE = 6;
    var activityPage = 1;
    var ACTIVITY_PAGE_SIZE = 10;
    var errorBox = document.getElementById('loadError');
    var noticeBox = document.getElementById('loadNotice');
    var toast = document.getElementById('toast');
    var shiftLabels = { SANG: 'Ca sáng', CHIEU: 'Ca chiều', DEM: 'Ca đêm' };

    function showToast(message) {
        if (!toast) return;
        toast.textContent = message;
        toast.classList.add('visible');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function () {
            toast.classList.remove('visible');
        }, 3500);
    }

    function api(payload) {
        var options = {
            method: payload ? 'POST' : 'GET',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        };
        if (payload) {
            payload.csrf_token = csrfToken;
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(payload);
        }
        return fetch('api.php', options).then(function (response) {
            return response.text().then(function (text) {
                var result;
                try {
                    result = JSON.parse(text);
                } catch (error) {
                    throw new Error('API không trả về JSON (HTTP ' + response.status + ').');
                }
                if (!response.ok) {
                    var apiError = new Error(result.error || 'Không thể hoàn tất yêu cầu.');
                    apiError.status = response.status;
                    throw apiError;
                }
                return result;
            });
        });
    }

    function node(tag, className, text) {
        var element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined) element.textContent = text;
        return element;
    }

    function formatDate(value) {
        if (!value) return '—';
        var match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
        return match ? match[3] + '/' + match[2] + '/' + match[1] : String(value);
    }

    function formatDateTime(value) {
        return value ? String(value).replace('T', ' ').slice(0, 16) : '—';
    }

    function formatQuantity(value) {
        return (Number(value) || 0).toLocaleString('vi-VN', { maximumFractionDigits: 3 });
    }

    function setTextIfPresent(id, value) {
        var element = document.getElementById(id);
        if (element) element.textContent = String(value);
    }

    function getOrderDateValue(order) {
        var raw = order.han_hoan_thanh || order.ngay_tao || '';
        var match = String(raw).match(/^(\d{4}-\d{2}-\d{2})/);
        return match ? match[1] : '';
    }

    function getNormalizedOrders() {
        var avail = ((data && Array.isArray(data.available_orders)) ? data.available_orders : []).map(function (o) {
            return Object.assign({}, o, { _bucket: 'pending', _canAccept: true });
        });

        var mine = ((data && Array.isArray(data.my_orders)) ? data.my_orders : []).map(function (o) {
            var target = Number(o.so_luong_xuat) || 0;
            var done = (Number(o.good_units) || 0) + (Number(o.scrap_units) || 0);
            var rawStatus = String(o.trang_thai || o.status || '').toLowerCase();
            var isDone = (target > 0 && done >= target) || rawStatus === 'completed' || rawStatus === 'hoan_thanh';
            return Object.assign({}, o, {
                _bucket: isDone ? 'completed' : 'in_progress',
                _canAccept: false
            });
        });

        return { availableOnly: avail, all: avail.concat(mine) };
    }

    function getFilteredMyOrders() {
        var allMine = (data && Array.isArray(data.my_orders)) ? data.my_orders : [];
        var searchEl = document.getElementById('filterTaskSearchInput');
        var statusEl = document.getElementById('filterTaskStatusSelect');
        var shiftEl = document.getElementById('filterTaskShiftSelect');

        var keyword = searchEl ? searchEl.value.trim().toLowerCase() : '';
        var statusVal = statusEl ? statusEl.value.trim() : '';
        var shiftVal = shiftEl ? shiftEl.value.trim() : '';

        return allMine.filter(function (order) {
            var target = Number(order.so_luong_xuat) || 0;
            var good = Number(order.good_units) || 0;
            var scrap = Number(order.scrap_units) || 0;
            var remaining = Math.max(0, target - (good + scrap));
            var isCompleted = target > 0 ? remaining <= 0 : false;

            if (keyword) {
                var code = String(order.ma_lenh || '').toLowerCase();
                var name = String(order.ten_sp || '').toLowerCase();
                var dept = String(order.bo_phan || '').toLowerCase();
                var job = String(order.cong_viec || '').toLowerCase();
                if (code.indexOf(keyword) === -1 && name.indexOf(keyword) === -1 && dept.indexOf(keyword) === -1 && job.indexOf(keyword) === -1) {
                    return false;
                }
            }

            if (statusVal === 'unfinished' && isCompleted) return false;
            if (statusVal === 'completed' && !isCompleted) return false;

            if (shiftVal && String(order.ca_lam_viec || '') !== shiftVal) return false;

            return true;
        });
    }

    function renderMyOrdersPagination(totalItems, totalPages) {
        var pager = document.getElementById('myOrdersPagination');
        if (!pager) return;
        pager.replaceChildren();

        if (totalItems <= MY_ORDERS_PAGE_SIZE || totalPages <= 1) {
            pager.hidden = true;
            return;
        }

        pager.hidden = false;

        var startIdx = (myOrdersPage - 1) * MY_ORDERS_PAGE_SIZE + 1;
        var endIdx = Math.min(totalItems, myOrdersPage * MY_ORDERS_PAGE_SIZE);
        pager.appendChild(node('div', 'worker-pagination-info', 'Hiển thị ' + startIdx + '–' + endIdx + ' / ' + totalItems + ' lệnh (Trang ' + myOrdersPage + '/' + totalPages + ')'));

        var btns = node('div', 'worker-pagination-buttons');

        var prevBtn = node('button', 'button button-outline button-small', 'Trước');
        prevBtn.type = 'button';
        prevBtn.disabled = myOrdersPage <= 1;
        prevBtn.dataset.myOrdersPage = String(myOrdersPage - 1);
        btns.appendChild(prevBtn);

        for (var p = 1; p <= totalPages; p++) {
            var pageBtn = node('button', 'button button-outline button-small' + (p === myOrdersPage ? ' is-active' : ''), String(p));
            pageBtn.type = 'button';
            pageBtn.dataset.myOrdersPage = String(p);
            btns.appendChild(pageBtn);
        }

        var nextBtn = node('button', 'button button-outline button-small', 'Sau');
        nextBtn.type = 'button';
        nextBtn.disabled = myOrdersPage >= totalPages;
        nextBtn.dataset.myOrdersPage = String(myOrdersPage + 1);
        btns.appendChild(nextBtn);

        pager.appendChild(btns);
    }

    function renderAttendance() {
        var list = document.getElementById('attendanceList');
        if (list) list.replaceChildren();
        var openShift = null;
        var attendanceList = (data && Array.isArray(data.attendance)) ? data.attendance : [];
        attendanceList.forEach(function (item) {
            if (list) {
                var record = node('div', 'attendance-record');
                var shift = node('strong', '', shiftLabels[item.ca_lam_viec] || item.ca_lam_viec);
                var times = node('span', '', formatDateTime(item.gio_bat_dau) + ' – ' + formatDateTime(item.gio_ket_thuc));
                record.appendChild(shift);
                record.appendChild(times);
                list.appendChild(record);
            }
            if (!item.gio_ket_thuc) openShift = item;
        });
        setTextIfPresent('attendanceSummary', openShift
            ? (shiftLabels[openShift.ca_lam_viec] || openShift.ca_lam_viec) + ' đang mở từ ' + formatDateTime(openShift.gio_bat_dau)
            : (attendanceList.length ? 'Bạn đã hoàn thành các ca đã chấm công hôm nay.' : 'Hôm nay bạn chưa bắt đầu ca làm việc.'));
    }

    function orderHeading(order) {
        var heading = node('div', 'worker-order-heading');
        var copy = node('div');
        copy.appendChild(node('strong', '', order.ma_lenh));
        copy.appendChild(node('p', '', order.ten_sp || 'Chưa gắn sản phẩm'));
        heading.appendChild(copy);
        return heading;
    }

    function renderAvailableOrders() {
        var list = document.getElementById('availableOrders');
        var statusSelect = document.getElementById('filterStatusSelect');
        var dateInput = document.getElementById('filterDateInput');

        var selectedStatus = statusSelect ? statusSelect.value.trim().toLowerCase() : '';
        var selectedDate = dateInput ? dateInput.value.trim() : '';

        var buckets = getNormalizedOrders();
        var sourceList = selectedStatus ? buckets.all : buckets.availableOnly;

        var filteredOrders = sourceList.filter(function (order) {
            var matchStatus = selectedStatus ? (order._bucket === selectedStatus) : true;
            var matchDate = selectedDate ? (getOrderDateValue(order) === selectedDate) : true;
            return matchStatus && matchDate;
        });

        setTextIfPresent('workerAvailableCount', buckets.availableOnly.length);
        setTextIfPresent('availableCount', filteredOrders.length);
        if (!list) return;
        list.replaceChildren();

        if (!filteredOrders.length) {
            list.appendChild(node('div', 'worker-empty', 'Không có lệnh sản xuất nào khớp với bộ lọc.'));
            return;
        }

        filteredOrders.forEach(function (order) {
            var card = node('article', 'worker-order-card');
            var meta = node('div', 'worker-order-meta');
            meta.appendChild(node('span', '', 'Số lượng: ' + Number(order.so_luong_xuat).toLocaleString('vi-VN')));
            meta.appendChild(node('span', '', 'Hạn: ' + formatDate(order.han_hoan_thanh)));
            card.appendChild(orderHeading(order));

            if (order.bo_phan || order.cong_viec || order.ca_lam_viec) {
                var assignmentInfo = node('div', 'worker-assignment-info');
                if (order.bo_phan) assignmentInfo.appendChild(node('span', '', 'Bộ phận: ' + order.bo_phan));
                if (order.cong_viec) assignmentInfo.appendChild(node('span', '', 'Công việc: ' + order.cong_viec));
                if (order.ca_lam_viec) {
                    assignmentInfo.appendChild(node('span', '', 'Ca được phân công: ' + (shiftLabels[order.ca_lam_viec] || order.ca_lam_viec)));
                }
                card.appendChild(assignmentInfo);
            }

            card.appendChild(meta);
            if (order._canAccept) {
                var button = node('button', 'button button-primary', 'Nhận lệnh');
                button.type = 'button';
                button.dataset.acceptOrder = order.ma_lenh;
                card.appendChild(button);
            }
            list.appendChild(card);
        });
    }

    function renderMyOrders() {
        var list = document.getElementById('myOrders');
        var allMine = (data && Array.isArray(data.my_orders)) ? data.my_orders : [];
        var filtered = getFilteredMyOrders();

        setTextIfPresent('workerActiveCount', allMine.length);
        setTextIfPresent('activeCount', filtered.length);

        if (!list) return;
        list.replaceChildren();

        if (!allMine.length) {
            renderMyOrdersPagination(0, 0);
            list.appendChild(node('div', 'worker-empty', 'Bạn chưa nhận lệnh sản xuất nào.'));
            return;
        }

        if (!filtered.length) {
            renderMyOrdersPagination(0, 0);
            list.appendChild(node('div', 'worker-empty', 'Không có lệnh sản xuất nào khớp với bộ lọc.'));
            return;
        }

        var totalPages = Math.max(1, Math.ceil(filtered.length / MY_ORDERS_PAGE_SIZE));
        if (myOrdersPage > totalPages) myOrdersPage = totalPages;
        if (myOrdersPage < 1) myOrdersPage = 1;

        var start = (myOrdersPage - 1) * MY_ORDERS_PAGE_SIZE;
        var pageItems = filtered.slice(start, start + MY_ORDERS_PAGE_SIZE);

        pageItems.forEach(function (order) {
            var card = node('article', 'worker-order-card');
            var target = Number(order.so_luong_xuat) || 0;
            var good = Number(order.good_units) || 0;
            var scrap = Number(order.scrap_units) || 0;
            var total = good + scrap;
            var remaining = Math.max(0, target - total);
            var ratio = target > 0 ? Math.min(100, total / target * 100) : 0;
            var meta = node('div', 'worker-order-meta');
            meta.appendChild(node('span', '', 'Đạt: ' + formatQuantity(good)));
            meta.appendChild(node('span', '', 'Phế phẩm: ' + formatQuantity(scrap)));
            meta.appendChild(node('span', '', 'Mục tiêu: ' + formatQuantity(target)));
            meta.appendChild(node('strong', '', 'Còn phải ghi nhận: ' + formatQuantity(remaining)));
            var progress = node('div', 'worker-order-progress');
            var progressBar = node('span');
            progressBar.style.width = ratio + '%';
            progress.appendChild(progressBar);

            var form = node('form', 'progress-form');
            form.dataset.progressOrder = order.ma_lenh;
            form.dataset.remaining = String(remaining);
            form.appendChild(makeNumberField('Sản phẩm đạt', 'good_units', target));
            form.appendChild(makeNumberField('Phế phẩm', 'scrap_units', target));
            form.appendChild(makeShiftField(order));
            var noteLabel = node('label', 'note-field', 'Ghi chú công đoạn');
            var note = node('textarea');
            note.name = 'note';
            note.maxLength = 500;
            noteLabel.appendChild(note);
            form.appendChild(noteLabel);
            var submit = node('button', 'button button-primary', 'Ghi nhận tiến độ');
            submit.type = 'submit';
            form.appendChild(submit);

            card.appendChild(orderHeading(order));
            if (order.bo_phan || order.cong_viec || order.ca_lam_viec) {
                var assignmentInfo = node('div', 'worker-assignment-info');
                if (order.bo_phan) assignmentInfo.appendChild(node('span', '', 'Bộ phận: ' + order.bo_phan));
                if (order.cong_viec) assignmentInfo.appendChild(node('span', '', 'Công việc: ' + order.cong_viec));
                if (order.ca_lam_viec) {
                    assignmentInfo.appendChild(node('span', '', 'Ca được phân công: ' + (shiftLabels[order.ca_lam_viec] || order.ca_lam_viec)));
                }
                card.appendChild(assignmentInfo);
            }
            card.appendChild(meta);
            card.appendChild(progress);
            card.appendChild(form);
            list.appendChild(card);
        });

        renderMyOrdersPagination(filtered.length, totalPages);
    }

    function makeNumberField(labelText, name, maximum) {
        var label = node('label', '', labelText);
        var input = node('input');
        input.type = 'number';
        input.name = name;
        input.min = '0';
        input.max = String(maximum);
        input.step = '0.001';
        input.value = '0';
        input.required = true;
        label.appendChild(input);
        return label;
    }

    function makeShiftField(order) {
        var label = node('label', '', 'Ca ghi nhận');
        var assignedShift = order.ca_lam_viec;
        var shiftText = (assignedShift && shiftLabels[assignedShift])
            ? shiftLabels[assignedShift]
            : 'Ca sáng';

        var displayInput = node('input');
        displayInput.type = 'text';
        displayInput.value = shiftText;
        displayInput.readOnly = true;
        displayInput.style.backgroundColor = '#f1f5f9';
        displayInput.style.cursor = 'not-allowed';

        var hiddenShift = node('input');
        hiddenShift.type = 'hidden';
        hiddenShift.name = 'shift';
        hiddenShift.value = shiftText;

        label.appendChild(displayInput);
        label.appendChild(hiddenShift);
        return label;
    }

    function activityLabel(action) {
        var labels = {
            ASSIGNED: 'Được phân công',
            ACCEPT: 'Nhận lệnh',
            REPORT_PROGRESS: 'Ghi nhận tiến độ',
            CLOCK_IN: 'Bắt đầu ca',
            CLOCK_OUT: 'Kết thúc ca'
        };
        return labels[action] || action;
    }

    function getFilteredActivity() {
        var allItems = (data && Array.isArray(data.activity)) ? data.activity : [];
        var searchEl = document.getElementById('filterActivitySearchInput');
        var actionEl = document.getElementById('filterActivityActionSelect');
        var dateEl = document.getElementById('filterActivityDateInput');

        var keyword = searchEl ? searchEl.value.trim().toLowerCase() : '';
        var actionVal = actionEl ? actionEl.value.trim() : '';
        var dateVal = dateEl ? dateEl.value.trim() : '';

        return allItems.filter(function (item) {
            if (actionVal && String(item.hanh_dong || '') !== actionVal) {
                return false;
            }
            if (dateVal) {
                var m = String(item.thoi_gian || '').match(/^(\d{4}-\d{2}-\d{2})/);
                if (!m || m[1] !== dateVal) return false;
            }
            if (keyword) {
                var hay = [
                    activityLabel(item.hanh_dong),
                    item.hanh_dong,
                    item.ma_doi_tuong,
                    item.loai_doi_tuong,
                    item.chi_tiet
                ].join(' ').toLowerCase();
                if (hay.indexOf(keyword) === -1) return false;
            }
            return true;
        });
    }

    function renderActivityPagination(totalItems, totalPages) {
        var pager = document.getElementById('activityPagination');
        if (!pager) return;
        pager.replaceChildren();

        if (totalItems <= ACTIVITY_PAGE_SIZE || totalPages <= 1) {
            pager.hidden = true;
            return;
        }

        pager.hidden = false;
        var startIdx = (activityPage - 1) * ACTIVITY_PAGE_SIZE + 1;
        var endIdx = Math.min(totalItems, activityPage * ACTIVITY_PAGE_SIZE);
        pager.appendChild(node('div', 'worker-pagination-info', 'Hiển thị ' + startIdx + '–' + endIdx + ' / ' + totalItems + ' hoạt động (Trang ' + activityPage + '/' + totalPages + ')'));

        var btns = node('div', 'worker-pagination-buttons');

        var prevBtn = node('button', 'button button-outline button-small', 'Trước');
        prevBtn.type = 'button';
        prevBtn.disabled = activityPage <= 1;
        prevBtn.dataset.activityPage = String(activityPage - 1);
        btns.appendChild(prevBtn);

        for (var p = 1; p <= totalPages; p++) {
            var pageBtn = node('button', 'button button-outline button-small' + (p === activityPage ? ' is-active' : ''), String(p));
            pageBtn.type = 'button';
            pageBtn.dataset.activityPage = String(p);
            btns.appendChild(pageBtn);
        }

        var nextBtn = node('button', 'button button-outline button-small', 'Sau');
        nextBtn.type = 'button';
        nextBtn.disabled = activityPage >= totalPages;
        nextBtn.dataset.activityPage = String(activityPage + 1);
        btns.appendChild(nextBtn);

        pager.appendChild(btns);
    }

    function renderActivity() {
        var list = document.getElementById('activityList');
        var allItems = (data && Array.isArray(data.activity)) ? data.activity : [];
        var filtered = getFilteredActivity();

        setTextIfPresent('activityCount', filtered.length);
        if (!list) return;
        list.replaceChildren();

        if (!allItems.length) {
            renderActivityPagination(0, 0);
            list.appendChild(node('div', 'worker-empty', 'Chưa có hoạt động nào được ghi nhận.'));
            return;
        }

        if (!filtered.length) {
            renderActivityPagination(0, 0);
            list.appendChild(node('div', 'worker-empty', 'Không có hoạt động nào khớp với bộ lọc.'));
            return;
        }

        var totalPages = Math.max(1, Math.ceil(filtered.length / ACTIVITY_PAGE_SIZE));
        if (activityPage > totalPages) activityPage = totalPages;
        if (activityPage < 1) activityPage = 1;

        var start = (activityPage - 1) * ACTIVITY_PAGE_SIZE;
        var pageItems = filtered.slice(start, start + ACTIVITY_PAGE_SIZE);

        pageItems.forEach(function (item) {
            var entry = node('article', 'worker-log');
            if (item.hanh_dong) entry.dataset.action = item.hanh_dong;

            var main = node('div', 'activity-log-main');
            var head = node('div', 'activity-log-head');
            head.appendChild(node('span', 'activity-badge', activityLabel(item.hanh_dong)));
            head.appendChild(node('span', 'activity-target', item.ma_doi_tuong || item.loai_doi_tuong || '—'));

            main.appendChild(head);
            main.appendChild(node('p', '', item.chi_tiet || ''));

            var time = node('time', '', formatDateTime(item.thoi_gian));
            entry.appendChild(main);
            entry.appendChild(time);
            list.appendChild(entry);
        });

        renderActivityPagination(filtered.length, totalPages);
    }

    function renderRunningTasks() {
        var list = document.getElementById('workerRunningTasksList');
        var empty = document.getElementById('workerRunningTasksEmpty');
        var orders = (data && Array.isArray(data.my_orders)) ? data.my_orders : [];
        setTextIfPresent('workerRunningTasksCount', orders.length);

        if (!list) return;
        list.replaceChildren();

        if (!orders.length) {
            if (empty) empty.hidden = false;
            return;
        }
        if (empty) empty.hidden = true;

        orders.slice(0, 5).forEach(function (order) {
            var target = Number(order.so_luong_xuat) || 0;
            var good = Number(order.good_units) || 0;
            var scrap = Number(order.scrap_units) || 0;
            var total = good + scrap;
            var pct = target > 0 ? Math.min(100, Math.round(total / target * 100)) : 0;

            var row = node('div', 'overview-entity-item');
            var info = node('div');
            info.appendChild(node('strong', '', (order.ma_lenh || '') + ' · ' + (order.ten_sp || 'Chưa gắn sản phẩm')));
            info.appendChild(node('p', '', 'Đạt: ' + formatQuantity(good) + ' / ' + formatQuantity(target) + ' (' + pct + '%) · Phế phẩm: ' + formatQuantity(scrap)));

            var progress = node('div', 'mini-progress');
            var progressBar = node('span');
            progressBar.style.width = pct + '%';
            progress.appendChild(progressBar);
            info.appendChild(progress);

            var actionLink = node('a', 'button button-outline button-small', 'Chi tiết');
            actionLink.href = 'tasks.php';

            row.appendChild(info);
            row.appendChild(actionLink);
            list.appendChild(row);
        });
    }

    function renderRecentLogs() {
        var list = document.getElementById('workerRecentLogsList');
        var empty = document.getElementById('workerRecentLogsEmpty');
        var activities = (data && Array.isArray(data.activity)) ? data.activity : [];

        var progressLogs = activities.filter(function (item) {
            return item.hanh_dong === 'REPORT_PROGRESS';
        });
        var logsToShow = (progressLogs.length ? progressLogs : activities).slice(0, 5);

        setTextIfPresent('workerRecentLogsCount', logsToShow.length);
        if (!list) return;
        list.replaceChildren();

        if (!logsToShow.length) {
            if (empty) empty.hidden = false;
            return;
        }
        if (empty) empty.hidden = true;

        logsToShow.forEach(function (item) {
            var row = node('div', 'overview-entity-item');
            var info = node('div');
            info.appendChild(node('strong', '', activityLabel(item.hanh_dong) + ' · ' + (item.ma_doi_tuong || item.loai_doi_tuong || '—')));
            info.appendChild(node('p', '', item.chi_tiet || 'Đã ghi nhận trong ca làm việc'));

            var time = node('small', '', formatDateTime(item.thoi_gian));

            row.appendChild(info);
            row.appendChild(time);
            list.appendChild(row);
        });
    }

    function render() {
        csrfToken = data.csrf_token || '';
        renderAttendance();
        renderAvailableOrders();
        renderMyOrders();
        renderActivity();
        renderRunningTasks();
        renderRecentLogs();
        var today = data.today || {};
        setTextIfPresent('todayGood', Number(today.good_units || 0).toLocaleString('vi-VN'));
        setTextIfPresent('todayScrap', Number(today.scrap_units || 0).toLocaleString('vi-VN'));
        var attendanceShift = document.getElementById('attendanceShift');
        if (attendanceShift) {
            var attendanceList = Array.isArray(data.attendance) ? data.attendance : [];
            var myOrdersList = Array.isArray(data.my_orders) ? data.my_orders : [];
            var openAttendance = attendanceList.find(function (item) { return !item.gio_ket_thuc; });
            var assignedOrder = myOrdersList.find(function (order) { return order.ca_lam_viec; });
            attendanceShift.value = openAttendance
                ? openAttendance.ca_lam_viec
                : (assignedOrder ? assignedOrder.ca_lam_viec : 'SANG');
        }
    }

    function load() {
        if (errorBox) errorBox.hidden = true;
        api(null).then(function (result) {
            data = result;
            render();
        }).catch(function (error) {
            if (errorBox) {
                errorBox.hidden = false;
                errorBox.textContent = error.message || 'Không thể tải dữ liệu sản xuất.';
            }
        });
    }

    function submitAction(payload, button) {
        if (button) button.disabled = true;
        api(payload).then(function (result) {
            if (noticeBox) {
                noticeBox.textContent = result.message;
                noticeBox.hidden = false;
            }
            load();
        }).catch(function (error) {
            if (error.status === 409) {
                showToast('Trạng thái lệnh vừa thay đổi; danh sách đang được làm mới.');
                load();
                return;
            }
            showToast(error.message);
        }).finally(function () {
            if (button) button.disabled = false;
        });
    }

    var statusFilterEl = document.getElementById('filterStatusSelect');
    var dateFilterEl = document.getElementById('filterDateInput');
    var resetFilterBtn = document.getElementById('resetAvailableFilter');

    if (statusFilterEl) {
        statusFilterEl.addEventListener('change', function () {
            if (data) renderAvailableOrders();
        });
    }
    if (dateFilterEl) {
        dateFilterEl.addEventListener('change', function () {
            if (data) renderAvailableOrders();
        });
    }
    if (resetFilterBtn) {
        resetFilterBtn.addEventListener('click', function () {
            if (statusFilterEl) statusFilterEl.value = '';
            if (dateFilterEl) dateFilterEl.value = '';
            if (data) renderAvailableOrders();
        });
    }

    var taskSearchEl = document.getElementById('filterTaskSearchInput');
    var taskStatusEl = document.getElementById('filterTaskStatusSelect');
    var taskShiftEl = document.getElementById('filterTaskShiftSelect');
    var resetTaskFilterBtn = document.getElementById('resetTaskFilter');

    function handleTaskFilterChange() {
        myOrdersPage = 1;
        if (data) renderMyOrders();
    }

    if (taskSearchEl) taskSearchEl.addEventListener('input', handleTaskFilterChange);
    if (taskStatusEl) taskStatusEl.addEventListener('change', handleTaskFilterChange);
    if (taskShiftEl) taskShiftEl.addEventListener('change', handleTaskFilterChange);
    if (resetTaskFilterBtn) {
        resetTaskFilterBtn.addEventListener('click', function () {
            if (taskSearchEl) taskSearchEl.value = '';
            if (taskStatusEl) taskStatusEl.value = '';
            if (taskShiftEl) taskShiftEl.value = '';
            myOrdersPage = 1;
            if (data) renderMyOrders();
        });
    }

    var actSearchEl = document.getElementById('filterActivitySearchInput');
    var actActionEl = document.getElementById('filterActivityActionSelect');
    var actDateEl = document.getElementById('filterActivityDateInput');
    var resetActFilterBtn = document.getElementById('resetActivityFilter');

    function handleActivityFilterChange() {
        activityPage = 1;
        if (data) renderActivity();
    }

    if (actSearchEl) actSearchEl.addEventListener('input', handleActivityFilterChange);
    if (actActionEl) actActionEl.addEventListener('change', handleActivityFilterChange);
    if (actDateEl) actDateEl.addEventListener('change', handleActivityFilterChange);
    if (resetActFilterBtn) {
        resetActFilterBtn.addEventListener('click', function () {
            if (actSearchEl) actSearchEl.value = '';
            if (actActionEl) actActionEl.value = '';
            if (actDateEl) actDateEl.value = '';
            activityPage = 1;
            if (data) renderActivity();
        });
    }

    document.addEventListener('click', function (event) {
        var pageButton = event.target.closest('[data-my-orders-page]');
        if (pageButton) {
            myOrdersPage = Number(pageButton.dataset.myOrdersPage) || 1;
            if (data) renderMyOrders();
            var panel = document.querySelector('.worker-page-panel');
            if (panel) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }
        var actPageBtn = event.target.closest('[data-activity-page]');
        if (actPageBtn) {
            activityPage = Number(actPageBtn.dataset.activityPage) || 1;
            if (data) renderActivity();
            var actPanel = document.querySelector('.worker-activity');
            if (actPanel) actPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }
        var acceptButton = event.target.closest('[data-accept-order]');
        if (acceptButton) {
            submitAction({ action: 'accept_order', order_id: acceptButton.dataset.acceptOrder }, acceptButton);
            return;
        }
        var attendanceButton = event.target.closest('[data-attendance]');
        if (attendanceButton) {
            var shiftEl = document.getElementById('attendanceShift');
            submitAction({
                action: attendanceButton.dataset.attendance,
                shift: shiftEl ? shiftEl.value : 'SANG'
            }, attendanceButton);
        }
    });

    document.addEventListener('submit', function (event) {
        var form = event.target.closest('form[data-progress-order]');
        if (!form) return;
        event.preventDefault();
        var fields = new FormData(form);
        var button = form.querySelector('button[type="submit"]');
        var goodUnits = Number(fields.get('good_units'));
        var scrapUnits = Number(fields.get('scrap_units'));
        var remaining = Number(form.dataset.remaining) || 0;
        var reportedTotal = goodUnits + scrapUnits;
        if (reportedTotal > remaining) {
            showToast(
                'Lệnh ' + form.dataset.progressOrder + ' còn ' + formatQuantity(remaining)
                + ' sản phẩm; bạn nhập thêm ' + formatQuantity(reportedTotal)
                + ' (đạt ' + formatQuantity(goodUnits)
                + ' + phế phẩm ' + formatQuantity(scrapUnits) + ').'
            );
            return;
        }
        submitAction({
            action: 'save_progress',
            order_id: form.dataset.progressOrder,
            good_units: String(fields.get('good_units')),
            scrap_units: String(fields.get('scrap_units')),
            shift: String(fields.get('shift')),
            note: String(fields.get('note')).trim()
        }, button);
    });

    var refreshBtn = document.getElementById('refreshWorker');
    if (refreshBtn) refreshBtn.addEventListener('click', load);
    load();
});