let orderList = [];
let approvedPlans = [];
let planDetails = [];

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
        const matchSearch = o.ma_lenh.toLowerCase().includes(search) || o.ten_sp.toLowerCase().includes(search) || o.ma_sp.toLowerCase().includes(search);
        const matchStatus = status === '' || o.trang_thai === status;
        return matchSearch && matchStatus;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding: 20px;">Không tìm thấy dữ liệu</td></tr>';
        return;
    }

    filtered.forEach(o => {
        const ton = parseFloat(o.so_luong_xuat);
        let actions = `<button class="btn btn-white" onclick="viewDetail('${o.ma_lenh}')">Chi tiết</button>`;
        if (['Chờ thực hiện', 'Cho thuc hien', 'Chờ duyệt'].includes(o.trang_thai)) {
            if (o.trang_thai === 'Chờ thực hiện' || o.trang_thai === 'Cho thuc hien') actions += ` <button class="btn btn-dark-blue" onclick="updateOrderStatus('${o.ma_lenh}', 'Đang thực hiện')">Bắt đầu</button>`;
            actions += ` <button class="btn btn-red" onclick="cancelOrder('${o.ma_lenh}')">Hủy</button>`;
        }
        if (o.trang_thai === 'Đang thực hiện' || o.trang_thai === 'Dang thuc hien') actions += ` <button class="btn btn-red" onclick="updateOrderStatus('${o.ma_lenh}', 'Tạm dừng')">Tạm dừng</button>`;
        if (o.trang_thai === 'Tạm dừng' || o.trang_thai === 'Tam dung') actions += ` <button class="btn btn-dark-blue" onclick="updateOrderStatus('${o.ma_lenh}', 'Đang thực hiện')">Mở lại</button>`;

        tbody.innerHTML += `
            <tr>
                <td><strong>${o.ma_lenh}</strong></td>
                <td>${o.ma_sp}</td>
                <td>${o.ten_sp}</td>
                <td>${ton}</td>
                <td>${o.ngay_bat_dau || '-'}</td>
                <td>${o.han_hoan_thanh || '-'}</td>
                <td>${o.trang_thai}</td>
                <td style="text-align: right;">${actions}</td>
            </tr>
        `;
    });
}

function updateOrderStatus(ma_lenh, trang_thai) {
    const currentStatus = String((orderList.find(order => order.ma_lenh === ma_lenh) || {}).trang_thai || '').toLowerCase();
    const verb = trang_thai === 'Tạm dừng' ? 'tạm dừng' : (/tạm|tam|paused/.test(currentStatus) ? 'mở lại' : 'bắt đầu');
    if (!confirm(`Xác nhận ${verb} lệnh ${ma_lenh}?`)) return;
    fetch('../api/lenhsx/process.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'update_status', ma_lenh, trang_thai})
    }).then(async response => {
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Không thể cập nhật trạng thái.');
        alert(data.message);
        loadOrders();
    }).catch(error => alert(error.message));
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
            // Gán mã vào input ẩn VÀ hiển thị ra thẻ span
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
    const productSelection = document.getElementById('fm_ma_sp').value.split('::');
    const payload = {
        action: 'add',
        // Gửi lại mã lệnh từ form lên server
        ma_lenh: document.getElementById('fm_ma_lenh').value,
        ma_ke_hoach: document.getElementById('fm_ma_ke_hoach').value,
        ma_sp: productSelection[0],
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
    .then(res => {
        if (!res.ok) throw new Error('Lỗi API process.php');
        return res.json();
    })
    .then(data => {
        alert(data.message);
        if(data.success) {
            closeCreateModal();
            loadOrders();
        }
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
    document.getElementById('fm_so_luong').value = '';

    if (ma_kh) {
        const spInPlan = planDetails.filter(d => d.ma_ke_hoach === ma_kh);
        spInPlan.forEach(p => {
            spSelect.innerHTML += `<option value="${p.ma_sp}::${p.ma_bom}">${p.ma_sp} - ${p.ten_sp} / ${p.ma_bom} (còn ${parseFloat(p.so_luong_con_lai)})</option>`;
        });
    }
}

function handleProductChange() {
    const ma_kh = document.getElementById('fm_ma_ke_hoach').value;
    const selection = document.getElementById('fm_ma_sp').value.split('::');
    const ma_sp = selection[0];
    const ma_bom = selection[1];
    const detail = planDetails.find(d => d.ma_ke_hoach === ma_kh && d.ma_sp === ma_sp && d.ma_bom === ma_bom);
    
    if (detail) {
        document.getElementById('fm_ma_bom').value = detail.ma_bom;
        document.getElementById('fm_so_luong').value = parseFloat(detail.so_luong_con_lai);
        document.getElementById('fm_so_luong').max = parseFloat(detail.so_luong_con_lai);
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
                document.getElementById('v_trang_thai').textContent = info.trang_thai;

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