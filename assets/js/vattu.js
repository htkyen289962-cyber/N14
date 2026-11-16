let materials = [];
let permissions = { CN03: {}, CN04: {} };
let isEditMode = false;

document.addEventListener('DOMContentLoaded', () => {
    initApp();
    document.getElementById('searchInput').addEventListener('input', renderTable);
    document.getElementById('typeFilter').addEventListener('change', renderTable);
    document.getElementById('stockFilter').addEventListener('change', renderTable);
});

async function initApp() {
    // 1. Tải quyền
    try {
        const resPerm = await fetch('../api/vattu/get_data.php?action=permissions');
        const dataPerm = await resPerm.json();
        if (dataPerm.success) permissions = dataPerm.permissions;
        
        // Ẩn/hiện nút tổng theo quyền C
        if (permissions.CN04 && permissions.CN04.quyen_c == 1) document.getElementById('btnAddMaterial').style.display = 'inline-block';
        if (permissions.CN03 && permissions.CN03.quyen_c == 1) document.getElementById('btnManageTypes').style.display = 'inline-block';
        
        // 2. Tải dữ liệu
        loadData();
    } catch(e) { console.error("Init Error", e); }
}

async function loadData() {
    const tbody = document.querySelector('#materialTable tbody');
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Đang tải dữ liệu...</td></tr>';

    try {
        const res = await fetch('../api/vattu/get_data.php?action=list_and_stats');
        const data = await res.json();
        if (data.success) {
            materials = data.data;
            
            // Stats
            document.getElementById('stat-total').textContent = data.stats.total;
            document.getElementById('stat-instock').textContent = data.stats.instock;
            document.getElementById('stat-outstock').textContent = data.stats.outstock;
            document.getElementById('stat-types').textContent = data.stats.types;

            // Render filter dropdown
            const typeFilter = document.getElementById('typeFilter');
            const formTypeDropdown = document.getElementById('fm_ma_loai_vt');
            typeFilter.innerHTML = '<option value="">Tất cả loại vật tư</option>';
            formTypeDropdown.innerHTML = '';
            data.types.forEach(t => {
                typeFilter.innerHTML += `<option value="${t.ma_loai_vt}">${t.ten_loai_vt}</option>`;
                formTypeDropdown.innerHTML += `<option value="${t.ma_loai_vt}">${t.ten_loai_vt}</option>`;
            });

            renderTable();
        }
    } catch(e) { console.error(e); }
}

function renderTable() {
    const search = document.getElementById('searchInput').value.toLowerCase();
    const typeF = document.getElementById('typeFilter').value;
    const stockF = document.getElementById('stockFilter').value;
    const tbody = document.querySelector('#materialTable tbody');
    tbody.innerHTML = '';

    const filtered = materials.filter(m => {
        const matchSearch = m.ma_vat_tu.toLowerCase().includes(search) || m.ten_vat_tu.toLowerCase().includes(search);
        const matchType = typeF === '' || m.ma_loai_vt === typeF;
        const ton = parseFloat(m.tong_ton);
        let matchStock = true;
        if (stockF === 'in_stock') matchStock = ton > 0;
        if (stockF === 'out_stock') matchStock = ton === 0;
        return matchSearch && matchType && matchStock;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Không tìm thấy vật tư</td></tr>'; return;
    }

    const canEdit = permissions.CN04 && permissions.CN04.quyen_u == 1;
    const canDelete = permissions.CN04 && permissions.CN04.quyen_d == 1;

    filtered.forEach(m => {
        const ton = parseFloat(m.tong_ton);
        let actions = `<button class="btn btn-white" onclick="viewDetail('${m.ma_vat_tu}')">Tra cứu</button>`;
        
        if (canEdit) actions += ` <button class="btn btn-outlined" onclick='editMaterial(${JSON.stringify(m)})'>Sửa</button>`;
        if (canDelete) actions += ` <button class="btn btn-red" onclick="deleteMaterial('${m.ma_vat_tu}')">Xóa</button>`;

        tbody.innerHTML += `
            <tr>
                <td><strong>${m.ma_vat_tu}</strong></td>
                <td>${m.ten_vat_tu}</td>
                <td>${m.ten_loai_vt}</td>
                <td>${m.quy_cach || '-'}</td>
                <td>${m.don_vi_tinh}</td>
                <td style="text-align: right; font-weight: bold; ${ton==0 ? 'color:var(--color-tertiary)' : ''}">${ton}</td>
                <td style="text-align: right;">${actions}</td>
            </tr>
        `;
    });
}

function openMaterialModal() {
    isEditMode = false;
    document.getElementById('materialModalTitle').textContent = 'Thêm vật tư mới';
    document.getElementById('materialForm').reset();
    document.getElementById('fm_ma_vat_tu').readOnly = false;
    document.getElementById('materialModal').classList.add('show');
}

function editMaterial(m) {
    isEditMode = true;
    document.getElementById('materialModalTitle').textContent = 'Sửa thông tin vật tư';
    document.getElementById('fm_ma_vat_tu').value = m.ma_vat_tu;
    document.getElementById('fm_ma_vat_tu').readOnly = true;
    document.getElementById('fm_ten_vat_tu').value = m.ten_vat_tu;
    document.getElementById('fm_ma_loai_vt').value = m.ma_loai_vt;
    document.getElementById('fm_don_vi_tinh').value = m.don_vi_tinh;
    document.getElementById('fm_quy_cach').value = m.quy_cach;
    
    document.getElementById('materialModal').classList.add('show');
}

function closeMaterialModal() { document.getElementById('materialModal').classList.remove('show'); }

async function saveMaterial(e) {
    e.preventDefault();
    const payload = {
        action: isEditMode ? 'edit' : 'add',
        ma_vat_tu: document.getElementById('fm_ma_vat_tu').value,
        ten_vat_tu: document.getElementById('fm_ten_vat_tu').value,
        ma_loai_vt: document.getElementById('fm_ma_loai_vt').value,
        don_vi_tinh: document.getElementById('fm_don_vi_tinh').value,
        quy_cach: document.getElementById('fm_quy_cach').value
    };

    const res = await fetch('../api/vattu/process.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(payload) });
    const data = await res.json();
    alert(data.message);
    if(data.success) { closeMaterialModal(); loadData(); }
}

async function deleteMaterial(id) {
    if(!confirm('Bạn có chắc chắn muốn xóa vật tư ' + id + '? Hệ thống sẽ kiểm tra ràng buộc dữ liệu trước khi xóa.')) return;
    const res = await fetch('../api/vattu/process.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({action: 'delete', ma_vat_tu: id}) });
    const data = await res.json();
    alert(data.message);
    if(data.success) loadData();
}

// ================= TAB TRA CỨU CHI TIẾT =================
function switchTab(tabId) {
    document.querySelectorAll('.nav-tab').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
    document.querySelector(`.nav-tab[onclick="switchTab('${tabId}')"]`).classList.add('active');
    document.getElementById(tabId).classList.add('active');
}

async function viewDetail(id) {
    switchTab('tab-tonkho');
    document.getElementById('detailModalTitle').textContent = `Chi tiết Vật tư: ${id}`;
    document.getElementById('v_stockList').innerHTML = '<tr><td colspan="3">Đang tải...</td></tr>';
    document.getElementById('v_demandList').innerHTML = '<tr><td colspan="6">Đang tải...</td></tr>';
    document.getElementById('detailModal').classList.add('show');

    const res = await fetch(`../api/vattu/get_data.php?action=detail&id=${id}`);
    const data = await res.json();
    
    if(data.success) {
        const tbodyS = document.getElementById('v_stockList');
        if(data.stocks.length == 0) tbodyS.innerHTML = '<tr><td colspan="3" style="text-align:center">Chưa có tồn kho</td></tr>';
        else tbodyS.innerHTML = data.stocks.map(s => `<tr><td>${s.ten_kho}</td><td><strong>${parseFloat(s.so_luong_ton)}</strong></td><td>${s.ngay_cap_nhat}</td></tr>`).join('');

        const tbodyD = document.getElementById('v_demandList');
        if(data.demands.length == 0) tbodyD.innerHTML = '<tr><td colspan="6" style="text-align:center">Không có nhu cầu chờ cấp phát</td></tr>';
        else tbodyD.innerHTML = data.demands.map(d => {
            const thieu = parseFloat(d.so_luong_can_cap) - parseFloat(d.da_cap);
            return `<tr>
                <td>${d.ma_lenh}</td>
                <td>${d.trang_thai}</td>
                <td>${d.ten_sp}</td>
                <td>${parseFloat(d.so_luong_can_cap)}</td>
                <td>${parseFloat(d.da_cap)}</td>
                <td style="color:${thieu > 0 ? 'var(--color-tertiary)' : 'green'}; font-weight:bold;">${thieu > 0 ? thieu : 'Đủ'}</td>
            </tr>`;
        }).join('');
    }
}
function closeDetailModal() { document.getElementById('detailModal').classList.remove('show'); }