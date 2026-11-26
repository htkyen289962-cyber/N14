let currentPlans = [];
let currentViewingId = null;

document.addEventListener('DOMContentLoaded', () => {
    loadPlans();
    document.getElementById('searchInput').addEventListener('input', renderTable);
    document.getElementById('statusFilter').addEventListener('change', renderTable);
});

function loadPlans() {
    const tbody = document.querySelector('#planTable tbody');
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding: 20px;">Đang tải dữ liệu...</td></tr>';

    fetch('../api/kehoach/get_list.php')
        .then(res => {
            if (!res.ok) throw new Error('Không tìm thấy API get_list.php (Lỗi ' + res.status + ')');
            return res.json();
        })
        .then(data => {
            if (data.success) {
                document.getElementById('stat-total').textContent = data.stats.tong_so || 0;
                document.getElementById('stat-pending').textContent = data.stats.cho_duyet || 0;
                document.getElementById('stat-approved').textContent = data.stats.da_duyet || 0;
                document.getElementById('stat-rejected').textContent = data.stats.tu_choi || 0;
                
                currentPlans = data.data;
                renderTable();
            } else {
                tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; padding: 20px; color: red;">Lỗi API: ${data.message}</td></tr>`;
            }
        })
        .catch(err => {
            console.error(err);
            tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; padding: 20px; color: red;">${err.message}</td></tr>`;
        });
}

function renderTable() {
    const search = document.getElementById('searchInput').value.toLowerCase();
    const status = document.getElementById('statusFilter').value;
    const tbody = document.querySelector('#planTable tbody');
    tbody.innerHTML = '';

    const filtered = currentPlans.filter(p => {
        const matchSearch = p.ma_ke_hoach.toLowerCase().includes(search) || p.ma_yeu_cau.toLowerCase().includes(search);
        const matchStatus = status === '' || p.trang_thai === status;
        return matchSearch && matchStatus;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding: 20px;">Không tìm thấy dữ liệu</td></tr>';
        return;
    }

    filtered.forEach(p => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><strong>${p.ma_ke_hoach}</strong></td>
            <td>${p.ma_yeu_cau}</td>
            <td>${p.nguoi_lap}</td>
            <td>${p.ngay_lap.substring(0, 10)}</td>
            <td>${p.thoi_gian_du_kien ? p.thoi_gian_du_kien : '-'}</td>
            <td>${p.trang_thai}</td>
            <td style="text-align: right;">
                <button class="btn btn-white" onclick="viewDetail('${p.ma_ke_hoach}')">Xem chi tiết</button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function viewDetail(id) {
    currentViewingId = id;
    fetch(`../api/kehoach/get_detail.php?ma_ke_hoach=${id}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const info = data.info;
                document.getElementById('modalTitle').textContent = `Chi tiết Kế hoạch: ${info.ma_ke_hoach}`;
                document.getElementById('v_ma_kh').textContent = info.ma_ke_hoach;
                document.getElementById('v_ma_yc').textContent = info.ma_yeu_cau;
                document.getElementById('v_nguoi_lap').textContent = info.ten_nguoi_lap;
                document.getElementById('v_ngay_lap').textContent = info.ngay_lap;
                document.getElementById('v_du_kien').textContent = info.thoi_gian_du_kien || '-';
                document.getElementById('v_muc_dich').textContent = info.muc_dich || '-';
                document.getElementById('v_ghi_chu').textContent = info.ghi_chu || '-';

                const pBody = document.getElementById('v_products');
                pBody.innerHTML = '';
                data.products.forEach(p => {
                    pBody.innerHTML += `<tr>
                        <td>${p.ma_sp}</td><td>${p.ten_sp}</td><td>${p.don_vi_tinh}</td>
                        <td>${p.ma_bom}</td><td><strong>${parseFloat(p.so_luong_du_kien)}</strong></td>
                    </tr>`;
                });

                const mBody = document.getElementById('v_materials');
                mBody.innerHTML = '';
                let isValidInventory = true;
                data.materials.forEach(m => {
                    const can = parseFloat(m.so_luong_can);
                    const ton = parseFloat(m.ton_kho_hien_tai);
                    const isEnough = ton >= can;
                    if(!isEnough) isValidInventory = false;
                    
                    mBody.innerHTML += `<tr>
                        <td>${m.ma_vat_tu}</td><td>${m.ten_vat_tu}</td><td>${m.don_vi_tinh}</td>
                        <td>${can}</td>
                        <td style="${!isEnough ? 'color: var(--color-tertiary); font-weight:bold;' : ''}">${ton}</td>
                        <td>${isEnough ? 'Đủ' : '<span style="color: var(--color-tertiary);">Thiếu</span>'}</td>
                    </tr>`;
                });

                document.getElementById('rejectReasonBlock').style.display = 'none';
                document.getElementById('txtRejectReason').value = '';
                
                if (info.trang_thai === 'Cho duyet' || info.trang_thai === 'Chờ duyệt') {
                    document.getElementById('btnApprove').style.display = 'inline-flex';
                    document.getElementById('btnShowReject').style.display = 'inline-flex';
                    document.getElementById('btnConfirmReject').style.display = 'none';
                } else {
                    document.getElementById('btnApprove').style.display = 'none';
                    document.getElementById('btnShowReject').style.display = 'none';
                    document.getElementById('btnConfirmReject').style.display = 'none';
                }

                document.getElementById('detailModal').classList.add('show');
            }
        });
}

function showRejectInput() {
    document.getElementById('rejectReasonBlock').style.display = 'block';
    document.getElementById('btnShowReject').style.display = 'none';
    document.getElementById('btnConfirmReject').style.display = 'inline-flex';
    document.getElementById('btnApprove').style.display = 'none';
}

function processPlan(action) {
    const lyDo = document.getElementById('txtRejectReason').value;
    
    if (action === 'tuchoi' && lyDo.trim() === '') {
        alert('Vui lòng nhập lý do từ chối.');
        return;
    }

    if (!confirm(`Bạn có chắc chắn muốn ${action === 'duyet' ? 'PHÊ DUYỆT' : 'TỪ CHỐI'} kế hoạch này?`)) return;

    fetch('../api/kehoach/process.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            ma_ke_hoach: currentViewingId,
            action: action,
            ly_do: lyDo
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            closeModal();
            loadPlans(); 
        } else {
            alert(data.message);
        }
    });
}

function closeModal() {
    document.getElementById('detailModal').classList.remove('show');
    currentViewingId = null;
}