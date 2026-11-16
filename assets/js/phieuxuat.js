let list = [], items = [];
document.addEventListener('DOMContentLoaded', loadData);

function loadData() {
    fetch('../api/kho/xuat_vattu.php?action=list').then(r=>r.json()).then(d => { list = d.data; renderTable(); });
}
function renderTable() {
    const s = document.getElementById('search').value.toLowerCase();
    const st = document.getElementById('statusFilter').value;
    const tb = document.querySelector('#dataTable tbody'); tb.innerHTML = '';
    list.filter(x => (x.ma_phieu_xuat.toLowerCase().includes(s) || x.ma_lenh.toLowerCase().includes(s)) && (st === '' || x.trang_thai === st))
        .forEach(x => {
            tb.innerHTML += `<tr><td><strong>${x.ma_phieu_xuat}</strong></td><td>${x.ma_lenh}</td><td>${x.ten_kho}</td><td>${x.nguoi_lap}</td><td>${x.ngay_lap}</td><td>${x.trang_thai}</td><td style="text-align:right"><button class="btn btn-white" onclick="viewDetail('${x.ma_phieu_xuat}','${x.trang_thai}')">Chi tiết</button></td></tr>`;
        });
}
async function openCreateModal() {
    document.getElementById('fm_ghi_chu').value = '';
    const r = await fetch('../api/kho/xuat_vattu.php?action=create_info');
    const d = await r.json();
    document.getElementById('fm_kho').innerHTML = '<option value="">- Chọn kho -</option>' + d.kho.map(k=>`<option value="${k.ma_kho}">${k.ten_kho}</option>`).join('');
    document.getElementById('fm_lenh').innerHTML = '<option value="">- Chọn lệnh -</option>' + d.lenh.map(l=>`<option value="${l.ma_lenh}">${l.ma_lenh}</option>`).join('');
    document.getElementById('fm_materials').innerHTML = ''; items = [];
    document.getElementById('createModal').classList.add('show');
}
async function loadMaterials() {
    const k = document.getElementById('fm_kho').value, l = document.getElementById('fm_lenh').value;
    if(!k || !l) return;
    const r = await fetch(`../api/kho/xuat_vattu.php?action=materials&ma_kho=${k}&ma_lenh=${l}`);
    const d = await r.json();
    items = d.data;
    document.getElementById('fm_materials').innerHTML = items.map((x, i) => `<tr><td>${x.ma_vat_tu}</td><td>${x.ten_vat_tu}</td><td>${parseFloat(x.so_luong_can_cap)}</td><td style="${x.ton_kho==0?'color:red':''}">${parseFloat(x.ton_kho)}</td><td><input type="number" class="form-input ex-val" data-idx="${i}" value="0" min="0" max="${x.ton_kho}"></td></tr>`).join('');
}
async function savePhieu() {
    const payload = { action: 'add', ma_kho: document.getElementById('fm_kho').value, ma_lenh: document.getElementById('fm_lenh').value, ghi_chu: document.getElementById('fm_ghi_chu').value, items: [] };
    if(!payload.ma_kho || !payload.ma_lenh) return alert('Vui lòng chọn đủ thông tin!');
    document.querySelectorAll('.ex-val').forEach(el => {
        const val = parseFloat(el.value);
        if(val > 0) payload.items.push({ ma_vat_tu: items[el.dataset.idx].ma_vat_tu, can_cap: items[el.dataset.idx].so_luong_can_cap, thuc_xuat: val });
    });
    if(payload.items.length === 0) return alert('Chưa nhập số lượng thực xuất!');
    const r = await fetch('../api/kho/xuat_vattu.php', { method:'POST', body: JSON.stringify(payload)});
    const d = await r.json(); alert(d.message); if(d.success) { closeModal('createModal'); loadData(); }
}
async function viewDetail(ma, tt) {
    document.getElementById('v_ma').textContent = `Mã phiếu: ${ma}`; document.getElementById('v_tt').textContent = `Trạng thái: ${tt}`;
    const r = await fetch(`../api/kho/xuat_vattu.php?action=detail&ma_phieu=${ma}`);
    const d = await r.json();
    document.getElementById('v_items').innerHTML = d.data.map(x=>`<tr><td>${x.ma_vat_tu}</td><td>${x.ten_vat_tu}</td><td>${x.don_vi_tinh}</td><td>${parseFloat(x.so_luong_xuat)}</td><td>${parseFloat(x.so_luong_thuc_xuat)}</td></tr>`).join('');
    
    let btn = `<button class="btn btn-white" onclick="closeModal('detailModal')">Đóng</button>`;
    if(tt === 'Chờ duyệt') btn += `<button class="btn btn-red" onclick="actionPhieu('${ma}','reject')">Từ chối</button> <button class="btn btn-dark-blue" onclick="actionPhieu('${ma}','approve')">Duyệt & Trừ tồn</button>`;
    document.getElementById('v_actions').innerHTML = btn;
    document.getElementById('detailModal').classList.add('show');
}
async function actionPhieu(ma, action) {
    if(!confirm('Xác nhận thao tác?')) return;
    const r = await fetch('../api/kho/xuat_vattu.php', { method:'POST', body: JSON.stringify({action, ma_phieu: ma})});
    const d = await r.json(); alert(d.message); if(d.success) { closeModal('detailModal'); loadData(); }
}
function closeModal(id) { document.getElementById(id).classList.remove('show'); }