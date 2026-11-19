let list = [];
document.addEventListener('DOMContentLoaded', () => {
    loadData();
    ['searchInput', 'statusFilter', 'dateFilter'].forEach(id => document.getElementById(id).addEventListener('input', renderTable));
});
function loadData() { fetch('../api/tracuu_kehoach/get_data.php?action=lenh_list').then(r=>r.json()).then(d => { if(d.success) { list = d.data; renderTable(); } }); }
function renderTable() {
    const s = document.getElementById('searchInput').value.toLowerCase(), st = document.getElementById('statusFilter').value, dt = document.getElementById('dateFilter').value;
    const tb = document.querySelector('#dataTable tbody'); tb.innerHTML = '';
    list.filter(x => (x.ma_lenh.toLowerCase().includes(s) || x.ten_sp.toLowerCase().includes(s)) && (st==='' || x.trang_thai===st) && (dt==='' || x.ngay_bat_dau===dt))
        .forEach(x => tb.innerHTML += `<tr><td><strong>${x.ma_lenh}</strong></td><td>${x.ten_sp}</td><td>${x.don_vi_tinh}</td><td style="text-align:right">${parseFloat(x.so_luong_xuat)}</td><td>${x.ngay_bat_dau||'-'}</td><td>${x.han_hoan_thanh||'-'}</td><td>${x.trang_thai}</td><td style="text-align:right"><button class="btn btn-white" onclick="viewDetail('${x.ma_lenh}')">Xem</button></td></tr>`);
}
function viewDetail(ma) {
    fetch(`../api/tracuu_kehoach/get_data.php?action=lenh_detail&ma_lenh=${ma}`).then(r=>r.json()).then(d => {
        if(d.success) {
            const i = d.info;
            document.getElementById('v_ma').textContent=i.ma_lenh; document.getElementById('v_sp').textContent=i.ten_sp; document.getElementById('v_bom').textContent=i.ma_bom;
            document.getElementById('v_sl').textContent=`${parseFloat(i.so_luong_xuat)} ${i.don_vi_tinh}`; document.getElementById('v_bd').textContent=i.ngay_bat_dau||'-';
            document.getElementById('v_han').textContent=i.han_hoan_thanh||'-'; document.getElementById('v_tt').textContent=i.trang_thai; document.getElementById('v_nguoi').textContent=i.nguoi_lap;
            document.getElementById('v_vt').innerHTML = d.vat_tu.map(v=>`<tr><td>${v.ma_vat_tu}</td><td>${v.ten_vat_tu}</td><td>${v.don_vi_tinh}</td><td style="text-align:right">${parseFloat(v.so_luong_can_cap)}</td><td>${v.ghi_chu||''}</td></tr>`).join('');
            document.getElementById('detailModal').classList.add('show');
        }
    });
}
function closeModal(id) { document.getElementById(id).classList.remove('show'); }