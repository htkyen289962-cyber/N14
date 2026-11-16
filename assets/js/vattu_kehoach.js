let materials = [];

document.addEventListener('DOMContentLoaded', () => {
    loadData();
    document.getElementById('searchInput').addEventListener('input', renderTable);
    document.getElementById('typeFilter').addEventListener('change', renderTable);
    document.getElementById('statusFilter').addEventListener('change', renderTable);
});

function loadData() {
    const tbody = document.querySelector('#dataTable tbody');
    tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">Đang tải dữ liệu...</td></tr>';

    fetch('../api/vattu_kehoach/get_data.php?action=list')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                materials = data.data;
                
                // Cập nhật thống kê
                document.getElementById('st_demand').textContent = data.stats.total_demand;
                document.getElementById('st_low').textContent = data.stats.low_stock;
                document.getElementById('st_shortage').textContent = data.stats.shortage;

                // Đổ dữ liệu bộ lọc loại vật tư
                const typeFilter = document.getElementById('typeFilter');
                typeFilter.innerHTML = '<option value="">Tất cả loại vật tư</option>';
                data.types.forEach(t => {
                    typeFilter.innerHTML += `<option value="${t.ma_loai_vt}">${t.ten_loai_vt}</option>`;
                });

                renderTable();
            }
        });
}

function renderTable() {
    const search = document.getElementById('searchInput').value.toLowerCase();
    const typeF = document.getElementById('typeFilter').value;
    const statusF = document.getElementById('statusFilter').value;
    const tbody = document.querySelector('#dataTable tbody');
    tbody.innerHTML = '';

    const filtered = materials.filter(m => {
        const matchSearch = m.ma_vat_tu.toLowerCase().includes(search) || m.ten_vat_tu.toLowerCase().includes(search);
        const matchType = typeF === '' || m.ma_loai_vt === typeF;
        
        const ton = parseFloat(m.tong_ton);
        const nhuCau = parseFloat(m.tong_nhu_cau);
        let matchStatus = true;
        
        if (statusF === 'du') matchStatus = (ton >= nhuCau);
        if (statusF === 'thieu') matchStatus = (ton < nhuCau);

        return matchSearch && matchType && matchStatus;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">Không tìm thấy vật tư</td></tr>'; return;
    }

    filtered.forEach(m => {
        const ton = parseFloat(m.tong_ton);
        const nhuCau = parseFloat(m.tong_nhu_cau);
        const isShort = ton < nhuCau;
        
        const statusBadge = isShort 
            ? `<span style="color:var(--color-tertiary); font-weight:bold;">Thiếu ${nhuCau - ton}</span>` 
            : `<span style="color:green; font-weight:bold;">Đủ</span>`;

        tbody.innerHTML += `
            <tr>
                <td><strong>${m.ma_vat_tu}</strong></td>
                <td>${m.ten_vat_tu} <br><small style="color:var(--text-muted);">${m.quy_cach || ''}</small></td>
                <td>${m.ten_loai_vt}</td>
                <td>${m.don_vi_tinh}</td>
                <td style="text-align: right; font-weight: bold;">${ton}</td>
                <td style="text-align: right; font-weight: bold; color: ${nhuCau > 0 ? ' ' : 'inherit'};">${nhuCau}</td>
                <td>${statusBadge}</td>
                <td style="text-align: right;">
                    <button class="btn btn-white" onclick="viewDetail('${m.ma_vat_tu}')">Tra cứu</button>
                </td>
            </tr>
        `;
    });
}

function switchTab(tabId) {
    document.querySelectorAll('.nav-tab').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
    document.querySelector(`.nav-tab[onclick="switchTab('${tabId}')"]`).classList.add('active');
    document.getElementById(tabId).classList.add('active');
}

function viewDetail(id) {
    switchTab('tab-nhucau');
    document.getElementById('modalTitle').textContent = `Chi tiết Vật tư: ${id}`;
    document.getElementById('v_stockList').innerHTML = '<tr><td colspan="3" style="text-align:center;">Đang tải...</td></tr>';
    document.getElementById('v_demandList').innerHTML = '<tr><td colspan="5" style="text-align:center;">Đang tải...</td></tr>';
    document.getElementById('detailModal').classList.add('show');

    fetch(`../api/vattu_kehoach/get_data.php?action=detail&ma_vat_tu=${id}`)
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                // Tồn kho
                const tbodyS = document.getElementById('v_stockList');
                if(data.stocks.length === 0) tbodyS.innerHTML = '<tr><td colspan="3" style="text-align:center">Chưa có tồn kho</td></tr>';
                else tbodyS.innerHTML = data.stocks.map(s => `<tr><td>${s.ten_kho}</td><td style="text-align:right;"><strong>${parseFloat(s.so_luong_ton)}</strong></td><td>${s.ngay_cap_nhat}</td></tr>`).join('');

                // Nhu cầu
                const tbodyD = document.getElementById('v_demandList');
                if(data.demands.length === 0) tbodyD.innerHTML = '<tr><td colspan="5" style="text-align:center">Không có nhu cầu từ Kế hoạch</td></tr>';
                else tbodyD.innerHTML = data.demands.map(d => `
                    <tr>
                        <td>${d.ma_ke_hoach}</td>
                        <td>${d.trang_thai}</td>
                        <td>${d.ten_sp}</td>
                        <td style="text-align:right;">${parseFloat(d.sl_san_pham)}</td>
                        <td style="text-align:right; font-weight:bold;">${parseFloat(d.nhu_cau_vat_tu)}</td>
                    </tr>
                `).join('');
            }
        });
}

function closeModal() { document.getElementById('detailModal').classList.remove('show'); }