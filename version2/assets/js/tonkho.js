let list = [], khoList = [];
document.addEventListener('DOMContentLoaded', loadData);
function loadData() { fetch('../api/kho/tonkho_kiemke.php?action=tonkho').then(r=>r.json()).then(d=>{ list=d.data; khoList=d.kho;
    document.getElementById('khoFilter').innerHTML='<option value="">Tất cả kho</option>'+khoList.map(k=>`<option value="${k.ma_kho}">${k.ten_kho}</option>`).join('');
    document.getElementById('kk_kho').innerHTML='<option value="">- Chọn kho -</option>'+khoList.map(k=>`<option value="${k.ma_kho}">${k.ten_kho}</option>`).join('');
    renderTable(); });
}
function renderTable() {
    const s = document.getElementById('search').value.toLowerCase(), k = document.getElementById('khoFilter').value, l = document.getElementById('loaiFilter').value;
    const tb = document.querySelector('#dataTable tbody'); tb.innerHTML = '';
    list.filter(x => (x.ma_hang.toLowerCase().includes(s) || x.ten_hang.toLowerCase().includes(s)) && (k === '' || x.ma_kho === k) && (l === '' || x.phan_loai === l))
        .forEach(x => { tb.innerHTML += `<tr><td>${x.ten_kho}</td><td>${x.phan_loai}</td><td><strong>${x.ma_hang}</strong></td><td>${x.ten_hang}</td><td>${x.don_vi_tinh}</td><td style="text-align:right; font-weight:bold;">${parseFloat(x.so_luong_ton)}</td><td>${x.ngay_cap_nhat}</td></tr>`; });
}
function openKiemKe() { document.getElementById('kk_ghi_chu').value=''; document.getElementById('kk_items').innerHTML=''; document.getElementById('kkModal').classList.add('show'); }
function loadKK() {
    const k = document.getElementById('kk_kho').value, l = document.getElementById('kk_loai').value;
    if(!k || !l) return;
    const items = list.filter(x => x.ma_kho === k && x.phan_loai === l);
    document.getElementById('kk_items').innerHTML = items.map((x,i)=>`<tr><td>${x.ma_hang}</td><td>${x.ten_hang}</td><td>${parseFloat(x.so_luong_ton)}</td><td><input type="number" class="form-input kk-val" data-idx="${i}" data-sys="${parseFloat(x.so_luong_ton)}" data-ma="${x.ma_hang}" value="${parseFloat(x.so_luong_ton)}" oninput="calcDiff(this)"></td><td class="kk-diff">0</td></tr>`).join('');
}
function calcDiff(el) {
    const sys = parseFloat(el.dataset.sys), val = parseFloat(el.value) || 0, diff = val - sys;
    const td = el.parentElement.nextElementSibling;
    td.textContent = diff; td.style.color = diff < 0 ? 'red' : (diff > 0 ? 'green' : 'black');
}
async function saveKK() {
    const p = { action: 'add_kiemke', ma_kho: document.getElementById('kk_kho').value, loai_kk: document.getElementById('kk_loai').value, ghi_chu: document.getElementById('kk_ghi_chu').value, items: [] };
    if(!p.ma_kho) return alert('Chọn kho!');
    document.querySelectorAll('.kk-val').forEach(el => {
        p.items.push({ ma_hang: el.dataset.ma, ton_sys: parseFloat(el.dataset.sys), ton_thuc: parseFloat(el.value)||0, chenh: (parseFloat(el.value)||0)-parseFloat(el.dataset.sys) });
    });
    if(p.items.length === 0) return alert('Không có mặt hàng!');
    const r = await fetch('../api/kho/tonkho_kiemke.php', { method:'POST', body: JSON.stringify(p)});
    const d = await r.json(); alert(d.message); if(d.success) closeModal('kkModal');
}
function closeModal(id) { document.getElementById(id).classList.remove('show'); }