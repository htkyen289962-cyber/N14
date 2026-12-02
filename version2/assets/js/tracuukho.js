let list = [];
document.addEventListener('DOMContentLoaded', () => { loadData(); ['searchInput', 'typeFilter', 'statusFilter'].forEach(id => document.getElementById(id).addEventListener('input', renderTable)); });
function loadData() { fetch('../api/tracuu_kehoach/get_data.php?action=kho_list').then(r=>r.json()).then(d => { if(d.success) { list = d.data; renderTable(); } }); }
function renderTable() {
    const s = document.getElementById('searchInput').value.toLowerCase(), t = document.getElementById('typeFilter').value, st = document.getElementById('statusFilter').value;
    const tb = document.querySelector('#dataTable tbody'); tb.innerHTML = '';
    list.filter(x => (x.ma_phieu.toLowerCase().includes(s) || (x.ma_lenh&&x.ma_lenh.toLowerCase().includes(s)) || x.ten_kho.toLowerCase().includes(s)) && (st==='' || x.trang_thai===st) && (t==='' || x.ma_phieu.includes(t)))
        .forEach(x => tb.innerHTML += `<tr><td><strong>${x.ma_phieu}</strong></td><td>${x.loai_phieu}</td><td>${x.ten_kho}</td><td>${x.ma_lenh||'-'}</td><td>${x.nguoi_lap}</td><td>${x.ngay_lap.split(' ')[0]}</td><td>${x.trang_thai}</td><td style="text-align:right"><button class="btn btn-white" onclick="viewDetail('${x.ma_phieu}')">Xem</button></td></tr>`);
}
function viewDetail(ma) {
    fetch(`../api/tracuu_kehoach/get_data.php?action=kho_detail&ma_phieu=${ma}`).then(r=>r.json()).then(d => {
        if(d.success) {
            const i = d.info;
            document.getElementById('v_ma').textContent=ma; document.getElementById('v_loai').textContent=d.is_nhap?i.loai_nhap:i.loai_xuat; document.getElementById('v_tt').textContent=i.trang_thai;
            document.getElementById('v_ngay').textContent=i.ngay_lap; document.getElementById('v_lenh').textContent=i.ma_lenh||'-'; document.getElementById('v_kho').textContent=i.ten_kho;
            document.getElementById('v_lap').textContent=i.nguoi_lap; document.getElementById('v_duyet').textContent=i.nguoi_duyet||'-'; document.getElementById('v_lydo').textContent=(d.is_nhap?i.ly_do_nhap:i.ly_do_xuat)||'-';
            document.getElementById('v_items').innerHTML = d.items.map(it=>`<tr><td>${it.ma_hang}</td><td>${it.ten_hang}</td><td>${it.don_vi_tinh}</td><td style="text-align:right">${parseFloat(it.yeu_cau)}</td><td style="text-align:right;font-weight:bold">${it.thuc_te?parseFloat(it.thuc_te):'-'}</td></tr>`).join('');
            document.getElementById('detailModal').classList.add('show');
        }
    });
}
function closeModal(id) { document.getElementById(id).classList.remove('show'); }