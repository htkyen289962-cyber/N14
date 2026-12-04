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
        const matchStatus = status === '' || r.trang_thai === status;
        const matchDate = dateF === '' || r.ngay_yeu_cau === dateF;
        return matchSearch && matchStatus && matchDate;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Không tìm thấy dữ liệu</td></tr>'; return;
    }

    filtered.forEach(r => {
        let displayStatus = r.trang_thai;
        if(r.trang_thai === 'Chờ duyệt') displayStatus = 'Chờ tiếp nhận';
        if(r.trang_thai === 'Đã duyệt') displayStatus = 'Đã tiếp nhận';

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
                document.getElementById('v_ly_do_tu_choi').textContent = i.ly_do_tu_choi || '';
                document.getElementById('rejectionReasonField').style.display = i.ly_do_tu_choi ? '' : 'none';
                
                let displayStatus = i.trang_thai;
                if(i.trang_thai === 'Chờ duyệt') displayStatus = 'Chờ tiếp nhận';
                if(i.trang_thai === 'Đã duyệt') displayStatus = 'Đã tiếp nhận';
                document.getElementById('v_tt').textContent = displayStatus;

                // Render sản phẩm và shortcut tạo BOM khi chưa có BOM hiệu lực.
                const pb = document.getElementById('v_products');
                pb.replaceChildren();
                data.products.forEach(p => {
                    const row = document.createElement('tr');
                    [p.ma_sp, p.ten_sp, p.don_vi_tinh].forEach(value => {
                        const cell = document.createElement('td');
                        cell.textContent = value || '-';
                        row.appendChild(cell);
                    });

                    const quantityCell = document.createElement('td');
                    quantityCell.style.textAlign = 'right';
                    quantityCell.textContent = Number(p.so_luong_xuat).toLocaleString('vi-VN');
                    row.appendChild(quantityCell);

                    const bomCell = document.createElement('td');
                    if (p.bom_hop_le) {
                        bomCell.textContent = p.bom_hop_le;
                    } else {
                        const status = document.createElement('span');
                        status.textContent = 'Chưa có BOM hiệu lực';
                        status.style.cssText = 'color:var(--color-tertiary); font-weight:bold; margin-right:8px;';
                        const createBomButton = document.createElement('button');
                        createBomButton.type = 'button';
                        createBomButton.className = 'btn btn-dark-blue';
                        createBomButton.textContent = 'Tạo BOM';
                        createBomButton.setAttribute('aria-label', 'Tạo BOM cho ' + p.ten_sp);
                        createBomButton.addEventListener('click', () => {
                            window.location.assign('dinhmuc.php?create=1&ma_sp=' + encodeURIComponent(p.ma_sp));
                        });
                        bomCell.append(status, createBomButton);
                    }
                    row.appendChild(bomCell);
                    pb.appendChild(row);
                });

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
                if (i.trang_thai === 'Chờ duyệt') {
                    actions = `
                        <button class="btn btn-white" onclick="closeModal()">Hủy</button>
                        <button class="btn btn-red" onclick="actionRequest('${i.ma_yeu_cau}', 'reject')">Từ chối</button>
                        <button class="btn btn-dark-blue" onclick="actionRequest('${i.ma_yeu_cau}', 'approve')">Tiếp nhận Yêu cầu</button>
                    `;
                }
                document.getElementById('modalActions').innerHTML = actions;
            }
        });
}

async function actionRequest(ma, act) {
    let payload = { action: act, ma_yeu_cau: ma, reason: '' };
    
    if (act === 'reject') {
        payload.reason = await window.showRejectionDialog({
            title: 'Từ chối yêu cầu sản xuất',
            description: 'Yêu cầu ' + ma +
                '. Hãy nêu rõ lý do để người lập biết nội dung cần điều chỉnh.'
        });
        if (payload.reason === null) return;
    } else {
        if (!confirm('Xác nhận tiếp nhận yêu cầu này để chuyển sang lập kế hoạch?')) return;
    }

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