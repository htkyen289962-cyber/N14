document.addEventListener('DOMContentLoaded', function () {
    var errorBox = document.getElementById('loadError');
    var chart = document.getElementById('reportChart');
    var rows = document.getElementById('reportRows');
    var monthSelect = document.getElementById('reportMonthSelect');
    var reportMode = 'quantity';
    var reportData = null;

    function number(value) {
        return (Number(value) || 0).toLocaleString('vi-VN', { maximumFractionDigits: 1 });
    }

    function setText(id, value) {
        var element = document.getElementById(id);
        if (element) element.textContent = String(value);
    }

    function addLegend(label, className) {
        var entry = document.createElement('span');
        var icon = document.createElement('i');
        icon.className = className;
        entry.appendChild(icon);
        entry.appendChild(document.createTextNode(label));
        document.getElementById('reportLegend').appendChild(entry);
    }

    function renderChart(months) {
        chart.replaceChildren();
        document.getElementById('reportLegend').replaceChildren();
        if (reportMode === 'quantity') {
            setText('reportChartTitle', 'Sản lượng theo tháng');
            addLegend('Kế hoạch', 'legend-plan');
            addLegend('Thực tế', 'legend-actual');
        } else if (reportMode === 'quality') {
            setText('reportChartTitle', 'Chất lượng sản xuất');
            addLegend('Sản phẩm đạt', 'legend-good');
            addLegend('Phế phẩm', 'legend-scrap');
        } else {
            setText('reportChartTitle', 'Hiệu suất theo tháng');
            addLegend('Tiến độ thực hiện', 'legend-actual');
        }

        var maximum = months.reduce(function (currentMax, month) {
            var actual = Number(month.good_units) + Number(month.scrap_units);
            if (reportMode === 'efficiency') {
                var rate = Number(month.planned_units) > 0 ? actual / Number(month.planned_units) * 100 : 0;
                return Math.max(currentMax, rate);
            }
            return Math.max(currentMax, Number(month.planned_units) || 0, actual || 0);
        }, 0);

        months.forEach(function (month) {
            var planned = Number(month.planned_units) || 0;
            var good = Number(month.good_units) || 0;
            var scrap = Number(month.scrap_units) || 0;
            var actual = good + scrap;
            var column = document.createElement('div');
            var value = document.createElement('span');
            var track = document.createElement('div');
            var label = document.createElement('span');
            column.className = 'report-chart-column';
            value.className = 'report-chart-value';
            track.className = 'report-chart-track';
            label.className = 'report-chart-label';
            label.textContent = month.label;

            if (reportMode === 'quantity') {
                value.textContent = actual ? number(actual) : '—';
                track.classList.add('report-chart-pair');
                var plannedBar = document.createElement('span');
                var actualBar = document.createElement('span');
                plannedBar.className = 'report-plan-bar';
                actualBar.className = 'report-actual-bar';
                plannedBar.style.height = maximum > 0 ? (planned / maximum * 100) + '%' : '0%';
                actualBar.style.height = maximum > 0 ? (actual / maximum * 100) + '%' : '0%';
                plannedBar.title = 'Kế hoạch: ' + number(planned);
                actualBar.title = 'Thực tế: ' + number(actual);
                track.appendChild(plannedBar);
                track.appendChild(actualBar);
            } else if (reportMode === 'quality') {
                value.textContent = actual ? number(actual) : '—';
                var stack = document.createElement('div');
                var goodBar = document.createElement('span');
                var scrapBar = document.createElement('span');
                stack.className = 'report-chart-stack';
                stack.style.height = maximum > 0 && actual > 0 ? (actual / maximum * 100) + '%' : '0%';
                stack.title = month.label + ': đạt ' + number(good) + ', phế phẩm ' + number(scrap);
                goodBar.className = 'report-good-bar';
                scrapBar.className = 'report-scrap-bar';
                goodBar.style.height = actual > 0 ? (good / actual * 100) + '%' : '0%';
                scrapBar.style.height = actual > 0 ? (scrap / actual * 100) + '%' : '0%';
                stack.appendChild(goodBar);
                stack.appendChild(scrapBar);
                track.appendChild(stack);
            } else {
                var rate = planned > 0 ? actual / planned * 100 : 0;
                value.textContent = planned > 0 ? number(rate) + '%' : '—';
                var rateBar = document.createElement('span');
                rateBar.className = 'report-actual-bar';
                rateBar.style.height = maximum > 0 ? (rate / maximum * 100) + '%' : '0%';
                rateBar.title = 'Tiến độ: ' + number(rate) + '%';
                track.classList.add('report-chart-pair');
                track.appendChild(rateBar);
            }

            column.appendChild(value);
            column.appendChild(track);
            column.appendChild(label);
            chart.appendChild(column);
        });
    }

    function renderTable(months) {
        rows.replaceChildren();
        months.forEach(function (month) {
            var good = Number(month.good_units) || 0;
            var scrap = Number(month.scrap_units) || 0;
            var actual = good + scrap;
            var planned = Number(month.planned_units) || 0;
            var progress = planned > 0 ? number(actual / planned * 100) + '%' : '—';
            var row = document.createElement('tr');
            [month.label, number(planned), number(good), number(scrap), number(actual), progress].forEach(function (value) {
                var cell = document.createElement('td');
                cell.textContent = value;
                row.appendChild(cell);
            });
            rows.appendChild(row);
        });
    }

    function statusLabel(value) {
        var labels = {
            'Chờ duyệt': 'Chờ duyệt',
            'Chờ thực hiện': 'Chờ thực hiện',
            'Dang thuc hien': 'Đang thực hiện',
            'Đang thực hiện': 'Đang thực hiện',
            'Hoan thanh': 'Hoàn thành',
            'Hoàn thành': 'Hoàn thành',
            'Tu choi': 'Từ chối',
            'Từ chối': 'Từ chối',
            'Huy': 'Đã hủy'
        };
        return labels[String(value || '')] || value || 'Chưa cập nhật';
    }

    function renderOrderStatus(items) {
        var donut = document.getElementById('orderStatusDonut');
        var legend = document.getElementById('orderStatusLegend');
        legend.replaceChildren();
        var total = items.reduce(function (sum, item) {
            return sum + (Number(item.order_count) || 0);
        }, 0);
        setText('orderStatusTotal', number(total));

        var colors = ['#40567c', '#4d84e8', '#16794a', '#f3a277', '#b42332', '#95a3b8'];
        var start = 0;
        var segments = [];
        items.forEach(function (item, index) {
            var count = Number(item.order_count) || 0;
            var end = total > 0 ? start + count / total * 100 : 0;
            segments.push(colors[index % colors.length] + ' ' + start + '% ' + end + '%');
            start = end;
            var row = document.createElement('div');
            var dot = document.createElement('i');
            dot.style.background = colors[index % colors.length];
            var label = document.createElement('span');
            label.textContent = statusLabel(item.trang_thai);
            var value = document.createElement('strong');
            value.textContent = number(count);
            row.appendChild(dot);
            row.appendChild(label);
            row.appendChild(value);
            legend.appendChild(row);
        });
        donut.style.background = total > 0
            ? (items.length === 1
                ? 'conic-gradient(' + colors[0] + ' 0 100%)'
                : 'conic-gradient(' + segments.join(', ') + ')')
            : 'conic-gradient(#dfe4ed 0 100%)';
    }

    function renderWorkerPerformance(items) {
        var list = document.getElementById('workerPerformance');
        list.replaceChildren();
        if (!items.length) {
            var empty = document.createElement('div');
            empty.className = 'worker-empty';
            empty.textContent = 'Chưa có dữ liệu ghi nhận trong tháng.';
            list.appendChild(empty);
            return;
        }
        items.forEach(function (item) {
            var good = Number(item.good_units) || 0;
            var scrap = Number(item.scrap_units) || 0;
            var total = good + scrap;
            var defectRate = total > 0 ? scrap / total * 100 : 0;
            var row = document.createElement('div');
            row.className = 'worker-performance-row';
            var name = document.createElement('strong');
            name.textContent = item.ho_ten || item.ma_nguoi_dung;
            var code = document.createElement('span');
            code.textContent = item.ma_nguoi_dung + ' · ' + number(item.order_count) + ' lệnh';
            var values = document.createElement('div');
            values.className = 'worker-performance-values';
            var goodValue = document.createElement('span');
            goodValue.textContent = 'Đạt ' + number(good);
            var defectValue = document.createElement('span');
            defectValue.textContent = 'Lỗi ' + number(defectRate) + '%';
            values.appendChild(goodValue);
            values.appendChild(defectValue);
            row.appendChild(name);
            row.appendChild(code);
            row.appendChild(values);
            list.appendChild(row);
        });
    }

    function loadReport() {
        errorBox.hidden = true;
        setText('reportStatus', 'Đang tải...');
        var query = monthSelect.value ? '?month=' + encodeURIComponent(monthSelect.value) : '';
        fetch('reports_api.php' + query, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        }).then(function (response) {
            return response.text().then(function (body) {
                var data;
                try {
                    data = JSON.parse(body);
                } catch (error) {
                    throw new Error('API báo cáo không trả về JSON. Hãy kiểm tra nhật ký PHP.');
                }
                if (!response.ok) {
                    var apiError = new Error(data.error || 'Không thể tải báo cáo sản xuất.');
                    apiError.status = response.status;
                    throw apiError;
                }
                return data;
            });
        }).then(function (data) {
            reportData = data;
            var current = data.current_month;
            monthSelect.value = data.selected_month;
            setText('reportMonth', current.label);
            setText('reportGoodUnits', number(current.good_units));
            setText('reportScrapUnits', number(current.scrap_units));
            setText('reportDefectRate', current.defect_rate === null ? '—' : current.defect_rate + '%');
            setText('reportSixMonthGood', number(data.six_month_totals.good_units));
            setText('reportPeriod', 'Từ ' + data.months[0].label + ' đến ' + data.months[data.months.length - 1].label);
            setText('reportStatus', 'Đã cập nhật');
            renderChart(data.months);
            renderTable(data.months);
            renderOrderStatus(data.order_status || []);
            renderWorkerPerformance(data.worker_performance || []);
        }).catch(function (error) {
            errorBox.hidden = false;
            errorBox.textContent = error.message || 'Không thể tải báo cáo sản xuất.';
            if (error.status === 401) {
                var loginLink = document.createElement('a');
                loginLink.href = '../auth/login.php';
                loginLink.className = 'error-link';
                loginLink.textContent = ' Đăng nhập lại';
                errorBox.appendChild(loginLink);
            }
            setText('reportStatus', 'Không tải được dữ liệu');
        });
    }

    var today = new Date();
    monthSelect.value = [today.getFullYear(), String(today.getMonth() + 1).padStart(2, '0')].join('-');
    document.getElementById('refreshReport').addEventListener('click', loadReport);
    monthSelect.addEventListener('change', loadReport);
    document.querySelectorAll('[data-report-mode]').forEach(function (button) {
        button.addEventListener('click', function () {
            reportMode = button.dataset.reportMode;
            document.querySelectorAll('[data-report-mode]').forEach(function (item) {
                var selected = item === button;
                item.classList.toggle('active', selected);
                item.setAttribute('aria-selected', selected ? 'true' : 'false');
            });
            if (reportData) renderChart(reportData.months);
        });
    });

    loadReport();
});
