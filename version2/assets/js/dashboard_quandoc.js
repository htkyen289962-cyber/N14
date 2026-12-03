document.addEventListener('DOMContentLoaded', loadDashboard);

function loadDashboard() {
    fetch('../api/dashboard_quandoc/get_data.php')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                renderStats(data.stats);
                renderChart(data.chart);
                renderActiveOrders(data.active_orders);
                renderAlerts(data.alerts);
                renderActivities(data.activities);
            } else {
                alert("Lỗi tải dữ liệu Dashboard: " + data.message);
            }
        })
        .catch(err => console.error("API Dashboard Error:", err));
}

function renderStats(stats) {
    document.getElementById('st_kh').textContent = stats.kh_da_duyet;
    document.getElementById('st_lenh').textContent = stats.lenh_tong;
    document.getElementById('st_lenh_dang').textContent = stats.lenh_dang;
    document.getElementById('st_lenh_xong').textContent = stats.lenh_xong;
    document.getElementById('st_dat').textContent = parseFloat(stats.sl_dat);
    document.getElementById('st_loi').textContent = parseFloat(stats.sl_loi);
}

function renderChart(data) {
    const labels = data.map(d => d.ngay);
    const dat = data.map(d => parseFloat(d.dat));
    const loi = data.map(d => parseFloat(d.loi));

    const ctx = document.getElementById('yieldChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                { label: 'Sản lượng đạt', data: dat, backgroundColor: '#2B6CB0' },
                { label: 'Phế phẩm', data: loi, backgroundColor: '#C53030' }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true } }
        }
    });
}

function renderActiveOrders(orders) {
    const tbody = document.getElementById('v_active_orders');
    if (orders.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:15px;">Không có lệnh đang chạy</td></tr>';
        return;
    }
    
    tbody.innerHTML = orders.map(o => {
        const rate = o.chi_tieu > 0 ? ((parseFloat(o.dat) / parseFloat(o.chi_tieu)) * 100).toFixed(1) : 0;
        return `<tr>
            <td><strong>${o.ma_lenh}</strong></td>
            <td>${o.ten_sp}</td>
            <td style="text-align:right">${parseFloat(o.chi_tieu)}</td>
            <td style="text-align:right; font-weight:bold;">${parseFloat(o.dat)} <span style="font-size:11px; color:var(--text-muted);">(${rate}%)</span></td>
            <td>${o.han_hoan_thanh || '-'}</td>
        </tr>`;
    }).join('');
}

function renderAlerts(alerts) {
    const box = document.getElementById('v_alerts');
    let html = '';

    alerts.plans.forEach(p => {
        html += `<div class="alert-item"><div class="alert-title">Kế hoạch đã duyệt: ${p.ma_ke_hoach}</div><div class="badge-green">Sẵn sàng triển khai</div></div>`;
    });

    alerts.late_orders.forEach(o => {
        const color = o.tinh_trang === 'Quá hạn' ? 'badge-red' : 'badge-orange';
        html += `<div class="alert-item">
            <div><div class="alert-title">Lệnh: ${o.ma_lenh}</div><div class="alert-desc">Hạn: ${o.han_hoan_thanh}</div></div>
            <div class="${color}">${o.tinh_trang}</div>
        </div>`;
    });

    alerts.low_stock.forEach(s => {
        html += `<div class="alert-item">
            <div><div class="alert-title">${s.ten_vat_tu} (${s.ma_vat_tu})</div><div class="alert-desc">Tồn kho thấp</div></div>
            <div class="badge-red">Tồn: ${parseFloat(s.so_luong_ton)}</div>
        </div>`;
    });

    if(html === '') html = '<div style="color:var(--text-muted); text-align:center; padding:10px;">Không có cảnh báo mới</div>';
    box.innerHTML = html;
}

function renderActivities(acts) {
    const box = document.getElementById('v_activities');
    if (acts.length === 0) {
        box.innerHTML = '<div style="color:var(--text-muted); text-align:center; padding:10px;">Chưa có hoạt động</div>';
        return;
    }

    box.innerHTML = acts.map(a => `
        <div class="activity-item">
            <div class="act-header"><span>[${a.loai}] ${a.ma}</span> <span class="act-time">${a.thoi_gian}</span></div>
            <div class="act-body">${a.ghi_chu}</div>
        </div>
    `).join('');
}