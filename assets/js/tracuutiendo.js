let list = [];
document.addEventListener('DOMContentLoaded', () => { loadData(); ['searchInput', 'statusFilter'].forEach(id => document.getElementById(id).addEventListener('input', renderTable)); });
function loadData() { fetch('../api/tracuu_kehoach/get_data.php?action=tiendo_list').then(r=>r.json()).then(d => { if(d.success) { list = d.data; renderTable(); } }); }
function renderTable() {
    const s = document.getElementById('searchInput').value.toLowerCase(), st = document.getElementById('statusFilter').value;
    const tb = document.querySelector('#dataTable tbody'); tb.innerHTML = '';
    list.filter(x => (x.ma_lenh.toLowerCase().includes(s) || x.ten_sp.toLowerCase().includes(s)) && (st==='' || x.trang_thai===st)).forEach(x => {
        const c = parseFloat(x.chi_tieu), d = parseFloat(x.tong_dat), l = parseFloat(x.tong_loi), rate = c>0 ? ((d/c)*100).toFixed(1) : 0;
        tb.innerHTML += `<tr><td><strong>${x.ma_lenh}</strong></td><td>${x.ten_sp}</td><td>${x.trang_thai}</td><td style="text-align:right">${c}</td><td style="text-align:right;font-weight:bold">${d}</td><td style="text-align:right">${l}</td><td style="text-align:right">${rate}%</td><td style="text-align:right"><button class="btn btn-white" onclick="viewDetail('${x.ma_lenh}')">Xem</button></td></tr>`;
    });
}
function viewDetail(ma) {
    document.getElementById('detailTitle').textContent = `Lịch sử Tiến độ - ${ma}`;
    fetch(`../api/tracuu_kehoach/get_data.php?action=tiendo_detail&ma_lenh=${ma}`).then(r=>r.json()).then(d => {
        if(d.success) {
            const tb = document.getElementById('v_history');
            if(d.data.length===0) tb.innerHTML='<tr><td colspan="6" style="text-align:center">Chưa có dữ liệu</td></tr>';
            else tb.innerHTML = d.data.map(h=>`<tr><td>${h.thoi_gian_ghi_nhan}</td><td>${h.ca_lam_viec||'-'}</td><td>${h.nguoi_ghi}</td><td style="text-align:right;font-weight:bold">${parseFloat(h.so_luong_dat)}</td><td style="text-align:right">${parseFloat(h.so_luong_phe_pham)}</td><td>${h.ghi_chu||'-'}</td></tr>`).join('');
            document.getElementById('detailModal').classList.add('show');
        }
    });
}
function closeModal(id) { document.getElementById(id).classList.remove('show'); }