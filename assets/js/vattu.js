let allMaterials = [];
let allTypes = [];
let editingCode = null;
let userPerms = {
    CN04: { quyen_c: 0, quyen_r: 1, quyen_u: 0, quyen_d: 0 }
};

document.addEventListener('DOMContentLoaded', async () => {
    await loadPermissions();
    await loadMaterialsAndStats();

    document.getElementById('searchInput').addEventListener('input', renderTable);
    document.getElementById('typeFilter').addEventListener('change', renderTable);
    document.getElementById('stockFilter').addEventListener('change', renderTable);
});

async function loadPermissions() {
    try {
        const res = await fetch('../api/vattu/list.php?action=permissions');
        const json = await res.json();
        if (json.success && json.permissions) {
            if (json.permissions.CN04) {
                userPerms.CN04 = json.permissions.CN04;
            }
            if (Number(userPerms.CN04.quyen_c) === 1) {
                document.getElementById('btnAddMaterial').style.display = 'inline-block';
            }
        }
    } catch (err) {
        console.error('Lỗi tải quyền:', err);
    }
}

async function loadMaterialsAndStats() {
    const tbody = document.querySelector('#materialTable tbody');
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Đang tải dữ liệu...</td></tr>';

    try {
        const res = await fetch('../api/vattu/list.php?action=list_and_stats');
        const json = await res.json();

        if (!json.success) {
            tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;color:red;">${escapeHtml(json.message || 'Không tải được dữ liệu')}</td></tr>`;
            return;
        }

        allMaterials = json.data || [];
        allTypes = json.types || [];

        document.getElementById('stat-total').textContent = json.stats?.total ?? 0;
        document.getElementById('stat-instock').textContent = json.stats?.instock ?? 0;
        document.getElementById('stat-outstock').textContent = json.stats?.outstock ?? 0;
        document.getElementById('stat-types').textContent = json.stats?.types ?? 0;

        populateTypeSelects();
        renderTable();
    } catch (err) {
        console.error(err);
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:red;">Lỗi kết nối máy chủ khi tải vật tư</td></tr>';
    }
}

function populateTypeSelects() {
    const typeFilter = document.getElementById('typeFilter');
    const currentFilter = typeFilter.value;
    typeFilter.innerHTML = '<option value="">Tất cả loại vật tư</option>';

    const modalSelect = document.getElementById('fm_ma_loai_vt');
    modalSelect.innerHTML = '<option value="">-- Chọn loại vật tư --</option>';

    allTypes.forEach(t => {
        const optFilter = document.createElement('option');
        optFilter.value = t.ma_loai_vt;
        optFilter.textContent = t.ten_loai_vt;
        typeFilter.appendChild(optFilter);

        const optModal = document.createElement('option');
        optModal.value = t.ma_loai_vt;
        optModal.textContent = t.ten_loai_vt;
        modalSelect.appendChild(optModal);
    });

    typeFilter.value = currentFilter;
}

function renderTable() {
    const q = document.getElementById('searchInput').value.trim().toLowerCase();
    const typeVal = document.getElementById('typeFilter').value;
    const stockVal = document.getElementById('stockFilter').value;
    const tbody = document.querySelector('#materialTable tbody');

    const filtered = allMaterials.filter(item => {
        const matchText = !q ||
            (item.ma_vat_tu && item.ma_vat_tu.toLowerCase().includes(q)) ||
            (item.ten_vat_tu && item.ten_vat_tu.toLowerCase().includes(q));
        const matchType = !typeVal || item.ma_loai_vt === typeVal;
        const ton = parseFloat(item.tong_ton || 0);
        const matchStock = !stockVal ||
            (stockVal === 'in_stock' && ton > 0) ||
            (stockVal === 'out_stock' && ton <= 0);
        return matchText && matchType && matchStock;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Không có vật tư phù hợp</td></tr>';
        return;
    }

    tbody.innerHTML = filtered.map(item => {
        const ton = parseFloat(item.tong_ton || 0);
        const canEdit = Number(userPerms.CN04.quyen_u) === 1;
        const canDelete = Number(userPerms.CN04.quyen_d) === 1;

        let actions = `<button class="btn btn-white btn-sm" onclick="openDetailModal('${escapeJs(item.ma_vat_tu)}', '${escapeJs(item.ten_vat_tu)}')">Chi tiết</button>`;
        if (canEdit) {
            actions += ` <button class="btn btn-white btn-sm" onclick="openEditModal('${escapeJs(item.ma_vat_tu)}')">Sửa</button>`;
        }
        if (canDelete) {
            actions += ` <button class="btn btn-white btn-sm" style="color:#dc2626;" onclick="deleteMaterial('${escapeJs(item.ma_vat_tu)}')">Xóa</button>`;
        }

        return `
            <tr>
                <td><strong>${escapeHtml(item.ma_vat_tu)}</strong></td>
                <td>${escapeHtml(item.ten_vat_tu)}</td>
                <td>${escapeHtml(item.ten_loai_vt || item.ma_loai_vt || '')}</td>
                <td>${escapeHtml(item.quy_cach || '')}</td>
                <td>${escapeHtml(item.don_vi_tinh || '')}</td>
                <td style="text-align:right;font-weight:600;color:${ton > 0 ? '#0f172a' : '#dc2626'};">${formatNumber(ton)}</td>
                <td style="text-align:right;">${actions}</td>
            </tr>
        `;
    }).join('');
}

function openMaterialModal() {
    editingCode = null;
    document.getElementById('materialModalTitle').textContent = 'Thêm vật tư mới';
    document.getElementById('materialForm').reset();
    document.getElementById('fm_ma_vat_tu').readOnly = false;
    document.getElementById('materialModal').classList.add('show');
}

function openEditModal(maVt) {
    const item = allMaterials.find(m => m.ma_vat_tu === maVt);
    if (!item) return;

    editingCode = maVt;
    document.getElementById('materialModalTitle').textContent = 'Cập nhật vật tư';
    document.getElementById('fm_ma_vat_tu').value = item.ma_vat_tu;
    document.getElementById('fm_ma_vat_tu').readOnly = true;
    document.getElementById('fm_ten_vat_tu').value = item.ten_vat_tu || '';
    document.getElementById('fm_ma_loai_vt').value = item.ma_loai_vt || '';
    document.getElementById('fm_don_vi_tinh').value = item.don_vi_tinh || '';
    document.getElementById('fm_quy_cach').value = item.quy_cach || '';
    document.getElementById('materialModal').classList.add('show');
}

function closeMaterialModal() {
    document.getElementById('materialModal').classList.remove('show');
}

async function saveMaterial(e) {
    e.preventDefault();
    const payload = {
        action: editingCode ? 'edit' : 'add',
        ma_vat_tu: document.getElementById('fm_ma_vat_tu').value.trim(),
        ten_vat_tu: document.getElementById('fm_ten_vat_tu').value.trim(),
        ma_loai_vt: document.getElementById('fm_ma_loai_vt').value,
        don_vi_tinh: document.getElementById('fm_don_vi_tinh').value.trim(),
        quy_cach: document.getElementById('fm_quy_cach').value.trim()
    };

    try {
        const res = await fetch('../api/vattu/save.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const json = await res.json();
        alert(json.message || (json.success ? 'Thành công' : 'Thất bại'));
        if (json.success) {
            closeMaterialModal();
            await loadMaterialsAndStats();
        }
    } catch (err) {
        alert('Lỗi gửi dữ liệu lên máy chủ');
    }
}

async function deleteMaterial(maVt) {
    if (!confirm(`Bạn có chắc muốn xóa vật tư ${maVt}?`)) return;
    try {
        const res = await fetch('../api/vattu/save.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete', ma_vat_tu: maVt })
        });
        const json = await res.json();
        alert(json.message || (json.success ? 'Đã xóa' : 'Không thể xóa'));
        if (json.success) {
            await loadMaterialsAndStats();
        }
    } catch (err) {
        alert('Lỗi khi xóa vật tư');
    }
}

async function openDetailModal(maVt, tenVt) {
    document.getElementById('detailModalTitle').textContent = `Chi tiết vật tư: ${maVt} - ${tenVt}`;
    document.getElementById('v_stockList').innerHTML = '<tr><td colspan="3">Đang tải...</td></tr>';
    document.getElementById('v_demandList').innerHTML = '<tr><td colspan="6">Đang tải...</td></tr>';
    document.getElementById('detailModal').classList.add('show');

    try {
        const res = await fetch(`../api/vattu/list.php?action=detail&id=${encodeURIComponent(maVt)}`);
        const json = await res.json();

        const stocks = json.stocks || [];
        document.getElementById('v_stockList').innerHTML = stocks.length
            ? stocks.map(s => `<tr><td>${escapeHtml(s.ten_kho)}</td><td>${formatNumber(s.so_luong_ton)}</td><td>${escapeHtml(s.ngay_cap_nhat || '')}</td></tr>`).join('')
            : '<tr><td colspan="3" style="text-align:center;">Không có tồn kho</td></tr>';

        const demands = json.demands || [];
        document.getElementById('v_demandList').innerHTML = demands.length
            ? demands.map(d => {
                const canCap = parseFloat(d.so_luong_can_cap || 0);
                const daCap = parseFloat(d.da_cap || 0);
                const thieu = Math.max(0, canCap - daCap);
                return `<tr>
                    <td>${escapeHtml(d.ma_lenh)}</td>
                    <td>${escapeHtml(d.trang_thai)}</td>
                    <td>${escapeHtml(d.ten_sp)}</td>
                    <td>${formatNumber(canCap)}</td>
                    <td>${formatNumber(daCap)}</td>
                    <td style="color:${thieu > 0 ? '#dc2626' : '#16a34a'};font-weight:600;">${formatNumber(thieu)}</td>
                </tr>`;
            }).join('')
            : '<tr><td colspan="6" style="text-align:center;">Không có nhu cầu sản xuất đang mở</td></tr>';
    } catch (err) {
        document.getElementById('v_stockList').innerHTML = '<tr><td colspan="3">Lỗi tải dữ liệu</td></tr>';
    }
}

function closeDetailModal() {
    document.getElementById('detailModal').classList.remove('show');
}

function switchTab(tabId) {
    document.querySelectorAll('#detailModal .nav-tab').forEach((el, idx) => {
        el.classList.toggle('active', (idx === 0 && tabId === 'tab-tonkho') || (idx === 1 && tabId === 'tab-nhucau'));
    });
    document.getElementById('tab-tonkho').classList.toggle('active', tabId === 'tab-tonkho');
    document.getElementById('tab-nhucau').classList.toggle('active', tabId === 'tab-nhucau');
}

function formatNumber(num) {
    return Number(num || 0).toLocaleString('vi-VN', { maximumFractionDigits: 3 });
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function escapeJs(str) {
    return String(str ?? '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
}