let planList = [];
let currentViewingPlanId = null;
let currentDetailData = null;

document.addEventListener('DOMContentLoaded', () => {
    loadData();
    document.getElementById('searchInput').addEventListener('input', renderTable);
    document.getElementById('statusFilter').addEventListener('change', renderTable);
});

function loadData() {
    fetch('../api/kehoach/get_data.php?action=list').then(r=>r.json()).then(data => {
        if(data.success) {
            if (document.getElementById('st_cho')) document.getElementById('st_cho').textContent = data.stats.cho_duyet || 0;
            if (document.getElementById('st_da')) document.getElementById('st_da').textContent = data.stats.da_duyet || 0;
            if (document.getElementById('st_dang')) document.getElementById('st_dang').textContent = data.stats.dang_thuc_hien || 0;
            if (document.getElementById('st_tu_choi')) document.getElementById('st_tu_choi').textContent = data.stats.tu_choi || 0;
            planList = data.data;
            renderTable();
        }
    });
}

function renderTable() {
    const search = document.getElementById('searchInput').value.toLowerCase();
    const status = document.getElementById('statusFilter').value;
    const tbody = document.querySelector('#dataTable tbody'); tbody.innerHTML = '';
    planList.filter(x => (x.ma_ke_hoach.toLowerCase().includes(search) || x.ma_yeu_cau.toLowerCase().includes(search)) && (status==='' || x.trang_thai===status))
        .forEach(x => {
            tbody.innerHTML += `<tr><td><strong>${x.ma_ke_hoach}</strong></td><td>${x.ma_yeu_cau}</td><td>${x.ten_nguoi_lap}</td><td>${x.ngay_lap.split(' ')[0]}</td><td>${x.thoi_gian_du_kien || '-'}</td><td>${x.trang_thai}</td><td style="text-align:right"><button class="btn btn-white" onclick="viewDetail('${x.ma_ke_hoach}')">Chi tiết</button></td></tr>`;
        });
}

async function openCreateModal() {
    document.getElementById('createModalTitle').textContent = 'Tạo Kế hoạch Sản xuất';
    document.getElementById('btnSavePlan').textContent = 'Lưu & Gửi duyệt';
    document.getElementById('fm_ma_ke_hoach').value = '';
    document.getElementById('fm_yeu_cau').disabled = false;
    document.getElementById('fm_thoi_gian').value = '';
    document.getElementById('fm_ghi_chu').value = '';
    document.getElementById('fm_products').innerHTML = '';

    const res = await fetch('../api/kehoach/get_data.php?action=create_info');
    const data = await res.json();
    document.getElementById('fm_yeu_cau').innerHTML = '<option value="">-- Chọn YC --</option>' + data.yeu_cau.map(y => `<option value="${y.ma_yeu_cau}">${y.ma_yeu_cau} - ${y.muc_dich || ''}</option>`).join('');
    document.getElementById('createModal').classList.add('show');
}

async function openEditModal() {
    if (!currentDetailData) return;
    const info = currentDetailData.info;
    const existingProducts = currentDetailData.products || [];
    const isRejected = ['Từ chối', 'Tu choi'].includes(info.trang_thai);

    document.getElementById('createModalTitle').textContent = isRejected
        ? `Sửa & Gửi lại Kế hoạch: ${info.ma_ke_hoach}`
        : `Sửa Kế hoạch: ${info.ma_ke_hoach}`;
    document.getElementById('btnSavePlan').textContent = isRejected
        ? 'Lưu & Gửi duyệt lại'
        : 'Lưu thay đổi';

    document.getElementById('fm_ma_ke_hoach').value = info.ma_ke_hoach;
    document.getElementById('fm_thoi_gian').value = info.thoi_gian_du_kien || '';
    document.getElementById('fm_ghi_chu').value = info.ghi_chu || '';

    const ycSelect = document.getElementById('fm_yeu_cau');
    ycSelect.innerHTML = `<option value="${info.ma_yeu_cau}">${info.ma_yeu_cau}</option>`;
    ycSelect.value = info.ma_yeu_cau;
    ycSelect.disabled = true;

    await loadRequestProducts(existingProducts);

    closeModal('detailModal');
    document.getElementById('createModal').classList.add('show');
}

async function loadRequestProducts(existingProducts = null) {
    const ma = document.getElementById('fm_yeu_cau').value;
    if(!ma) { document.getElementById('fm_products').innerHTML = ''; return; }
    const res = await fetch(`../api/kehoach/get_data.php?action=request_details&ma_yeu_cau=${ma}`);
    const data = await res.json();
    const productsBody = document.getElementById('fm_products');
    productsBody.replaceChildren();
    data.data.forEach(p => {
        const matched = Array.isArray(existingProducts)
            ? existingProducts.find(item => item.ma_sp === p.ma_sp)
            : null;
        const slValue = matched ? parseFloat(matched.so_luong_du_kien) : parseFloat(p.so_luong_yeu_cau);
        const selectedBom = matched ? matched.ma_bom : '';
        const boms = Array.isArray(p.boms) ? p.boms : [];

        const row = document.createElement('tr');
        const productCell = document.createElement('td');
        productCell.dataset.sp = p.ma_sp;
        productCell.textContent = p.ma_sp + ' - ' + p.ten_sp;
        row.appendChild(productCell);

        const requestedQuantity = document.createElement('td');
        requestedQuantity.textContent = Number(p.so_luong_yeu_cau).toLocaleString('vi-VN');
        row.appendChild(requestedQuantity);

        const planQuantityCell = document.createElement('td');
        const planQuantity = document.createElement('input');
        planQuantity.type = 'number';
        planQuantity.className = 'form-input sl-ip';
        planQuantity.min = '1';
        planQuantity.value = slValue;
        planQuantityCell.appendChild(planQuantity);
        row.appendChild(planQuantityCell);

        const bomCell = document.createElement('td');
        const bomSelect = document.createElement('select');
        bomSelect.className = 'form-input bom-ip';
        if (boms.length) {
            boms.forEach(bom => {
                const option = new Option(bom.ma_bom + ' (v' + bom.version + ')', bom.ma_bom);
                bomSelect.appendChild(option);
            });
            bomSelect.value = boms.some(bom => bom.ma_bom === selectedBom)
                ? selectedBom
                : boms[0].ma_bom;
        } else {
            bomSelect.appendChild(new Option('- Chưa có BOM duyệt -', ''));
        }
        bomCell.appendChild(bomSelect);
        if (!boms.length) {
            const createBomLink = document.createElement('a');
            createBomLink.className = 'btn btn-dark-blue';
            createBomLink.href = 'dinhmuc.php?create=1&ma_sp=' + encodeURIComponent(p.ma_sp);
            createBomLink.target = '_blank';
            createBomLink.rel = 'noopener';
            createBomLink.textContent = 'Tạo BOM';
            createBomLink.style.display = 'inline-flex';
            createBomLink.style.marginTop = '8px';
            bomCell.appendChild(createBomLink);

            const note = document.createElement('small');
            note.textContent = 'BOM cần được duyệt trước khi áp dụng.';
            note.style.display = 'block';
            note.style.marginTop = '5px';
            bomCell.appendChild(note);
        }
        row.appendChild(bomCell);
        productsBody.appendChild(row);
    });
}

function savePlan() {
    const maKeHoach = document.getElementById('fm_ma_ke_hoach').value;
    const payload = {
        action: maKeHoach ? 'update' : 'add',
        ma_ke_hoach: maKeHoach,
        ma_yeu_cau: document.getElementById('fm_yeu_cau').value,
        thoi_gian_du_kien: document.getElementById('fm_thoi_gian').value,
        ghi_chu: document.getElementById('fm_ghi_chu').value,
        items: []
    };
    if(!payload.ma_yeu_cau || !payload.thoi_gian_du_kien) return alert("Vui lòng nhập đủ thông tin bắt buộc!");
    
    let valid = true;
    document.querySelectorAll('#fm_products tr').forEach(tr => {
        const sp = tr.querySelector('td').dataset.sp, sl = tr.querySelector('.sl-ip').value, bom = tr.querySelector('.bom-ip').value;
        if(!bom) valid = false; else payload.items.push({ma_sp: sp, so_luong: sl, ma_bom: bom});
    });
    if(!valid || payload.items.length === 0) return alert("Có sản phẩm chưa có định mức BOM hợp lệ. Vui lòng lập BOM trước khi tạo kế hoạch!");

    fetch('../api/kehoach/process.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(payload) })
        .then(r => r.json()).then(d => { alert(d.message); if(d.success) { closeModal('createModal'); loadData(); } });
}

function viewDetail(ma) {
    currentViewingPlanId = ma;
    fetch(`../api/kehoach/get_data.php?action=detail&ma_ke_hoach=${ma}`).then(r=>r.json()).then(data => {
        if(data.success) {
            currentDetailData = data;
            const i = data.info;
            document.getElementById('v_ma').textContent = `Kế hoạch: ${i.ma_ke_hoach}`;
            document.getElementById('v_yc').textContent = `Yêu cầu: ${i.ma_yeu_cau}`;
            document.getElementById('v_tt').textContent = `Trạng thái: ${i.trang_thai}`;
            document.getElementById('v_ngay').textContent = `Lập: ${i.ngay_lap}`;
            document.getElementById('v_han').textContent = `Hạn dự kiến: ${i.thoi_gian_du_kien||'-'}`;
            document.getElementById('v_ghi_chu').textContent = `Ghi chú: ${i.ghi_chu||'-'}`;

            const rejectReasonEl = document.getElementById('v_ly_do_tu_choi');
            if (['Từ chối', 'Tu choi'].includes(i.trang_thai) && i.ly_do_tu_choi) {
                rejectReasonEl.textContent = `Lý do từ chối: ${i.ly_do_tu_choi}`;
                rejectReasonEl.style.display = 'block';
            } else {
                rejectReasonEl.style.display = 'none';
            }

            document.getElementById('v_items').innerHTML = data.products.map(p=>`<tr><td>${p.ma_sp}</td><td>${p.ten_sp}</td><td>${p.don_vi_tinh}</td><td style="text-align:right">${parseFloat(p.so_luong_du_kien)}</td><td>${p.ma_bom}</td></tr>`).join('');
            document.getElementById('v_materials').innerHTML = data.materials.map(m=>`<tr><td>${m.ma_vat_tu}</td><td>${m.ten_vat_tu}</td><td style="text-align:right">${m.tong_can}</td><td style="text-align:right">${m.ton_kho}</td><td>${m.ton_kho < m.tong_can ? '<span style="color:red">Thiếu</span>' : 'Đủ'}</td></tr>`).join('');

            const btnEdit = document.getElementById('btnEditPlan');
            const btnDelete = document.getElementById('btnDeletePlan');
            const editableStatuses = ['Chờ duyệt', 'Cho duyet', 'Từ chối', 'Tu choi'];
            const canModify = editableStatuses.includes(i.trang_thai);

            if (canModify) {
                const isRejected = ['Từ chối', 'Tu choi'].includes(i.trang_thai);
                btnEdit.textContent = isRejected ? 'Sửa & Gửi duyệt lại' : 'Sửa kế hoạch';
                btnEdit.style.display = 'inline-flex';
                btnDelete.style.display = 'inline-flex';
            } else {
                btnEdit.style.display = 'none';
                btnDelete.style.display = 'none';
            }

            document.getElementById('detailModal').classList.add('show');
        }
    });
}

function deletePlan() {
    if (!currentViewingPlanId) return;
    if (!confirm(`Bạn có chắc chắn muốn xóa kế hoạch ${currentViewingPlanId} không?`)) return;

    fetch('../api/kehoach/process.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'delete',
            ma_ke_hoach: currentViewingPlanId
        })
    })
    .then(r => r.json())
    .then(d => {
        alert(d.message);
        if (d.success) {
            closeModal('detailModal');
            loadData();
        }
    });
}

function closeModal(id) {
    document.getElementById(id).classList.remove('show');
    if (id === 'detailModal') currentViewingPlanId = null;
}