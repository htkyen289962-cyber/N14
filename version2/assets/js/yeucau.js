let requestList = [];

document.addEventListener('DOMContentLoaded', () => {
    loadData();
    document.getElementById('searchInput').addEventListener('input', renderTable);
    document.getElementById('statusFilter').addEventListener('change', renderTable);
    document.getElementById('dateFilter').addEventListener('change', renderTable);
});

function loadData() {
    const tbody = document.querySelector('#dataTable tbody');
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Đang tải dữ liệu...</td></tr>';

    fetch('../api/yeucau/get_data.php?action=list')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                document.getElementById('st_cho').textContent = data.stats.cho_tiep_nhan || 0;
                document.getElementById('st_da').textContent = data.stats.da_tiep_nhan || 0;
                document.getElementById('st_tu_choi').textContent = data.stats.tu_choi || 0;
                requestList = data.data;
                renderTable();
            }
        });
}

function renderTable() {
    const search = document.getElementById('searchInput').value.toLowerCase();
    const status = document.getElementById('statusFilter').value;
    const dateF = document.getElementById('dateFilter').value;
    const tbody = document.querySelector('#dataTable tbody');
    tbody.innerHTML = '';

    const filtered = requestList.filter(r => {
        const matchSearch = r.ma_yeu_cau.toLowerCase().includes(search) || (r.muc_dich && r.muc_dich.toLowerCase().includes(search));
        const statusAliases = {
            'Chờ tiếp nhận': ['Chờ tiếp nhận', 'Chờ duyệt'],
            'Đã tiếp nhận': ['Đã tiếp nhận', 'Đã duyệt']
        };
        const matchStatus = status === '' || (statusAliases[status] || [status]).includes(r.trang_thai);
        const matchDate = dateF === '' || r.ngay_yeu_cau === dateF;
        return matchSearch && matchStatus && matchDate;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Không tìm thấy dữ liệu</td></tr>'; return;
    }

    filtered.forEach(r => {
        let displayStatus = r.trang_thai;
        if(r.trang_thai === 'Chờ duyệt' || r.trang_thai === 'Chờ tiếp nhận') displayStatus = 'Chờ tiếp nhận';
        if(r.trang_thai === 'Đã duyệt' || r.trang_thai === 'Đã tiếp nhận') displayStatus = 'Đã tiếp nhận';

        tbody.innerHTML += `
            <tr>
                <td><strong>${r.ma_yeu_cau}</strong></td>
                <td>${r.ngay_yeu_cau}</td>
                <td>${r.ngay_can_hoan_thanh || '-'}</td>
                <td>${r.nguoi_lap}</td>
                <td>${r.muc_dich || '-'}</td>
                <td>${displayStatus}</td>
                <td style="text-align: right;">
                    <button class="btn btn-white" onclick="viewDetail('${r.ma_yeu_cau}')">Chi tiết</button>
                </td>
            </tr>
        `;
    });
}

function viewDetail(ma) {
    document.getElementById('detailModal').classList.add('show');
    
    fetch(`../api/yeucau/get_data.php?action=detail&ma_yeu_cau=${ma}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const i = data.info;
                document.getElementById('v_ma').textContent = i.ma_yeu_cau;
                document.getElementById('v_ngay').textContent = i.ngay_yeu_cau;
                document.getElementById('v_han').textContent = i.ngay_can_hoan_thanh || '-';
                document.getElementById('v_nguoi').textContent = i.nguoi_lap;
                document.getElementById('v_muc_dich').textContent = i.muc_dich || '-';
                
                let displayStatus = i.trang_thai;
                if(i.trang_thai === 'Chờ duyệt' || i.trang_thai === 'Chờ tiếp nhận') displayStatus = 'Chờ tiếp nhận';
                if(i.trang_thai === 'Đã duyệt' || i.trang_thai === 'Đã tiếp nhận') displayStatus = 'Đã tiếp nhận';
                document.getElementById('v_tt').textContent = displayStatus;

                // Render SP
                const pb = document.getElementById('v_products');
                pb.innerHTML = data.products.map(p => {
                    const bomStatus = p.bom_hop_le ? p.bom_hop_le : '<span style="color:var(--color-tertiary); font-weight:bold;">Chưa có BOM hiệu lực</span>';
                    return `<tr><td>${p.ma_sp}</td><td>${p.ten_sp}</td><td>${p.don_vi_tinh}</td><td style="text-align:right">${parseFloat(p.so_luong_xuat)}</td><td>${bomStatus}</td></tr>`;
                }).join('');

                // Render Vật tư cần đối chiếu
                const mb = document.getElementById('v_materials');
                if (data.materials.length === 0) {
                    mb.innerHTML = '<tr><td colspan="6" style="text-align:center;">Không có dữ liệu vật tư (Do SP chưa có BOM hoặc BOM rỗng)</td></tr>';
                } else {
                    mb.innerHTML = data.materials.map(m => {
                        const isShort = m.ton_kho < m.tong_can;
                        const eva = isShort ? `<span style="color:var(--color-tertiary); font-weight:bold;">Thiếu ${m.tong_can - m.ton_kho}</span>` : 'Đủ';
                        return `<tr><td>${m.ma_vat_tu}</td><td>${m.ten_vat_tu}</td><td>${m.dvt}</td><td style="text-align:right">${m.tong_can}</td><td style="text-align:right">${m.ton_kho}</td><td>${eva}</td></tr>`;
                    }).join('');
                }

                // Nút hành động
                let actions = `<button class="btn btn-white" onclick="closeModal()">Đóng</button>`;
                if (i.trang_thai === 'Chờ duyệt' || i.trang_thai === 'Chờ tiếp nhận') {
                    actions = `
                        <button class="btn btn-white" onclick="closeModal()">Hủy</button>
                        <button class="btn btn-dark-blue" onclick="actionRequest('${i.ma_yeu_cau}', 'receive')">Tiếp nhận yêu cầu</button>
                    `;
                }
                document.getElementById('modalActions').innerHTML = actions;
            }
        });
}

function actionRequest(ma, act) {
    let payload = { action: act, ma_yeu_cau: ma };
    
    if (!confirm('Xác nhận tiếp nhận yêu cầu này để bắt đầu lập kế hoạch?')) return;

    fetch('../api/yeucau/process.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(data => {
        alert(data.message);
        if (data.success) { closeModal(); loadData(); }
    });
}

function closeModal() { document.getElementById('detailModal').classList.remove('show'); }