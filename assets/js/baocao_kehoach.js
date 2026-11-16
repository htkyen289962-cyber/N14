let chartInstance = null;

document.addEventListener('DOMContentLoaded', () => {
    const today = new Date();
    const lastMonth = new Date(today); lastMonth.setDate(today.getDate() - 30);
    document.getElementById('endDate').value = today.toISOString().split('T')[0];
    document.getElementById('startDate').value = lastMonth.toISOString().split('T')[0];
    loadFilters(); toggleFilters();
});

function loadFilters() {
    fetch('../api/baocao_kehoach/get_data.php?action=filters').then(r=>r.json()).then(d => {
        if(d.success) {
            d.sp.forEach(x => document.getElementById('filterSp').innerHTML += `<option value="${x.ma_sp}">${x.ten_sp}</option>`);
            d.vt.forEach(x => document.getElementById('filterVt').innerHTML += `<option value="${x.ma_vat_tu}">${x.ten_vat_tu}</option>`);
        }
    });
}

function toggleFilters() {
    const t = document.getElementById('reportType').value;
    document.getElementById('boxSp').style.display = ['plan', 'bom', 'demand'].includes(t) ? 'block' : 'none';
    document.getElementById('boxVt').style.display = ['demand', 'supply'].includes(t) ? 'block' : 'none';
}

function getQuery() {
    const t = document.getElementById('reportType').value;
    let q = `?type=${t}&start_date=${document.getElementById('startDate').value}&end_date=${document.getElementById('endDate').value}`;
    if(document.getElementById('filterSp').value) q += `&ma_sp=${document.getElementById('filterSp').value}`;
    if(document.getElementById('filterVt').value) q += `&ma_vt=${document.getElementById('filterVt').value}`;
    return q;
}

function generateReport() {
    document.getElementById('printDate').textContent = new Date().toLocaleString('vi-VN');
    document.getElementById('printFilters').textContent = `${document.getElementById('reportType').options[document.getElementById('reportType').selectedIndex].text} | ${document.getElementById('startDate').value} đến ${document.getElementById('endDate').value}`;
    
    fetch('../api/baocao_kehoach/get_data.php' + getQuery()).then(r=>r.json()).then(r => {
        if(r.success) renderData(document.getElementById('reportType').value, r.data, r.chart);
    });
}

function renderData(type, data, chartData) {
    const th = document.getElementById('tableHead'), tb = document.getElementById('tableBody');
    const cc = document.getElementById('chartCard');
    if (chartInstance) chartInstance.destroy();
    tb.innerHTML = '';
    
    if(type === 'req') {
        cc.style.display = 'block';
        th.innerHTML = '<th>Mã YC</th><th>Ngày YC</th><th>Hạn HT</th><th>Trạng thái</th><th style="white-space:normal;">Mục đích</th>';
        data.forEach(r => tb.innerHTML += `<tr><td>${r.ma_yeu_cau}</td><td>${r.ngay_yeu_cau}</td><td>${r.ngay_can_hoan_thanh||'-'}</td><td>${r.trang_thai}</td><td style="white-space:normal; min-width:200px;">${r.muc_dich||'-'}</td></tr>`);
        drawChart('doughnut', chartData.map(c=>c.trang_thai), chartData.map(c=>c.so_luong), 'Trạng thái Yêu cầu');
    } 
    else if(type === 'plan') {
        cc.style.display = 'block';
        th.innerHTML = '<th>Mã KH</th><th>Ngày lập</th><th>Dự kiến HT</th><th>Trạng thái</th><th>Mã SP</th><th>Sản phẩm</th><th style="text-align:right">Số lượng</th>';
        data.forEach(r => tb.innerHTML += `<tr><td>${r.ma_ke_hoach}</td><td>${r.ngay_lap.split(' ')[0]}</td><td>${r.thoi_gian_du_kien||'-'}</td><td>${r.trang_thai}</td><td>${r.ma_sp}</td><td>${r.ten_sp}</td><td style="text-align:right">${parseFloat(r.so_luong_du_kien)}</td></tr>`);
        drawChart('pie', chartData.map(c=>c.trang_thai), chartData.map(c=>c.so_luong), 'Trạng thái Kế hoạch');
    }
    else if(type === 'bom') {
        cc.style.display = 'block';
        th.innerHTML = '<th>Mã BOM</th><th>Sản phẩm</th><th>Phiên bản</th><th>Ngày tạo</th><th>Trạng thái</th>';
        data.forEach(r => tb.innerHTML += `<tr><td>${r.ma_bom}</td><td>${r.ten_sp}</td><td>${r.version}</td><td>${r.ngay_tao}</td><td>${r.trang_thai}</td></tr>`);
        drawChart('bar', chartData.map(c=>c.trang_thai), chartData.map(c=>c.so_luong), 'Số lượng BOM theo trạng thái');
    }
    else if(type === 'demand') {
        cc.style.display = 'none';
        th.innerHTML = '<th>Mã KH</th><th>Sản phẩm</th><th>Mã VT</th><th>Tên VT</th><th>ĐVT</th><th style="text-align:right">Nhu cầu</th>';
        data.forEach(r => tb.innerHTML += `<tr><td>${r.ma_ke_hoach}</td><td>${r.ten_sp}</td><td>${r.ma_vat_tu}</td><td>${r.ten_vat_tu}</td><td>${r.don_vi_tinh}</td><td style="text-align:right;font-weight:bold">${parseFloat(r.nhu_cau)}</td></tr>`);
    }
    else if(type === 'supply') {
        cc.style.display = 'none';
        th.innerHTML = '<th>Mã VT</th><th>Tên VT</th><th>ĐVT</th><th style="text-align:right">Tổng nhu cầu</th><th style="text-align:right">Tồn kho hiện tại</th><th>Đánh giá</th>';
        data.forEach(r => {
            const ton = parseFloat(r.tong_ton), nc = parseFloat(r.tong_nhu_cau);
            const dg = ton >= nc ? '<span style="color:green;font-weight:bold">Đủ</span>' : `<span style="color:var(--color-tertiary);font-weight:bold">Thiếu ${nc-ton}</span>`;
            tb.innerHTML += `<tr><td>${r.ma_vat_tu}</td><td>${r.ten_vat_tu}</td><td>${r.don_vi_tinh}</td><td style="text-align:right">${nc}</td><td style="text-align:right">${ton}</td><td>${dg}</td></tr>`;
        });
    }
}

function drawChart(type, labels, dataArr, labelTitle) {
    const ctx = document.getElementById('reportChart').getContext('2d');
    chartInstance = new Chart(ctx, {
        type: type,
        data: { labels: labels, datasets: [{ label: labelTitle, data: dataArr, backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'] }] },
        options: { responsive: true, maintainAspectRatio: false }
    });
}

function exportCSV() { window.location.href = '../api/baocao_kehoach/export.php' + getQuery(); }