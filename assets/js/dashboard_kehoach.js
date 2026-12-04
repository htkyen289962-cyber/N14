document.addEventListener('DOMContentLoaded', function () {
    var planList = document.getElementById('v_active_plans');
    var shortageList = document.getElementById('v_shortage');
    var alertsBox = document.getElementById('v_alerts');
    var activitiesBox = document.getElementById('v_activities');
    var detailModal = document.getElementById('dashboardDetailModal');
    var detailTitle = document.getElementById('dashboardDetailTitle');
    var detailError = document.getElementById('dashboardDetailError');
    var detailBody = document.getElementById('dashboardDetailBody');
    var shortageMaterials = [];
    var latestDetailRequest = 0;

    function formatNumber(value) {
        var number = Number(value);
        return Number.isFinite(number)
            ? number.toLocaleString('vi-VN', { maximumFractionDigits: 2 })
            : '—';
    }

    function createElement(tag, className, text) {
        var element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined && text !== null) element.textContent = String(text);
        return element;
    }

    function enableRowDetails(row, type, id, material) {
        row.addEventListener('click', function () {
            openDetail(type, id, material);
        });
        row.addEventListener('keydown', function (event) {
            if (event.target !== row || (event.key !== 'Enter' && event.key !== ' ')) return;
            event.preventDefault();
            openDetail(type, id, material);
        });
    }

    function appendCell(row, value, options) {
        var cell = document.createElement('td');
        if (options && options.strong) {
            cell.appendChild(createElement('strong', '', value || '—'));
        } else {
            cell.textContent = value === null || value === undefined || value === '' ? '—' : String(value);
        }
        if (options && options.alignRight) cell.style.textAlign = 'right';
        row.appendChild(cell);
    }

    function appendEmptyRow(tbody, columnCount, message) {
        var row = document.createElement('tr');
        var cell = createElement('td', '', message);
        cell.colSpan = columnCount;
        cell.className = 'dashboard-detail-empty';
        row.appendChild(cell);
        tbody.appendChild(row);
    }

    function renderPlans(plans) {
        planList.replaceChildren();
        if (!plans.length) {
            appendEmptyRow(planList, 6, 'Chưa có kế hoạch nào');
            return;
        }

        plans.forEach(function (plan) {
            var row = document.createElement('tr');
            row.className = 'dashboard-selectable-row';
            row.dataset.detailType = 'plan';
            row.dataset.recordId = plan.ma_ke_hoach;
            row.tabIndex = 0;
            row.setAttribute('aria-label', 'Xem chi tiết kế hoạch ' + plan.ma_ke_hoach);
            enableRowDetails(row, 'plan', plan.ma_ke_hoach, null);
            var codeCell = document.createElement('td');
            var detailButton = createElement('button', 'dashboard-row-open', plan.ma_ke_hoach);
            detailButton.type = 'button';
            detailButton.setAttribute('aria-label', 'Chi tiết kế hoạch ' + plan.ma_ke_hoach);
            codeCell.appendChild(detailButton);
            row.appendChild(codeCell);
            appendCell(row, plan.ten_sp);
            appendCell(row, formatNumber(plan.so_luong), { alignRight: true });
            appendCell(row, plan.ngay_lap ? String(plan.ngay_lap).split(' ')[0] : '—');
            appendCell(row, plan.han_hoan_thanh);
            appendCell(row, plan.trang_thai);
            planList.appendChild(row);
        });
    }

    function renderShortages(materials) {
        shortageList.replaceChildren();
        if (!materials.length) {
            appendEmptyRow(shortageList, 6, 'Không có vật tư nào thiếu hụt');
            return;
        }

        materials.forEach(function (material) {
            var row = document.createElement('tr');
            row.className = 'dashboard-selectable-row';
            row.dataset.detailType = 'material';
            row.dataset.recordId = material.ma_vat_tu;
            row.tabIndex = 0;
            row.setAttribute('aria-label', 'Xem chi tiết vật tư ' + material.ten_vat_tu);
            enableRowDetails(row, 'material', material.ma_vat_tu, material);
            var codeCell = document.createElement('td');
            var detailButton = createElement('button', 'dashboard-row-open', material.ma_vat_tu);
            detailButton.type = 'button';
            detailButton.setAttribute('aria-label', 'Chi tiết vật tư ' + material.ten_vat_tu);
            codeCell.appendChild(detailButton);
            row.appendChild(codeCell);
            appendCell(row, material.ten_vat_tu);
            appendCell(row, material.don_vi_tinh);
            appendCell(row, formatNumber(material.tong_nhu_cau), { alignRight: true });
            appendCell(row, formatNumber(material.tong_ton), { alignRight: true });
            appendCell(row, formatNumber(material.con_thieu), { alignRight: true });
            shortageList.appendChild(row);
        });
    }

    function addAlert(parent, title, description, destination, id) {
        var link = createElement('a', 'alert-item dashboard-nav-item');
        link.href = destination;
        if (id) link.dataset.recordId = id;
        link.appendChild(createElement('div', 'alert-title', title));
        link.appendChild(createElement('div', 'alert-desc', description));
        parent.appendChild(link);
    }

    function renderAlerts(alerts, shortageCount) {
        alertsBox.replaceChildren();
        (alerts.req || []).forEach(function (alert) {
            addAlert(alertsBox, 'Yêu cầu mới: ' + alert.ma_yeu_cau, 'Chờ tiếp nhận', 'tiepnhanyc.php', alert.ma_yeu_cau);
        });
        (alerts.plan_wait || []).forEach(function (alert) {
            addAlert(alertsBox, 'Kế hoạch: ' + alert.ma_ke_hoach, 'Chờ Quản đốc duyệt', 'lapkehoach.php', alert.ma_ke_hoach);
        });
        (alerts.bom_exp || []).forEach(function (alert) {
            addAlert(alertsBox, 'BOM sắp hết hạn: ' + alert.ma_bom, 'Hạn: ' + alert.ngay_het_hieu_luc, 'dinhmuc.php', alert.ma_bom);
        });
        if (Number(shortageCount) > 0) {
            addAlert(
                alertsBox,
                'Vật tư thiếu hụt',
                'Có ' + shortageCount + ' mặt hàng không đủ tồn kho',
                'vattu.php'
            );
        }
        if (!alertsBox.children.length) {
            alertsBox.appendChild(createElement('div', '', 'Không có cảnh báo mới'));
        }
    }

    function activityDestination(type) {
        if (type === 'Yêu cầu SX mới') return 'tiepnhanyc.php';
        if (type === 'Kế hoạch SX') return 'lapkehoach.php';
        if (type === 'BOM Mới') return 'dinhmuc.php';
        return '';
    }

    function renderActivities(activities) {
        activitiesBox.replaceChildren();
        if (!activities.length) {
            activitiesBox.appendChild(createElement('div', '', 'Chưa có hoạt động'));
            return;
        }

        activities.forEach(function (activity) {
            var destination = activityDestination(activity.loai);
            var item = createElement(destination ? 'a' : 'div', 'activity-item' + (destination ? ' dashboard-nav-item' : ''));
            if (destination) {
                item.href = destination;
                item.dataset.recordId = activity.ma;
            }
            var header = createElement('div', 'act-header');
            header.appendChild(createElement('span', '', '[' + (activity.loai || 'Hoạt động') + '] ' + (activity.ma || '')));
            header.appendChild(createElement('span', 'act-time', activity.thoi_gian || ''));
            item.appendChild(header);
            item.appendChild(createElement('div', 'act-body', activity.ghi_chu || ''));
            activitiesBox.appendChild(item);
        });
    }

    function addFieldGrid(fields) {
        var grid = createElement('div', 'dashboard-detail-grid');
        fields.forEach(function (field) {
            var wrapper = createElement('div', 'dashboard-detail-field');
            wrapper.appendChild(createElement('span', '', field[0]));
            wrapper.appendChild(createElement('strong', '', field[1] === null || field[1] === '' ? '—' : field[1]));
            grid.appendChild(wrapper);
        });
        detailBody.appendChild(grid);
    }

    function addDetailTable(title, headers, rows, emptyMessage) {
        var section = createElement('section', 'dashboard-detail-section');
        section.appendChild(createElement('h4', '', title));
        var wrapper = createElement('div', 'dashboard-detail-table-wrap');
        var table = createElement('table', 'dashboard-detail-table');
        var thead = document.createElement('thead');
        var headerRow = document.createElement('tr');
        headers.forEach(function (header) {
            headerRow.appendChild(createElement('th', '', header));
        });
        thead.appendChild(headerRow);
        table.appendChild(thead);

        var tbody = document.createElement('tbody');
        if (!rows.length) {
            appendEmptyRow(tbody, headers.length, emptyMessage);
        } else {
            rows.forEach(function (values) {
                var row = document.createElement('tr');
                values.forEach(function (value) {
                    row.appendChild(createElement('td', '', value === null || value === '' ? '—' : value));
                });
                tbody.appendChild(row);
            });
        }
        table.appendChild(tbody);
        wrapper.appendChild(table);
        section.appendChild(wrapper);
        detailBody.appendChild(section);
    }

    function renderPlanDetail(data) {
        var info = data.info;
        if (!info) throw new Error('Không tìm thấy kế hoạch này.');
        addFieldGrid([
            ['Mã kế hoạch', info.ma_ke_hoach],
            ['Mã yêu cầu', info.ma_yeu_cau],
            ['Người lập', info.ten_nguoi_lap],
            ['Ngày lập', info.ngay_lap],
            ['Hạn dự kiến', info.thoi_gian_du_kien],
            ['Trạng thái', info.trang_thai],
            ['Ghi chú', info.ghi_chu],
            ['Lý do từ chối', info.ly_do_tu_choi],
        ]);
        addDetailTable(
            'Sản phẩm kế hoạch',
            ['Mã sản phẩm', 'Tên sản phẩm', 'Đơn vị', 'Số lượng', 'Mã BOM'],
            (data.products || []).map(function (product) {
                return [product.ma_sp, product.ten_sp, product.don_vi_tinh, formatNumber(product.so_luong_du_kien), product.ma_bom];
            }),
            'Kế hoạch chưa có sản phẩm.'
        );
        addDetailTable(
            'Vật tư dự tính',
            ['Mã vật tư', 'Tên vật tư', 'Đơn vị', 'Nhu cầu', 'Tồn kho', 'Tình trạng'],
            (data.materials || []).map(function (material) {
                var shortage = Number(material.tong_can) - Number(material.ton_kho);
                return [
                    material.ma_vat_tu,
                    material.ten_vat_tu,
                    material.dvt,
                    formatNumber(material.tong_can),
                    formatNumber(material.ton_kho),
                    shortage > 0 ? 'Thiếu ' + formatNumber(shortage) : 'Đủ',
                ];
            }),
            'Không có dữ liệu vật tư.'
        );
    }

    function renderMaterialDetail(data, material) {
        if (!material) throw new Error('Không tìm thấy vật tư trong danh sách thiếu hụt.');
        addFieldGrid([
            ['Mã vật tư', material.ma_vat_tu],
            ['Tên vật tư', material.ten_vat_tu],
            ['Đơn vị tính', material.don_vi_tinh],
            ['Tổng nhu cầu', formatNumber(material.tong_nhu_cau)],
            ['Tồn kho hiện tại', formatNumber(material.tong_ton)],
            ['Còn thiếu', formatNumber(material.con_thieu)],
        ]);
        addDetailTable(
            'Nhu cầu theo kế hoạch',
            ['Mã kế hoạch', 'Trạng thái', 'Sản phẩm', 'Số lượng sản phẩm', 'Nhu cầu vật tư'],
            (data.demands || []).map(function (demand) {
                return [
                    demand.ma_ke_hoach,
                    demand.trang_thai,
                    demand.ten_sp,
                    formatNumber(demand.sl_san_pham),
                    formatNumber(demand.nhu_cau_vat_tu),
                ];
            }),
            'Không có nhu cầu vật tư từ kế hoạch.'
        );
        addDetailTable(
            'Tồn kho theo kho',
            ['Kho', 'Số lượng tồn', 'Cập nhật lần cuối'],
            (data.stocks || []).map(function (stock) {
                return [stock.ten_kho, formatNumber(stock.so_luong_ton), stock.ngay_cap_nhat];
            }),
            'Vật tư hiện chưa có tồn kho tại kho nào.'
        );
    }

    function openDetail(type, id, material) {
        var requestId = ++latestDetailRequest;
        detailTitle.textContent = type === 'plan' ? 'Chi tiết kế hoạch ' + id : 'Chi tiết vật tư ' + id;
        detailError.hidden = true;
        detailBody.replaceChildren(createElement('p', '', 'Đang tải thông tin...'));
        if (!detailModal.open) detailModal.showModal();

        var url = type === 'plan'
            ? '../api/kehoach/get_data.php?action=detail&ma_ke_hoach=' + encodeURIComponent(id)
            : '../api/vattu_kehoach/get_data.php?action=detail&ma_vat_tu=' + encodeURIComponent(id);
        fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (response) {
                return response.json().then(function (data) {
                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Không thể tải thông tin chi tiết.');
                    }
                    return data;
                });
            })
            .then(function (data) {
                if (requestId !== latestDetailRequest) return;
                detailBody.replaceChildren();
                if (type === 'plan') {
                    renderPlanDetail(data);
                } else {
                    renderMaterialDetail(data, material);
                }
            })
            .catch(function (error) {
                if (requestId !== latestDetailRequest) return;
                detailBody.replaceChildren();
                detailError.textContent = error.message || 'Không thể tải thông tin chi tiết.';
                detailError.hidden = false;
            });
    }

    document.addEventListener('click', function (event) {
        if (event.target === detailModal) detailModal.close();
    });
    detailModal.addEventListener('close', function () {
        latestDetailRequest += 1;
    });

    fetch('../api/dashboard_kehoach/get_data.php', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    })
        .then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Không thể tải dữ liệu tổng quan.');
                }
                return data;
            });
        })
        .then(function (data) {
            document.getElementById('st_yc_cho').textContent = data.stats.yc_cho;
            document.getElementById('st_yc_da').textContent = data.stats.yc_da;
            document.getElementById('st_kh_tong').textContent = data.stats.kh_tong;
            document.getElementById('st_kh_cho').textContent = data.stats.kh_cho;
            document.getElementById('st_bom_hl').textContent = data.stats.bom_hl;
            document.getElementById('st_vt_thieu').textContent = data.stats.vt_thieu;

            new Chart(document.getElementById('reqChart').getContext('2d'), {
                type: 'line',
                data: {
                    labels: data.chart.map(function (item) { return item.ngay; }),
                    datasets: [{
                        label: 'Số lượng Yêu cầu',
                        data: data.chart.map(function (item) { return item.so_luong; }),
                        borderColor: '#2B6CB0',
                        tension: 0.1,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } },
                },
            });

            renderPlans(data.active_plans || []);
            shortageMaterials = data.shortage_materials || [];
            renderShortages(shortageMaterials);
            renderAlerts(data.alerts || {}, data.stats.vt_thieu);
            renderActivities(data.activities || []);
        })
        .catch(function (error) {
            alertsBox.textContent = error.message || 'Không thể tải dữ liệu tổng quan.';
        });
});
