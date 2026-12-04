let orderList = [];
let approvedPlans = [];
let planDetails = [];

function normalizeOrderStatus(status) {
    const map = {
        'Cho duyet': 'Chờ duyệt',
        'Cho thuc hien': 'Chờ thực hiện',
        'Dang thuc hien': 'Đang thực hiện',
        'Hoan thanh': 'Hoàn thành',
        'Huy': 'Hủy'
    };
    return map[status] || status || '-';
}

document.addEventListener('DOMContentLoaded', () => {
    loadOrders();
    document.getElementById('searchInput').addEventListener('input', renderTable);
    document.getElementById('statusFilter').addEventListener('change', renderTable);
});

function loadOrders() {
    fetch('../api/lenhsx/get_list.php')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                orderList = data.data;
                renderTable();
            }
        });
}

function renderTable() {
    const search = document.getElementById('searchInput').value.toLowerCase();
    const status = document.getElementById('statusFilter').value;
    const tbody = document.querySelector('#orderTable tbody');
    tbody.innerHTML = '';

    const filtered = orderList.filter(o => {
        const displayStatus = normalizeOrderStatus(o.trang_thai);
        const matchSearch = o.ma_lenh.toLowerCase().includes(search) || o.ten_sp.toLowerCase().includes(search) || o.ma_sp.toLowerCase().includes(search);
        const matchStatus = status === '' || displayStatus === status;
        return matchSearch && matchStatus;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding: 20px;">Không tìm thấy dữ liệu</td></tr>';
        return;
    }

    filtered.forEach(o => {
        const ton = parseFloat(o.so_luong_xuat);
        const displayStatus = normalizeOrderStatus(o.trang_thai);
        let actions = `<button class="btn btn-white" onclick="viewDetail('${o.ma_lenh}')">Chi tiết</button>`;
        if (displayStatus === 'Chờ thực hiện' || displayStatus === 'Chờ duyệt') {
            actions += ` <button class="btn btn-red" onclick="cancelOrder('${o.ma_lenh}')">Hủy</button>`;
        }

        tbody.innerHTML += `
            <tr>
                <td><strong>${o.ma_lenh}</strong></td>
                <td>${o.ma_sp}</td>
                <td>${o.ten_sp}</td>
                <td>${ton}</td>
                <td>${o.ngay_bat_dau || '-'}</td>
                <td>${o.han_hoan_thanh || '-'}</td>
                <td>${displayStatus}</td>
                <td style="text-align: right;">${actions}</td>
            </tr>
        `;
    });
}

async function openCreateModal() {
    try {
        document.getElementById('createForm').reset();
        
        // Hiển thị trạng thái đang tải
        document.getElementById('text_ma_lenh').textContent = "Đang cấp mã...";
        document.getElementById('fm_ma_lenh').value = "";
        
        // 1. Gọi API lấy mã lệnh tiếp theo
        const resId = await fetch('../api/lenhsx/get_next_id.php');
        if (!resId.ok) throw new Error(`Lỗi API get_next_id.php (Mã lỗi: ${resId.status})`);
        const dataId = await resId.json();
        
        if (dataId.success) {
            document.getElementById('fm_ma_lenh').value = dataId.next_id;
            document.getElementById('text_ma_lenh').textContent = dataId.next_id;
        } else {
            document.getElementById('text_ma_lenh').textContent = "Lỗi cấp mã";
            console.error("Lỗi cấp mã:", dataId.message);
        }

        // 2. Load kế hoạch đã duyệt
        const res = await fetch('../api/lenhsx/get_plans.php');
        if (!res.ok) throw new Error(`Lỗi API get_plans.php (Mã lỗi: ${res.status})`);
        const data = await res.json();
        
        if(data.success) {
            approvedPlans = data.plans;
            planDetails = data.details;

            if (approvedPlans.length === 0) {
                alert('Không còn kế hoạch đã duyệt có số lượng được phép lập lệnh.');
                return;
            }
            
            const planSelect = document.getElementById('fm_ma_ke_hoach');
            planSelect.innerHTML = '<option value="">-- Chọn kế hoạch --</option>';
            approvedPlans.forEach(p => {
                planSelect.innerHTML += `<option value="${p.ma_ke_hoach}">${p.ma_ke_hoach} (YC: ${p.ma_yeu_cau})</option>`;
            });
            
            document.getElementById('createModal').classList.add('show');
        } else {
            alert("Lỗi tải kế hoạch: " + data.message);
        }
    } catch (error) {
        console.error(error);
        alert("Lỗi khi mở form: " + error.message);
    }
}

function saveOrder(e) {
    e.preventDefault();
    const payload = {
        action: 'add',
        ma_lenh: document.getElementById('fm_ma_lenh').value,
        ma_ke_hoach: document.getElementById('fm_ma_ke_hoach').value,
        ma_sp: document.getElementById('fm_ma_sp').value,
        ma_bom: document.getElementById('fm_ma_bom').value,
        so_luong: document.getElementById('fm_so_luong').value,
        ngay_bd: document.getElementById('fm_ngay_bd').value,
        ngay_kt: document.getElementById('fm_ngay_kt').value
    };

    fetch('../api/lenhsx/process.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    })
    .then(async res => {
        const data = await res.json().catch(() => {
            throw new Error(`API process.php trả về dữ liệu không hợp lệ (HTTP ${res.status}).`);
        });

        if (!res.ok) {
            const serverMessage = data && (data.message || data.error);
            throw new Error(res.status < 500 && serverMessage
                ? serverMessage
                : `Lỗi API process.php (HTTP ${res.status}).`);
        }
        if (!data || typeof data.success !== 'boolean') {
            throw new Error('API process.php trả về dữ liệu không hợp lệ.');
        }
        if (!data.success) {
            throw new Error(data.message || 'Không thể lưu lệnh sản xuất.');
        }
        return data;
    })
    .then(data => {
        alert(data.message || 'Đã tạo lệnh sản xuất.');
        closeCreateModal();
        loadOrders();
    })
    .catch(err => {
        console.error(err);
        alert("Lỗi lưu dữ liệu: " + err.message);
    });
}

function handlePlanChange() {
    const ma_kh = document.getElementById('fm_ma_ke_hoach').value;
    const spSelect = document.getElementById('fm_ma_sp');
    spSelect.innerHTML = '<option value="">-- Chọn sản phẩm --</option>';
    document.getElementById('fm_ma_bom').value = '';
    const quantityInput = document.getElementById('fm_so_luong');
    quantityInput.value = '';
    quantityInput.max = '';

    if (ma_kh) {
        const spInPlan = planDetails.filter(d => d.ma_ke_hoach === ma_kh);
        spInPlan.forEach(p => {
            const availableQuantity = Number(p.so_luong_con_lai);
            const option = document.createElement('option');
            option.value = p.ma_sp;
            option.textContent = `${p.ma_sp} - ${p.ten_sp} · BOM ${p.ma_bom} (còn tối đa ${availableQuantity.toLocaleString('vi-VN')})`;
            option.dataset.bom = p.ma_bom;
            spSelect.appendChild(option);
        });
    }
}

function handleProductChange() {
    const ma_kh = document.getElementById('fm_ma_ke_hoach').value;
    const ma_sp = document.getElementById('fm_ma_sp').value;
    const selectedOption = document.getElementById('fm_ma_sp').selectedOptions[0];
    const ma_bom = selectedOption ? selectedOption.dataset.bom : '';
    const detail = planDetails.find(d => d.ma_ke_hoach === ma_kh && d.ma_sp === ma_sp && d.ma_bom === ma_bom);
    
    if (detail) {
        document.getElementById('fm_ma_bom').value = detail.ma_bom;
        const quantityInput = document.getElementById('fm_so_luong');
        quantityInput.max = detail.so_luong_con_lai;
        quantityInput.value = detail.so_luong_con_lai;
    }
}

function closeCreateModal() {
    document.getElementById('createModal').classList.remove('show');
}

function cancelOrder(ma_lenh) {
    if (!confirm('Bạn có chắc chắn muốn hủy lệnh ' + ma_lenh + ' không?')) return;
    
    fetch('../api/lenhsx/process.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ action: 'cancel', ma_lenh: ma_lenh })
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        if(data.success) loadOrders();
    });
}

function viewDetail(ma_lenh) {
    document.getElementById('v_materials').innerHTML = '<tr><td colspan="4">Đang tải...</td></tr>';
    document.getElementById('detailModal').classList.add('show');

    fetch(`../api/lenhsx/get_detail.php?ma_lenh=${ma_lenh}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const info = data.info;
                document.getElementById('detailModalTitle').textContent = `Chi tiết Lệnh: ${info.ma_lenh}`;
                document.getElementById('v_ma_lenh').textContent = info.ma_lenh;
                document.getElementById('v_san_pham').textContent = `${info.ma_sp} - ${info.ten_sp}`;
                document.getElementById('v_so_luong').textContent = parseFloat(info.so_luong_xuat) + ' ' + info.dvt_sp;
                document.getElementById('v_ma_bom').textContent = info.ma_bom;
                document.getElementById('v_ma_kh').textContent = info.ma_ke_hoach || '-';
                document.getElementById('v_trang_thai').textContent = normalizeOrderStatus(info.trang_thai);
                document.getElementById('v_ly_do_tu_choi').textContent = info.ly_do_tu_choi || '';
                document.getElementById('rejectionReasonField').style.display = info.ly_do_tu_choi ? '' : 'none';

                const mBody = document.getElementById('v_materials');
                mBody.innerHTML = '';
                data.materials.forEach(m => {
                    mBody.innerHTML += `
                        <tr>
                            <td>${m.ma_vat_tu}</td>
                            <td>${m.ten_vat_tu}</td>
                            <td>${m.don_vi_tinh}</td>
                            <td style="text-align: right; font-weight: bold;">${parseFloat(m.so_luong_can_cap)}</td>
                        </tr>
                    `;
                });
            }
        });
}

function closeDetailModal() {
    document.getElementById('detailModal').classList.remove('show');
}