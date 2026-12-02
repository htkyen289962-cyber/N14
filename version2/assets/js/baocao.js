let chartInstance = null;

document.addEventListener('DOMContentLoaded', () => {
    // Set mặc định thời gian 30 ngày
    const today = new Date();
    const lastMonth = new Date(today); lastMonth.setDate(today.getDate() - 30);
    document.getElementById('endDate').value = today.toISOString().split('T')[0];
    document.getElementById('startDate').value = lastMonth.toISOString().split('T')[0];

    loadFilters();
    toggleFilters();
});

function loadFilters() {
    fetch('../api/baocao/get_data.php?action=filters')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const spSel = document.getElementById('filterSp');
                data.sp.forEach(x => spSel.innerHTML += `<option value="${x.ma_sp}">${x.ma_sp} - ${x.ten_sp}</option>`);
                const lenhSel = document.getElementById('filterLenh');
                data.lenh.forEach(x => lenhSel.innerHTML += `<option value="${x.ma_lenh}">${x.ma_lenh}</option>`);
                const khoSel = document.getElementById('filterKho');
                data.kho.forEach(x => khoSel.innerHTML += `<option value="${x.ma_kho}">${x.ten_kho}</option>`);
            }
        });
}

function toggleFilters() {
    const type = document.getElementById('reportType').value;
    document.getElementById('filterSp').parentElement.style.display = ['progress', 'import'].includes(type) ? 'block' : 'none';
    document.getElementById('filterLenh').parentElement.style.display = ['progress', 'material'].includes(type) ? 'block' : 'none';
    document.getElementById('filterKho').parentElement.style.display = ['import', 'inventory'].includes(type) ? 'block' : 'none';
    
    // Tồn kho không phụ thuộc thời gian
    const timeDisplay = type === 'inventory' ? 'none' : 'block';
    document.getElementById('startDate').parentElement.style.display = timeDisplay;
    document.getElementById('endDate').parentElement.style.display = timeDisplay;
}

function getQueryParams() {
    const type = document.getElementById('reportType').value;
    let query = `?type=${type}`;
    if(type !== 'inventory') {
        query += `&start_date=${document.getElementById('startDate').value}&end_date=${document.getElementById('endDate').value}`;
    }
    if(document.getElementById('filterSp').value) query += `&ma_sp=${document.getElementById('filterSp').value}`;
    if(document.getElementById('filterLenh').value) query += `&ma_lenh=${document.getElementById('filterLenh').value}`;
    if(document.getElementById('filterKho').value) query += `&ma_kho=${document.getElementById('filterKho').value}`;
    return query;
}

function generateReport() {
    // Cập nhật thông tin bản in
    document.getElementById('printDate').textContent = new Date().toLocaleString('vi-VN');
    const typeText = document.getElementById('reportType').options[document.getElementById('reportType').selectedIndex].text;
    document.getElementById('printFilters').textContent = `${typeText} | Từ: ${document.getElementById('startDate').value} Đến: ${document.getElementById('endDate').value}`;

    fetch('../api/baocao/get_data.php' + getQueryParams())
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                renderTableAndChart(document.getElementById('reportType').value, res.data);
            } else alert(res.message);
        });
}

function renderTableAndChart(type, data) {
    const thead = document.getElementById('tableHead');
    const tbody = document.getElementById('tableBody');
    const chartCard = document.getElementById('chartCard');
    let chartLabels = [], chartData1 = [], chartData2 = [];
    let ctx = document.getElementById('reportChart').getContext('2d');

    if (chartInstance) chartInstance.destroy();
    thead.innerHTML = ''; tbody.innerHTML = '';

    if (type === 'overview') {
        chartCard.style.display = 'block';
        thead.innerHTML = '<th>Tổng lệnh SX</th><th>Hoàn thành</th><th>Đang thực hiện</th><th>Tạm dừng</th><th>Chờ thực hiện</th><th>Quá hạn</th><th>Đạt</th><th>Phế phẩm</th><th>Hao hụt</th>';
        tbody.innerHTML = `<tr><td>${data.tong_lenh}</td><td>${data.hoan_thanh}</td><td>${data.dang_thuc_hien}</td><td>${data.tam_dung}</td><td>${data.cho_thuc_hien}</td><td style="color:red; font-weight:bold;">${data.qua_han}</td><td>${parseFloat(data.tong_dat)}</td><td>${parseFloat(data.tong_phe_pham)}</td><td>${parseFloat(data.tong_hao_hut)}</td></tr>`;
        
        chartInstance = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Hoàn thành', 'Đang thực hiện', 'Tạm dừng', 'Chờ thực hiện', 'Quá hạn'],
                datasets: [{ data: [data.hoan_thanh, data.dang_thuc_hien, data.tam_dung, data.cho_thuc_hien, data.qua_han], backgroundColor: ['#10b981', '#3b82f6', '#8b5cf6', '#f59e0b', '#ef4444'] }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right' } } }
        });
    } 
    else if (type === 'progress') {
        chartCard.style.display = 'block';
        thead.innerHTML = '<th>Mã Lệnh</th><th>Sản phẩm</th><th style="text-align:right">Chỉ tiêu</th><th style="text-align:right">Đã đạt</th><th style="text-align:right">Phế phẩm</th><th style="text-align:right">Hao hụt</th><th style="text-align:right">Tiến độ</th>';
        data.forEach(r => {
            const rate = r.chi_tieu > 0 ? ((r.dat / r.chi_tieu) * 100).toFixed(1) : 0;
            tbody.innerHTML += `<tr><td>${r.ma_lenh}</td><td>${r.ten_sp}</td><td style="text-align:right">${parseFloat(r.chi_tieu)}</td><td style="text-align:right; font-weight:bold;">${parseFloat(r.dat)}</td><td style="text-align:right">${parseFloat(r.loi)}</td><td style="text-align:right">${parseFloat(r.hao_hut)}</td><td style="text-align:right">${rate}%</td></tr>`;
            chartLabels.push(r.ma_lenh); chartData1.push(rate);
        });
        chartInstance = new Chart(ctx, {
            type: 'bar',
            data: { labels: chartLabels, datasets: [{ label: 'Tỷ lệ hoàn thành (%)', data: chartData1, backgroundColor: '#2B6CB0' }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } } }
        });
    }
    else if (type === 'plan_actual') {
        chartCard.style.display = 'block';
        thead.innerHTML = '<th>Mã kế hoạch</th><th>Mã yêu cầu</th><th>Hạn kế hoạch</th><th style="text-align:right">Kế hoạch</th><th style="text-align:right">Đạt thực tế</th><th style="text-align:right">Phế phẩm</th><th style="text-align:right">Hao hụt</th><th>Hoàn thành</th><th>Đánh giá kỳ</th>';
        data.forEach(r => {
            const rate = r.so_luong_ke_hoach > 0 ? (r.so_luong_dat / r.so_luong_ke_hoach * 100).toFixed(1) : 0;
            tbody.innerHTML += `<tr><td>${r.ma_ke_hoach}</td><td>${r.ma_yeu_cau}</td><td>${r.thoi_gian_du_kien || '-'}</td><td style="text-align:right">${parseFloat(r.so_luong_ke_hoach)}</td><td style="text-align:right">${parseFloat(r.so_luong_dat)}</td><td style="text-align:right">${parseFloat(r.so_luong_phe_pham)}</td><td style="text-align:right">${parseFloat(r.so_luong_hao_hut)}</td><td>${r.so_lenh_hoan_thanh}/${r.so_lenh}</td><td>${r.danh_gia}</td></tr>`;
            chartLabels.push(r.ma_ke_hoach); chartData1.push(rate);
        });
        chartInstance = new Chart(ctx, {
            type: 'bar',
            data: { labels: chartLabels, datasets: [{ label: 'Sản lượng đạt / kế hoạch (%)', data: chartData1, backgroundColor: '#2B6CB0' }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
        });
    }
    else if (type === 'material') {
        chartCard.style.display = 'none';
        thead.innerHTML = '<th>Mã Lệnh</th><th>Mã Vật Tư</th><th>Tên Vật Tư</th><th>ĐVT</th><th style="text-align:right">Tổng xuất</th>';
        data.forEach(r => {
            tbody.innerHTML += `<tr><td>${r.ma_lenh}</td><td>${r.ma_vat_tu}</td><td>${r.ten_vat_tu}</td><td>${r.don_vi_tinh}</td><td style="text-align:right; font-weight:bold;">${parseFloat(r.tong_xuat)}</td></tr>`;
        });
    }
    else if (type === 'import') {
        chartCard.style.display = 'block';
        thead.innerHTML = '<th>Kho Nhập</th><th>Mã SP</th><th>Tên Sản Phẩm</th><th>ĐVT</th><th style="text-align:right">Tổng nhập</th>';
        data.forEach(r => {
            tbody.innerHTML += `<tr><td>${r.ten_kho}</td><td>${r.ma_sp}</td><td>${r.ten_sp}</td><td>${r.don_vi_tinh}</td><td style="text-align:right; font-weight:bold;">${parseFloat(r.tong_nhap)}</td></tr>`;
            chartLabels.push(r.ten_sp); chartData1.push(parseFloat(r.tong_nhap));
        });
        chartInstance = new Chart(ctx, {
            type: 'bar',
            data: { labels: chartLabels, datasets: [{ label: 'Sản lượng nhập kho', data: chartData1, backgroundColor: '#10b981' }] },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }
    else if (type === 'inventory') {
        chartCard.style.display = 'none';
        thead.innerHTML = '<th>Kho</th><th>Phân loại</th><th>Mã hàng</th><th>Tên hàng</th><th>ĐVT</th><th style="text-align:right">Tồn kho</th><th>Đánh giá</th>';
        data.forEach(r => {
            const ton = parseFloat(r.so_luong_ton);
            const badge = ton == 0 ? '<span style="color:red; font-weight:bold">Hết hàng</span>' : (ton < 50 ? '<span style="color:orange; font-weight:bold">Thấp</span>' : 'Bình thường');
            tbody.innerHTML += `<tr><td>${r.ten_kho}</td><td>${r.phan_loai}</td><td>${r.ma}</td><td>${r.ten}</td><td>${r.dvt}</td><td style="text-align:right; font-weight:bold;">${ton}</td><td>${badge}</td></tr>`;
        });
    }
}

function exportCSV() {
    window.location.href = '../api/baocao/export.php' + getQueryParams();
}