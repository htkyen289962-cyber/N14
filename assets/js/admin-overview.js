document.addEventListener('DOMContentLoaded', function () {
    var errorBox = document.getElementById('loadError');
    var status = document.getElementById('overviewStatus');
    var chart = document.getElementById('overviewProductionChart');
    var monthSelect = document.getElementById('overviewMonthSelect');
    var detailModal = document.getElementById('overviewDetailModal');
    var detailTitle = document.getElementById('overviewDetailTitle');
    var detailSubtitle = document.getElementById('overviewDetailSubtitle');
    var detailError = document.getElementById('overviewDetailError');
    var detailFields = document.getElementById('overviewDetailFields');
    var detailItemsSection = document.getElementById('overviewDetailItemsSection');
    var detailItemsTitle = document.getElementById('overviewDetailItemsTitle');
    var detailItems = document.getElementById('overviewDetailItems');
    var detailNoItems = document.getElementById('overviewDetailNoItems');
    var latestDetailRequest = 0;

    function setText(id, value) {
        var element = document.getElementById(id);
        if (element) element.textContent = String(value);
    }

    function formatNumber(value) {
        return (Number(value) || 0).toLocaleString('vi-VN', { maximumFractionDigits: 1 });
    }

    function formatDate(value) {
        if (!value) return '—';
        var match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
        return match ? match[3] + '/' + match[2] + '/' + match[1] : String(value);
    }

    function fetchJson(url) {
        return fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (response) {
                return response.text().then(function (body) {
                    var data;
                    try {
                        data = JSON.parse(body);
                    } catch (error) {
                        throw new Error('API không trả về JSON. Hãy kiểm tra nhật ký PHP/XAMPP.');
                    }
                    if (!response.ok) {
                        var apiError = new Error(data.error || 'Không thể tải dữ liệu tổng quan.');
                        apiError.status = response.status;
                        throw apiError;
                    }
                    return data;
                });
            });
    }

    function renderProductionChart(months) {
        chart.replaceChildren();
        var max = months.reduce(function (currentMax, month) {
            var actual = Number(month.good_units) + Number(month.scrap_units);
            return Math.max(currentMax, Number(month.planned_units) || 0, actual || 0);
        }, 0);

        months.forEach(function (month) {
            var planned = Number(month.planned_units) || 0;
            var actual = (Number(month.good_units) || 0) + (Number(month.scrap_units) || 0);
            var column = document.createElement('div');
            var values = document.createElement('span');
            var track = document.createElement('div');
            var plannedBar = document.createElement('span');
            var actualBar = document.createElement('span');
            var label = document.createElement('span');
            column.className = 'overview-chart-column';
            values.className = 'overview-chart-value';
            values.textContent = actual ? formatNumber(actual) : '—';
            track.className = 'overview-chart-track';
            plannedBar.className = 'overview-plan-bar';
            actualBar.className = 'overview-actual-bar';
            plannedBar.style.height = max > 0 ? Math.max(planned > 0 ? 2 : 0, planned / max * 100) + '%' : '0%';
            actualBar.style.height = max > 0 ? Math.max(actual > 0 ? 2 : 0, actual / max * 100) + '%' : '0%';
            plannedBar.title = 'Kế hoạch: ' + formatNumber(planned);
            actualBar.title = 'Thực tế: ' + formatNumber(actual);
            label.className = 'overview-chart-label';
            label.textContent = month.label;
            track.appendChild(plannedBar);
            track.appendChild(actualBar);
            column.appendChild(values);
            column.appendChild(track);
            column.appendChild(label);
            chart.appendChild(column);
        });
    }

    function renderQuality(currentMonth) {
        var total = Number(currentMonth.total_units) || 0;
        var good = Number(currentMonth.good_units) || 0;
        var scrap = Number(currentMonth.scrap_units) || 0;
        var goodRate = total > 0 ? Math.round((good / total) * 1000) / 10 : 0;
        var donut = document.getElementById('overviewQualityDonut');
        donut.style.background = total > 0
            ? 'conic-gradient(#4d84e8 0 ' + goodRate + '%, #f3a277 ' + goodRate + '% 100%)'
            : 'conic-gradient(#dfe4ed 0 100%)';
        setText('overviewGoodRate', total > 0 ? goodRate + '%' : '—');
        setText('overviewGoodLegend', (total > 0 ? goodRate + '%' : '—') + ' · ' + formatNumber(good));
        setText('overviewScrapLegend', (total > 0 ? (100 - goodRate).toFixed(1) + '%' : '—') + ' · ' + formatNumber(scrap));
    }

    function renderOverviewLists(users, orders) {
        var employees = users.filter(function (user) {
            return user.ma_vai_tro !== 'VT01' && user.trang_thai === 'ACTIVE';
        }).sort(function (left, right) {
            return left.ho_ten.localeCompare(right.ho_ten, 'vi');
        });
        var employeeList = document.getElementById('overviewEmployeeList');
        var employeeEmpty = document.getElementById('overviewEmployeeEmpty');
        employeeList.replaceChildren();
        setText('overviewEmployeeCount', employees.length);
        employeeEmpty.hidden = employees.length > 0;
        employees.forEach(function (employee) {
            var row = document.createElement('button');
            var identity = document.createElement('div');
            var name = document.createElement('strong');
            var role = document.createElement('span');
            var userCode = document.createElement('small');
            row.type = 'button';
            row.className = 'overview-entity-row';
            row.dataset.overviewDetail = 'employee';
            row.dataset.recordId = employee.ma_nguoi_dung;
            row.setAttribute('aria-label', 'Xem thông tin nhân viên ' + (employee.ho_ten || employee.ma_nguoi_dung));
            identity.className = 'overview-entity-main';
            name.textContent = employee.ho_ten || 'Chưa có tên';
            role.textContent = employee.ten_vai_tro || 'Nhân viên';
            userCode.textContent = employee.ma_nguoi_dung;
            identity.appendChild(name);
            identity.appendChild(role);
            row.appendChild(identity);
            row.appendChild(userCode);
            employeeList.appendChild(row);
        });

        var orderList = document.getElementById('overviewRunningOrderList');
        var orderEmpty = document.getElementById('overviewRunningOrderEmpty');
        orderList.replaceChildren();
        setText('overviewRunningOrderCount', orders.length);
        orderEmpty.hidden = orders.length > 0;
        orders.forEach(function (order) {
            var row = document.createElement('button');
            var details = document.createElement('div');
            var orderHeading = document.createElement('strong');
            var meta = document.createElement('span');
            var statusBadge = document.createElement('small');
            row.type = 'button';
            row.className = 'overview-entity-row';
            row.dataset.overviewDetail = 'order';
            row.dataset.recordId = order.ma_lenh;
            row.setAttribute('aria-label', 'Xem chi tiết lệnh ' + order.ma_lenh);
            details.className = 'overview-entity-main';
            orderHeading.textContent = order.ma_lenh + ' · ' + (order.ten_sp || 'Chưa gắn sản phẩm');
            meta.textContent = 'Số lượng: ' + formatNumber(order.quantity) +
                (order.don_vi_tinh ? ' ' + order.don_vi_tinh : '') +
                ' · Hạn: ' + formatDate(order.due_date);
            statusBadge.className = 'overview-order-status';
            statusBadge.textContent = order.trang_thai || 'Đang thực hiện';
            details.appendChild(orderHeading);
            details.appendChild(meta);
            row.appendChild(details);
            row.appendChild(statusBadge);
            orderList.appendChild(row);
        });
    }

    function renderOverviewDetail(data, type) {
        var fields = Array.isArray(data.fields) ? data.fields : [];
        var items = Array.isArray(data.items) ? data.items : [];
        detailTitle.textContent = data.document && data.document.title
            ? data.document.title
            : 'Chi tiết';
        detailSubtitle.textContent = type === 'employee'
            ? 'Thông tin nhân viên và tình hình công việc hiện tại.'
            : 'Thông tin lệnh, tiến độ sản xuất và vật tư liên quan.';
        detailFields.replaceChildren();
        fields.forEach(function (field) {
            var wrapper = document.createElement('div');
            var label = document.createElement('span');
            var value = document.createElement('strong');
            wrapper.className = 'record-detail-field';
            label.textContent = field.label || '';
            value.textContent = field.value === null || field.value === undefined || field.value === ''
                ? '—'
                : String(field.value);
            wrapper.appendChild(label);
            wrapper.appendChild(value);
            detailFields.appendChild(wrapper);
        });

        detailItemsTitle.textContent = data.items_title ||
            (type === 'employee' ? 'Lệnh sản xuất đang được giao' : 'Vật tư theo lệnh/BOM');
        detailItems.replaceChildren();
        items.forEach(function (item) {
            var row = document.createElement('tr');
            [item.item_id, item.item_name, item.quantity, item.unit, item.note].forEach(function (value, index) {
                var cell = document.createElement('td');
                cell.textContent = value === null || value === undefined || value === ''
                    ? '—'
                    : index === 2 ? formatNumber(value) : String(value);
                row.appendChild(cell);
            });
            detailItems.appendChild(row);
        });
        detailNoItems.hidden = items.length > 0;
        detailNoItems.textContent = type === 'employee'
            ? 'Nhân viên hiện không được giao lệnh sản xuất đang thực hiện.'
            : 'Lệnh chưa có danh sách vật tư.';
        detailItemsSection.hidden = false;
    }

    function openOverviewDetail(type, recordId) {
        var requestId = ++latestDetailRequest;
        var url = type === 'employee'
            ? 'api.php?employee_id=' + encodeURIComponent(recordId)
            : 'records_api.php?resource=orders&detail=' + encodeURIComponent(recordId);
        detailError.hidden = true;
        detailFields.replaceChildren();
        detailFields.textContent = 'Đang tải thông tin hiện tại...';
        detailItemsSection.hidden = true;
        detailTitle.textContent = 'Đang tải chi tiết...';
        detailSubtitle.textContent = 'Vui lòng chờ trong giây lát.';
        if (!detailModal.open) detailModal.showModal();

        fetchJson(url)
            .then(function (data) {
                if (requestId !== latestDetailRequest) return;
                renderOverviewDetail(data, type);
            })
            .catch(function (error) {
                if (requestId !== latestDetailRequest) return;
                detailFields.replaceChildren();
                detailItemsSection.hidden = true;
                detailError.textContent = error.message || 'Không thể tải thông tin chi tiết.';
                detailError.hidden = false;
                detailTitle.textContent = 'Không thể tải chi tiết';
                detailSubtitle.textContent = 'Vui lòng thử lại sau.';
            });
    }

    function handleOverviewDetailClick(event) {
        var button = event.target.closest('button[data-overview-detail][data-record-id]');
        if (button) openOverviewDetail(button.dataset.overviewDetail, button.dataset.recordId);
    }

    function loadOverview() {
        errorBox.hidden = true;
        var reportUrl = 'reports_api.php?month=' + encodeURIComponent(monthSelect.value);
        Promise.all([fetchJson('api.php'), fetchJson(reportUrl)])
            .then(function (results) {
                var adminData = results[0];
                var report = results[1];
                var current = report.current_month;
                monthSelect.value = report.selected_month;
                renderOverviewLists(adminData.users || [], adminData.running_orders || []);
                setText('overviewOrderCount', adminData.stats.total_orders);
                setText('overviewActualUnits', formatNumber(current.total_units));
                setText('overviewProgress', current.progress_percent === null ? '—' : current.progress_percent + '%');
                setText('overviewDefectRate', current.defect_rate === null ? '—' : current.defect_rate + '%');
                setText('overviewQualityMonth', 'Tháng ' + current.label);
                renderProductionChart(report.months);
                renderQuality(current);
                setText('overviewStatus', 'Đã kết nối');
                status.classList.remove('offline');
            })
            .catch(function (error) {
                errorBox.hidden = false;
                errorBox.textContent = error.message || 'Không thể tải dữ liệu tổng quan.';
                if (error.status === 401) {
                    var loginLink = document.createElement('a');
                    loginLink.href = '../auth/login.php';
                    loginLink.textContent = ' Đăng nhập lại';
                    loginLink.className = 'error-link';
                    errorBox.appendChild(loginLink);
                }
                status.textContent = 'Không kết nối được';
                status.classList.add('offline');
            });
    }

    var today = new Date();
    monthSelect.value = [today.getFullYear(), String(today.getMonth() + 1).padStart(2, '0')].join('-');
    monthSelect.addEventListener('change', loadOverview);
    document.getElementById('overviewEmployeeList').addEventListener('click', handleOverviewDetailClick);
    document.getElementById('overviewRunningOrderList').addEventListener('click', handleOverviewDetailClick);
    document.getElementById('closeOverviewDetail').addEventListener('click', function () {
        detailModal.close();
    });
    detailModal.addEventListener('close', function () {
        latestDetailRequest += 1;
    });
    loadOverview();
});
