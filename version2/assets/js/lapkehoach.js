let planList = [];
let currentPlanInfo = null;
let productRequests = {};
let materialCheckSequence = 0;

document.addEventListener('DOMContentLoaded', () => {
    loadData();
    document.getElementById('searchInput').addEventListener('input', renderTable);
    document.getElementById('statusFilter').addEventListener('change', renderTable);
});

function loadData() {
    fetch('../api/kehoach/get_data.php?action=list').then(r=>r.json()).then(data => {
        if(data.success) {
            document.getElementById('st_cho').textContent = data.stats.cho_duyet || 0;
            document.getElementById('st_da').textContent = data.stats.da_duyet || 0;
            document.getElementById('st_dang').textContent = data.stats.dang_thuc_hien || 0;
            document.getElementById('st_tu_choi').textContent = data.stats.tu_choi || 0;
            planList = data.data; renderTable();
        }
    });
}

function renderTable() {
    const search = document.getElementById('searchInput').value.toLowerCase();
    const status = document.getElementById('statusFilter').value;
    const tbody = document.querySelector('#dataTable tbody'); tbody.innerHTML = '';
    planList.filter(x => (x.ma_ke_hoach.toLowerCase().includes(search) || x.ma_yeu_cau.toLowerCase().includes(search)) && (status==='' || x.trang_thai===status))
        .forEach(x => {
            tbody.innerHTML += `<tr><td><strong>${x.ma_ke_hoach}</strong></td><td>${x.ma_yeu_cau}</td><td>${x.ten_nguoi_lap}</td><td>${x.ngay_lap.split(' ')[0]}</td><td>${x.thoi_gian_du_kien || '-'}</td><td>${x.trang_thai}</td><td style="text-align:right"><button class="btn btn-white" onclick="viewDetail('${x.ma_ke_hoach}')">Chi tiết</button>${x.trang_thai === 'Từ chối' ? ` <button class="btn btn-dark-blue" onclick="editPlan('${x.ma_ke_hoach}')">Sửa & gửi lại</button>` : ''}</td></tr>`;
        });
}

async function openCreateModal() {
    document.getElementById('fm_ma_ke_hoach').value = '';
    document.getElementById('planModalTitle').textContent = 'Tạo Kế hoạch Sản xuất';
    document.getElementById('fm_yeu_cau').disabled = false;
    document.getElementById('fm_thoi_gian').value = ''; document.getElementById('fm_ghi_chu').value = ''; document.getElementById('fm_products').innerHTML = '';
    document.getElementById('materialWarning').style.display = 'none';
    const res = await fetch('../api/kehoach/get_data.php?action=create_info'); const data = await res.json();
    document.getElementById('fm_yeu_cau').innerHTML = '<option value="">-- Chọn YC --</option>' + data.yeu_cau.map(y => `<option value="${y.ma_yeu_cau}">${y.ma_yeu_cau} - ${y.muc_dich || ''}</option>`).join('');
    document.getElementById('createModal').classList.add('show');
}

async function loadRequestProducts() {
    const ma = document.getElementById('fm_yeu_cau').value;
    if(!ma) { document.getElementById('fm_products').innerHTML = ''; return; }
    const res = await fetch(`../api/kehoach/get_data.php?action=request_details&ma_yeu_cau=${ma}`);
    const data = await res.json();
    productRequests = {};
    document.getElementById('fm_products').innerHTML = data.data.map(p => {
        productRequests[p.ma_sp] = parseFloat(p.so_luong_yeu_cau);
        let bomOpts = p.boms.length > 0 ? p.boms.map(b=>`<option value="${b.ma_bom}">${b.ma_bom} (v${b.version})</option>`).join('') : '<option value="">- Chưa có BOM duyệt -</option>';
        return `<tr><td data-sp="${p.ma_sp}">${p.ma_sp} - ${p.ten_sp}</td><td>${parseFloat(p.so_luong_yeu_cau)}</td><td><input type="number" class="form-input sl-ip" value="${parseFloat(p.so_luong_yeu_cau)}" min="0.001" max="${parseFloat(p.so_luong_yeu_cau)}" step="0.001" oninput="checkMaterials()"></td><td><select class="form-input bom-ip" onchange="checkMaterials()">${bomOpts}</select></td></tr>`;
    }).join('');
    checkMaterials();
}

async function checkMaterials() {
    const sequence = ++materialCheckSequence;
    const items = [];
    document.querySelectorAll('#fm_products tr').forEach(tr => {
        const quantity = tr.querySelector('.sl-ip').value;
        const bom = tr.querySelector('.bom-ip').value;
        if (bom && quantity > 0) items.push({ ma_bom: bom, so_luong: quantity });
    });
    const warning = document.getElementById('materialWarning');
    if (!items.length) { warning.style.display = 'none'; return; }
    try {
        const response = await fetch('../api/kehoach/get_data.php?action=material_check', {
            method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({items})
        });
        const result = await response.json();
        if (sequence !== materialCheckSequence) return;
        if (!result.success) throw new Error(result.message || 'Không thể đối chiếu tồn kho.');
        const shortages = result.data.filter(item => parseFloat(item.ton_kho) < parseFloat(item.tong_can));
        warning.style.display = 'block';
        warning.textContent = shortages.length
            ? 'Cảnh báo thiếu vật tư: ' + shortages.map(item => `${item.ma_vat_tu} ${item.ten_vat_tu}: cần ${item.tong_can}, tồn ${item.ton_kho}`).join('; ') + '. Có thể lưu kế hoạch nhưng cần xử lý nguồn vật tư.'
            : 'Đối chiếu vật tư: tồn kho hiện tại đáp ứng nhu cầu dự kiến.';
    } catch (error) {
        if (sequence !== materialCheckSequence) return;
        warning.style.display = 'block';
        warning.textContent = error.message;
    }
}

function savePlan() {
    const payload = {
        action: document.getElementById('fm_ma_ke_hoach').value ? 'resubmit' : 'add',
        ma_ke_hoach: document.getElementById('fm_ma_ke_hoach').value,
        ma_yeu_cau: document.getElementById('fm_yeu_cau').value,
        thoi_gian_du_kien: document.getElementById('fm_thoi_gian').value, ghi_chu: document.getElementById('fm_ghi_chu').value, items: []
    };
    if(!payload.ma_yeu_cau || !payload.thoi_gian_du_kien) return alert("Vui lòng nhập đủ thông tin bắt buộc!");
    
    let valid = true;
    document.querySelectorAll('#fm_products tr').forEach(tr => {
        const sp = tr.querySelector('td').dataset.sp, sl = tr.querySelector('.sl-ip').value, bom = tr.querySelector('.bom-ip').value;
        if(!bom || !Number.isFinite(Number(sl)) || Number(sl) <= 0 || Number(sl) > productRequests[sp]) valid = false;
        else payload.items.push({ma_sp: sp, so_luong: sl, ma_bom: bom});
    });
    if(!valid || payload.items.length === 0) return alert("Có sản phẩm chưa có định mức BOM hợp lệ. Vui lòng lập BOM trước khi tạo kế hoạch!");

    fetch('../api/kehoach/process.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(payload) })
        .then(r => r.json()).then(d => { alert(d.message); if(d.success) { closeModal('createModal'); loadData(); } });
}

function viewDetail(ma) {
    fetch(`../api/kehoach/get_data.php?action=detail&ma_ke_hoach=${ma}`).then(r=>r.json()).then(data => {
        if(data.success) {
            const i = data.info;
            currentPlanInfo = i;
            document.getElementById('v_ma').textContent = `Kế hoạch: ${i.ma_ke_hoach}`; document.getElementById('v_yc').textContent = `Yêu cầu: ${i.ma_yeu_cau}`; document.getElementById('v_tt').textContent = `Trạng thái: ${i.trang_thai}`;
            document.getElementById('v_ngay').textContent = `Lập: ${i.ngay_lap}`; document.getElementById('v_han').textContent = `Hạn dự kiến: ${i.thoi_gian_du_kien||'-'}`;
            document.getElementById('v_ghi_chu').textContent = `Ghi chú: ${i.ghi_chu||'-'}`;
            document.getElementById('v_ly_do').textContent = i.ly_do_tu_choi ? `Lý do từ chối: ${i.ly_do_tu_choi}` : '';
            document.getElementById('editRejectedPlan').style.display = i.trang_thai === 'Từ chối' ? '' : 'none';
            document.getElementById('v_items').innerHTML = data.products.map(p=>`<tr><td>${p.ma_sp}</td><td>${p.ten_sp}</td><td>${p.don_vi_tinh}</td><td style="text-align:right">${parseFloat(p.so_luong_du_kien)}</td><td>${p.ma_bom}</td></tr>`).join('');
            document.getElementById('v_materials').innerHTML = data.materials.map(m=>`<tr><td>${m.ma_vat_tu}</td><td>${m.ten_vat_tu}</td><td style="text-align:right">${m.tong_can}</td><td style="text-align:right">${m.ton_kho}</td><td>${m.ton_kho < m.tong_can ? '<span style="color:red">Thiếu</span>' : 'Đủ'}</td></tr>`).join('');
            document.getElementById('detailModal').classList.add('show');
        }
    });
}
async function editPlan(ma) {
    const response = await fetch(`../api/kehoach/get_data.php?action=detail&ma_ke_hoach=${encodeURIComponent(ma)}`);
    const data = await response.json();
    if (!data.success) return alert(data.message || 'Không thể tải kế hoạch.');
    if (!data.info || data.info.trang_thai !== 'Từ chối') return alert('Chỉ được sửa kế hoạch bị từ chối.');
    const requestResponse = await fetch(`../api/kehoach/get_data.php?action=request_details&ma_yeu_cau=${encodeURIComponent(data.info.ma_yeu_cau)}`);
    const requestData = await requestResponse.json();
    if (!requestData.success) return alert(requestData.message || 'Không thể tải chi tiết yêu cầu gốc.');

    document.getElementById('fm_ma_ke_hoach').value = ma;
    document.getElementById('planModalTitle').textContent = `Sửa kế hoạch ${ma} và gửi duyệt lại`;
    document.getElementById('fm_yeu_cau').innerHTML = `<option value="${data.info.ma_yeu_cau}">${data.info.ma_yeu_cau}</option>`;
    document.getElementById('fm_yeu_cau').value = data.info.ma_yeu_cau;
    document.getElementById('fm_yeu_cau').disabled = true;
    document.getElementById('fm_thoi_gian').value = data.info.thoi_gian_du_kien || '';
    document.getElementById('fm_ghi_chu').value = data.info.ghi_chu || '';
    productRequests = {};
    document.getElementById('fm_products').innerHTML = requestData.data.map(request => {
        const existing = data.products.find(product => product.ma_sp === request.ma_sp);
        const quantity = existing ? parseFloat(existing.so_luong_du_kien) : parseFloat(request.so_luong_yeu_cau);
        productRequests[request.ma_sp] = parseFloat(request.so_luong_yeu_cau);
        const bomOptions = request.boms.map(bom => `<option value="${bom.ma_bom}" ${existing && existing.ma_bom === bom.ma_bom ? 'selected' : ''}>${bom.ma_bom} (v${bom.version})</option>`).join('');
        return `<tr><td data-sp="${request.ma_sp}">${request.ma_sp} - ${request.ten_sp}</td><td>${parseFloat(request.so_luong_yeu_cau)}</td><td><input type="number" class="form-input sl-ip" value="${quantity}" min="0.001" max="${parseFloat(request.so_luong_yeu_cau)}" step="0.001" oninput="checkMaterials()"></td><td><select class="form-input bom-ip" onchange="checkMaterials()">${bomOptions}</select></td></tr>`;
    }).join('');
    document.getElementById('materialWarning').style.display = 'none';
    document.getElementById('detailModal').classList.remove('show');
    document.getElementById('createModal').classList.add('show');
    checkMaterials();
}

function editRejectedPlan() {
    if (currentPlanInfo) editPlan(currentPlanInfo.ma_ke_hoach);
}
function closeModal(id) { document.getElementById(id).classList.remove('show'); }