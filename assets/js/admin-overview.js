document.addEventListener('DOMContentLoaded', function () {
    var errorBox = document.getElementById('loadError');
    var status = document.getElementById('overviewStatus');
    var chart = document.getElementById('overviewProductionChart');
    var monthSelect = document.getElementById('overviewMonthSelect');

    function setText(id, value) {
        var element = document.getElementById(id);
        if (element) element.textContent = String(value);
    }

    function formatNumber(value) {
        return (Number(value) || 0).toLocaleString('vi-VN', { maximumFractionDigits: 1 });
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

    function loadOverview() {
        errorBox.hidden = true;
        var reportUrl = 'reports_api.php?month=' + encodeURIComponent(monthSelect.value);
        Promise.all([fetchJson('api.php'), fetchJson(reportUrl)])
            .then(function (results) {
                var adminData = results[0];
                var report = results[1];
                var current = report.current_month;
                monthSelect.value = report.selected_month;
                setText('overviewOrderCount', adminData.stats.total_orders);
                setText('overviewActualUnits', formatNumber(current.total_units));
                setText('overviewProgress', current.progress_percent === null ? '—' : current.progress_percent + '%');
                setText('overviewDefectRate', current.defect_rate === null ? '—' : current.defect_rate + '%');
                setText('overviewQualityMonth', 'Tháng ' + current.label);
                setText('workflowPending', adminData.stats.pending);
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
    loadOverview();
});
