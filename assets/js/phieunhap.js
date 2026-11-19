let list = [], lenhList = [];
document.addEventListener('DOMContentLoaded', loadData);
function loadData() { fetch('../api/kho/nhap_thanhpham.php?action=list').then(r => r.json()).then(d => { list = d.data; renderTable(); }); }
function renderTable() {
    const s = document.getElementById('search').value.toLowerCase(); const st = document.getElementById('statusFilter').value;
    const tb = document.querySelector('#dataTable tbody'); tb.innerHTML = '';
    list.filter(x => (x.ma_phieu_nhap.toLowerCase().includes(s) || x.ma_lenh.toLowerCase().includes(s)) && (st === '' || x.trang_thai === st))
        .forEach(x => { tb.innerHTML += `<tr><td><strong>${x.ma_phieu_nhap}</strong></td><td>${x.ma_lenh}</td><td>${x.ten_kho}</td><td>${x.nguoi_lap}</td><td>${x.ngay_lap}</td><td>${x.trang_thai}</td><td style="text-align:right"><button class="btn btn-white" onclick="viewDetail('${x.ma_phieu_nhap}','${x.trang_thai}')">Chi tiết</button></td></tr>`; });
}
async function openCreateModal() {
    document.getElementById('fm_ghi_chu').value = ''; document.getElementById('fm_sl').value = '';
    const r = await fetch('../api/kho/nhap_thanhpham.php?action=create_info'); const d = await r.json();
    lenhList = d.lenh;
    document.getElementById('fm_kho').innerHTML = '<option value="">- Chọn kho -</option>' + d.kho.map(k => `<option value="${k.ma_kho}">${k.ten_kho}</option>`).join('');
    document.getElementById('fm_lenh').innerHTML = '<option value="">- Chọn lệnh -</option>' + d.lenh.map(l => `<option value="${l.ma_lenh}">${l.ma_lenh}</option>`).join('');
    document.getElementById('createModal').classList.add('show');
}
function updateSp() {
    const l = lenhList.find(x => x.ma_lenh === document.getElementById('fm_lenh').value);
    if (l) { document.getElementById('fm_sp_name').value = l.ten_sp; document.getElementById('fm_sp').value = l.ma_sp; }
}
async function savePhieu() {
    const p = { action: 'add', ma_kho: document.getElementById('fm_kho').value, ma_lenh: document.getElementById('fm_lenh').value, ma_sp: document.getElementById('fm_sp').value, thuc_nhap: document.getElementById('fm_sl').value, ghi_chu: document.getElementById('fm_ghi_chu').value };
    if (!p.ma_kho || !p.ma_lenh || p.thuc_nhap <= 0) return alert('Vui lòng nhập đủ thông tin!');
    const r = await fetch('../api/kho/nhap_thanhpham.php', { method: 'POST', body: JSON.stringify(p) });
    const d = await r.json(); alert(d.message); if (d.success) { closeModal('createModal'); loadData(); }
}
async function viewDetail(ma, tt) {
    document.getElementById('v_ma').textContent = `Mã phiếu: ${ma}`; document.getElementById('v_tt').textContent = `Trạng thái: ${tt}`;
    const r = await fetch(`../api/kho/nhap_thanhpham.php?action=detail&ma_phieu=${ma}`); const d = await r.json();
    document.getElementById('v_items').innerHTML = d.data.map(x => `<tr><td>${x.ma_sp}</td><td>${x.ten_sp}</td><td>${x.don_vi_tinh}</td><td>${parseFloat(x.so_luong_thuc_xuat)}</td></tr>`).join('');
    let btn = `<button class="btn btn-white" onclick="closeModal('detailModal')">Đóng</button>`;
    if (tt === 'Chờ duyệt') btn += `<button class="btn btn-red" onclick="actionPhieu('${ma}','reject')">Từ chối</button> <button class="btn btn-dark-blue" onclick="actionPhieu('${ma}','approve')">Duyệt & Cộng tồn</button>`;
    document.getElementById('v_actions').innerHTML = btn; document.getElementById('detailModal').classList.add('show');
}
async function actionPhieu(ma, action) {
    if (!confirm('Xác nhận thao tác?')) return;
    const r = await fetch('../api/kho/nhap_thanhpham.php', { method: 'POST', body: JSON.stringify({ action, ma_phieu: ma }) });
    const d = await r.json(); alert(d.message); if (d.success) { closeModal('detailModal'); loadData(); }
}
function closeModal(id) { document.getElementById(id).classList.remove('show'); }