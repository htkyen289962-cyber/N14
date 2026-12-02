document.addEventListener('DOMContentLoaded', function () {
    var csrfToken = '';
    var data = null;
    var toastTimer;
    var errorBox = document.getElementById('loadError');
    var noticeBox = document.getElementById('loadNotice');
    var toast = document.getElementById('toast');
    var shiftLabels = { SANG: 'Ca sáng', CHIEU: 'Ca chiều', DEM: 'Ca đêm' };

    function showToast(message) {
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

    function renderAttendance() {
        var list = document.getElementById('attendanceList');
        if (list) list.replaceChildren();
        var openShift = null;
        data.attendance.forEach(function (item) {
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
            : (data.attendance.length ? 'Bạn đã hoàn thành các ca đã chấm công hôm nay.' : 'Hôm nay bạn chưa bắt đầu ca làm việc.'));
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
        setTextIfPresent('workerAvailableCount', data.available_orders.length);
        setTextIfPresent('availableCount', data.available_orders.length);
        if (!list) return;
        list.replaceChildren();
        if (!data.available_orders.length) {
            list.appendChild(node('div', 'worker-empty', 'Hiện không có lệnh nào có thể nhận.'));
            return;
        }
        data.available_orders.forEach(function (order) {
            var card = node('article', 'worker-order-card');
            var meta = node('div', 'worker-order-meta');
            meta.appendChild(node('span', '', 'Số lượng: ' + Number(order.so_luong_xuat).toLocaleString('vi-VN')));
            meta.appendChild(node('span', '', 'Hạn: ' + formatDate(order.han_hoan_thanh)));
            card.appendChild(orderHeading(order));
            card.appendChild(meta);
            var button = node('button', 'button button-primary', 'Nhận lệnh');
            button.type = 'button';
            button.dataset.acceptOrder = order.ma_lenh;
            card.appendChild(button);
            list.appendChild(card);
        });
    }

    function renderMyOrders() {
        var list = document.getElementById('myOrders');
        setTextIfPresent('workerActiveCount', data.my_orders.length);
        setTextIfPresent('activeCount', data.my_orders.length);
        if (!list) return;
        list.replaceChildren();
        if (!data.my_orders.length) {
            list.appendChild(node('div', 'worker-empty', 'Bạn chưa nhận lệnh sản xuất nào.'));
            return;
        }
        data.my_orders.forEach(function (order) {
            var card = node('article', 'worker-order-card');
            var target = Number(order.so_luong_xuat) || 0;
            var good = Number(order.good_units) || 0;
            var scrap = Number(order.scrap_units) || 0;
            var loss = Number(order.loss_units) || 0;
            var total = good + scrap + loss;
            var remaining = Math.max(0, target - total);
            var ratio = target > 0 ? Math.min(100, total / target * 100) : 0;
            var normalizedStatus = String(order.trang_thai || '').toLowerCase().replace(/[\s_]/g, '');
            var canReportProgress = ['đangthựchiện', 'dangthuchien', 'inprogress'].indexOf(normalizedStatus) !== -1;
            var canReportIncident = canReportProgress || ['tạmdừng', 'tamngung', 'paused'].indexOf(normalizedStatus) !== -1;
            var meta = node('div', 'worker-order-meta');
            meta.appendChild(node('strong', '', 'Trạng thái: ' + order.trang_thai));
            meta.appendChild(node('span', '', 'Đạt: ' + formatQuantity(good)));
            meta.appendChild(node('span', '', 'Phế phẩm: ' + formatQuantity(scrap)));
            meta.appendChild(node('span', '', 'Hao hụt: ' + formatQuantity(loss)));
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
            form.appendChild(makeNumberField('Hao hụt', 'loss_units', target));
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
            if (!canReportProgress) {
                Array.prototype.forEach.call(form.elements, function (element) { element.disabled = true; });
            }

            var incidentForm = node('form', 'progress-form');
            incidentForm.dataset.incidentOrder = order.ma_lenh;
            var incidentType = node('label', '', 'Loại sự cố');
            var incidentSelect = node('select');
            incidentSelect.name = 'incident_type';
            [
                ['Thiết bị', 'Sự cố thiết bị'],
                ['Vật tư', 'Thiếu/hỏng vật tư'],
                ['Chất lượng', 'Sự cố chất lượng'],
                ['An toàn', 'Sự cố an toàn'],
                ['Khác', 'Khác']
            ].forEach(function (choice) {
                var option = node('option', '', choice[1]);
                option.value = choice[0];
                incidentSelect.appendChild(option);
            });
            incidentType.appendChild(incidentSelect);
            var downtime = node('label', '', 'Thời gian dừng máy (phút)');
            var downtimeInput = node('input');
            downtimeInput.type = 'number';
            downtimeInput.name = 'downtime_minutes';
            downtimeInput.min = '0';
            downtimeInput.max = '10080';
            downtimeInput.value = '0';
            downtime.appendChild(downtimeInput);
            var incidentNote = node('label', 'note-field', 'Mô tả sự cố');
            var incidentDescription = node('textarea');
            incidentDescription.name = 'description';
            incidentDescription.maxLength = 2000;
            incidentDescription.required = true;
            incidentNote.appendChild(incidentDescription);
            incidentForm.appendChild(incidentType);
            incidentForm.appendChild(downtime);
            incidentForm.appendChild(incidentNote);
            var incidentSubmit = node('button', 'button button-outline', 'Báo sự cố');
            incidentSubmit.type = 'submit';
            incidentForm.appendChild(incidentSubmit);
            if (!canReportIncident) {
                Array.prototype.forEach.call(incidentForm.elements, function (element) { element.disabled = true; });
            }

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
            card.appendChild(incidentForm);
            list.appendChild(card);
        });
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
        var select = node('select');
        var assignedShift = order.ca_lam_viec;
        select.name = assignedShift ? 'shift_display' : 'shift';
        [
            ['Ca sáng', 'Ca sáng'],
            ['Ca chiều', 'Ca chiều'],
            ['Ca đêm', 'Ca đêm']
        ].forEach(function (item) {
            var option = node('option', '', item[1]);
            option.value = item[0];
            select.appendChild(option);
        });
        if (assignedShift && shiftLabels[assignedShift]) {
            select.value = shiftLabels[assignedShift];
            select.disabled = true;
            var hiddenShift = node('input');
            hiddenShift.type = 'hidden';
            hiddenShift.name = 'shift';
            hiddenShift.value = shiftLabels[assignedShift];
            label.appendChild(select);
            label.appendChild(hiddenShift);
            return label;
        }
        label.appendChild(select);
        return label;
    }

    function renderActivity() {
        var list = document.getElementById('activityList');
        setTextIfPresent('activityCount', data.activity.length);
        if (!list) return;
        list.replaceChildren();
        if (!data.activity.length) {
            list.appendChild(node('div', 'worker-empty', 'Chưa có hoạt động nào được ghi nhận.'));
            return;
        }
        data.activity.forEach(function (item) {
            var entry = node('article', 'worker-log');
            entry.appendChild(node('strong', '', activityLabel(item.hanh_dong) + ' · ' + (item.ma_doi_tuong || item.loai_doi_tuong)));
            entry.appendChild(node('p', '', item.chi_tiet || ''));
            var time = node('time', '', formatDateTime(item.thoi_gian));
            entry.appendChild(time);
            list.appendChild(entry);
        });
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

    function render() {
        csrfToken = data.csrf_token;
        renderAttendance();
        renderAvailableOrders();
        renderMyOrders();
        renderActivity();
        setTextIfPresent('todayGood', Number(data.today.good_units || 0).toLocaleString('vi-VN'));
        setTextIfPresent('todayScrap', Number(data.today.scrap_units || 0).toLocaleString('vi-VN'));
        var attendanceShift = document.getElementById('attendanceShift');
        if (attendanceShift) {
            var openAttendance = data.attendance.find(function (item) { return !item.gio_ket_thuc; });
            var assignedOrder = data.my_orders.find(function (order) { return order.ca_lam_viec; });
            attendanceShift.value = openAttendance
                ? openAttendance.ca_lam_viec
                : (assignedOrder ? assignedOrder.ca_lam_viec : 'SANG');
        }
    }

    function load() {
        errorBox.hidden = true;
        api(null).then(function (result) {
            data = result;
            render();
        }).catch(function (error) {
            errorBox.hidden = false;
            errorBox.textContent = error.message || 'Không thể tải dữ liệu sản xuất.';
        });
    }

    function submitAction(payload, button) {
        button.disabled = true;
        api(payload).then(function (result) {
            noticeBox.textContent = result.message;
            noticeBox.hidden = false;
            load();
        }).catch(function (error) {
            if (error.status === 409) {
                showToast('Trạng thái lệnh vừa thay đổi; danh sách đang được làm mới.');
                load();
                return;
            }
            showToast(error.message);
        }).finally(function () {
            button.disabled = false;
        });
    }

    document.addEventListener('click', function (event) {
        var acceptButton = event.target.closest('[data-accept-order]');
        if (acceptButton) {
            submitAction({ action: 'accept_order', order_id: acceptButton.dataset.acceptOrder }, acceptButton);
            return;
        }
        var attendanceButton = event.target.closest('[data-attendance]');
        if (attendanceButton) {
            submitAction({
                action: attendanceButton.dataset.attendance,
                shift: document.getElementById('attendanceShift').value
            }, attendanceButton);
        }
    });

    document.addEventListener('submit', function (event) {
        var form = event.target.closest('form[data-progress-order]');
        var incidentForm = event.target.closest('form[data-incident-order]');
        if (!form && !incidentForm) return;
        event.preventDefault();
        if (incidentForm) {
            var incidentFields = new FormData(incidentForm);
            submitAction({
                action: 'report_incident',
                order_id: incidentForm.dataset.incidentOrder,
                incident_type: String(incidentFields.get('incident_type')),
                downtime_minutes: String(incidentFields.get('downtime_minutes')),
                description: String(incidentFields.get('description')).trim()
            }, incidentForm.querySelector('button[type="submit"]'));
            return;
        }
        var fields = new FormData(form);
        var button = form.querySelector('button[type="submit"]');
        var goodUnits = Number(fields.get('good_units'));
        var scrapUnits = Number(fields.get('scrap_units'));
        var lossUnits = Number(fields.get('loss_units'));
        var remaining = Number(form.dataset.remaining) || 0;
        var reportedTotal = goodUnits + scrapUnits + lossUnits;
        if (reportedTotal > remaining) {
            showToast('Tổng đạt + phế phẩm + hao hụt vượt số lượng còn lại ' + formatQuantity(remaining) + '.');
            return;
        }
        submitAction({
            action: 'save_progress',
            order_id: form.dataset.progressOrder,
            good_units: String(fields.get('good_units')),
            scrap_units: String(fields.get('scrap_units')),
            loss_units: String(fields.get('loss_units')),
            shift: String(fields.get('shift')),
            note: String(fields.get('note')).trim()
        }, button);
    });

    document.getElementById('refreshWorker').addEventListener('click', load);
    load();
});
