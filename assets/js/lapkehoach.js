let planList = [];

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
            tbody.innerHTML += `<tr><td><strong>${x.ma_ke_hoach}</strong></td><td>${x.ma_yeu_cau}</td><td>${x.ten_nguoi_lap}</td><td>${x.ngay_lap.split(' ')[0]}</td><td>${x.thoi_gian_du_kien || '-'}</td><td>${x.trang_thai}</td><td style="text-align:right"><button class="btn btn-white" onclick="viewDetail('${x.ma_ke_hoach}')">Chi tiết</button></td></tr>`;
        });
}

async function openCreateModal() {
    document.getElementById('fm_thoi_gian').value = ''; document.getElementById('fm_ghi_chu').value = ''; document.getElementById('fm_products').innerHTML = '';
    const res = await fetch('../api/kehoach/get_data.php?action=create_info'); const data = await res.json();
    document.getElementById('fm_yeu_cau').innerHTML = '<option value="">-- Chọn YC --</option>' + data.yeu_cau.map(y => `<option value="${y.ma_yeu_cau}">${y.ma_yeu_cau} - ${y.muc_dich || ''}</option>`).join('');
    document.getElementById('createModal').classList.add('show');
}

async function loadRequestProducts() {
    const ma = document.getElementById('fm_yeu_cau').value;
    if(!ma) { document.getElementById('fm_products').innerHTML = ''; return; }
    const res = await fetch(`../api/kehoach/get_data.php?action=request_details&ma_yeu_cau=${ma}`);
    const data = await res.json();
    document.getElementById('fm_products').innerHTML = data.data.map(p => {
        let bomOpts = p.boms.length > 0 ? p.boms.map(b=>`<option value="${b.ma_bom}">${b.ma_bom} (v${b.version})</option>`).join('') : '<option value="">- Chưa có BOM duyệt -</option>';
        return `<tr><td data-sp="${p.ma_sp}">${p.ma_sp} - ${p.ten_sp}</td><td>${parseFloat(p.so_luong_yeu_cau)}</td><td><input type="number" class="form-input sl-ip" value="${parseFloat(p.so_luong_yeu_cau)}" min="1"></td><td><select class="form-input bom-ip">${bomOpts}</select></td></tr>`;
    }).join('');
}

function savePlan() {
    const payload = {
        action: 'add', ma_yeu_cau: document.getElementById('fm_yeu_cau').value,
        thoi_gian_du_kien: document.getElementById('fm_thoi_gian').value, ghi_chu: document.getElementById('fm_ghi_chu').value, items: []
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
    fetch(`../api/kehoach/get_data.php?action=detail&ma_ke_hoach=${ma}`).then(r=>r.json()).then(data => {
        if(data.success) {
            const i = data.info;
            document.getElementById('v_ma').textContent = `Kế hoạch: ${i.ma_ke_hoach}`; document.getElementById('v_yc').textContent = `Yêu cầu: ${i.ma_yeu_cau}`; document.getElementById('v_tt').textContent = `Trạng thái: ${i.trang_thai}`;
            document.getElementById('v_ngay').textContent = `Lập: ${i.ngay_lap}`; document.getElementById('v_han').textContent = `Hạn dự kiến: ${i.thoi_gian_du_kien||'-'}`;
            document.getElementById('v_ghi_chu').textContent = `Ghi chú: ${i.ghi_chu||'-'}`;
            document.getElementById('v_items').innerHTML = data.products.map(p=>`<tr><td>${p.ma_sp}</td><td>${p.ten_sp}</td><td>${p.don_vi_tinh}</td><td style="text-align:right">${parseFloat(p.so_luong_du_kien)}</td><td>${p.ma_bom}</td></tr>`).join('');
            document.getElementById('v_materials').innerHTML = data.materials.map(m=>`<tr><td>${m.ma_vat_tu}</td><td>${m.ten_vat_tu}</td><td style="text-align:right">${m.tong_can}</td><td style="text-align:right">${m.ton_kho}</td><td>${m.ton_kho < m.tong_can ? '<span style="color:red">Thiếu</span>' : 'Đủ'}</td></tr>`).join('');
            document.getElementById('detailModal').classList.add('show');
        }
    });
}
function closeModal(id) { document.getElementById(id).classList.remove('show'); }