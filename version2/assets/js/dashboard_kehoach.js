document.addEventListener('DOMContentLoaded', () => {
    fetch('../api/dashboard_kehoach/get_data.php').then(r=>r.json()).then(d => {
        if (d.success) {
            // Stats
            document.getElementById('st_yc_cho').textContent = d.stats.yc_cho;
            document.getElementById('st_yc_da').textContent = d.stats.yc_da;
            document.getElementById('st_kh_tong').textContent = d.stats.kh_tong;
            document.getElementById('st_kh_cho').textContent = d.stats.kh_cho;
            document.getElementById('st_bom_hl').textContent = d.stats.bom_hl;
            document.getElementById('st_vt_thieu').textContent = d.stats.vt_thieu;

            // Chart
            new Chart(document.getElementById('reqChart').getContext('2d'), {
                type: 'line',
                data: { labels: d.chart.map(c=>c.ngay), datasets: [{ label: 'Số lượng Yêu cầu', data: d.chart.map(c=>c.so_luong), borderColor: '#2B6CB0', tension: 0.1 }] },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
            });

            // Kế hoạch
            const tbPlans = document.getElementById('v_active_plans');
            if (d.active_plans.length === 0) tbPlans.innerHTML = '<tr><td colspan="6" style="text-align:center;">Chưa có kế hoạch nào</td></tr>';
            else tbPlans.innerHTML = d.active_plans.map(p => `<tr><td><strong>${p.ma_ke_hoach}</strong></td><td>${p.ten_sp}</td><td style="text-align:right">${parseFloat(p.so_luong)}</td><td>${p.ngay_lap.split(' ')[0]}</td><td>${p.han_hoan_thanh||'-'}</td><td>${p.trang_thai}</td></tr>`).join('');

            // Vật tư thiếu hụt
            const tbShort = document.getElementById('v_shortage');
            if (d.shortage_materials.length === 0) tbShort.innerHTML = '<tr><td colspan="6" style="text-align:center;">Không có vật tư nào thiếu hụt</td></tr>';
            else tbShort.innerHTML = d.shortage_materials.map(m => `<tr><td><strong>${m.ma_vat_tu}</strong></td><td>${m.ten_vat_tu}</td><td>${m.don_vi_tinh}</td><td style="text-align:right">${parseFloat(m.tong_nhu_cau)}</td><td style="text-align:right">${parseFloat(m.tong_ton)}</td><td style="text-align:right; font-weight:bold; color:var(--color-tertiary);">${parseFloat(m.con_thieu)}</td></tr>`).join('');

            // Alerts
            let alHtml = '';
            d.alerts.req.forEach(a => alHtml += `<div class="alert-item"><div class="alert-title">Yêu cầu mới: ${a.ma_yeu_cau}</div><div class="alert-desc" style="color:#d97706;">Chờ tiếp nhận</div></div>`);
            d.alerts.plan_wait.forEach(a => alHtml += `<div class="alert-item"><div class="alert-title">Kế hoạch: ${a.ma_ke_hoach}</div><div class="alert-desc">Chờ Quản đốc duyệt</div></div>`);
            d.alerts.bom_exp.forEach(a => alHtml += `<div class="alert-item"><div class="alert-title">BOM sắp hết hạn: ${a.ma_bom}</div><div class="alert-desc" style="color:var(--color-tertiary);">Hạn: ${a.ngay_het_hieu_luc}</div></div>`);
            if(d.stats.vt_thieu > 0) alHtml += `<div class="alert-item"><div class="alert-title">Vật tư thiếu hụt</div><div class="alert-desc" style="color:var(--color-tertiary);">Có ${d.stats.vt_thieu} mặt hàng không đủ tồn kho</div></div>`;
            document.getElementById('v_alerts').innerHTML = alHtml || '<div style="color:var(--text-muted); text-align:center; padding:10px;">Không có cảnh báo mới</div>';

            // Activities
            const acBox = document.getElementById('v_activities');
            if (d.activities.length === 0) acBox.innerHTML = '<div style="color:var(--text-muted); text-align:center; padding:10px;">Chưa có hoạt động</div>';
            else acBox.innerHTML = d.activities.map(a => `<div class="activity-item"><div class="act-header"><span>[${a.loai}] ${a.ma}</span> <span class="act-time">${a.thoi_gian}</span></div><div class="act-body">${a.ghi_chu}</div></div>`).join('');
        }
    });
});