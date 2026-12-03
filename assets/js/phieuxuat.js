const API_PHIEU_XUAT = '../api/phieu_xuat_api.php';
let danhMucVatTuXuat = [];
let currentMaPhieuXuat = null;

document.addEventListener('DOMContentLoaded', () => {
    loadInitDataXuat();
    loadDanhSachPhieuXuat();

    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const loaiFilter = document.getElementById('loaiFilter');

    if (searchInput) searchInput.addEventListener('input', loadDanhSachPhieuXuat);
    if (statusFilter) statusFilter.addEventListener('change', loadDanhSachPhieuXuat);
    if (loaiFilter) loaiFilter.addEventListener('change', loadDanhSachPhieuXuat);
});

async function loadInitDataXuat() {
    try {
        const res = await fetch(`${API_PHIEU_XUAT}?action=init_data`);
        const json = await res.json();
        if (json.status === 'success') {
            danhMucVatTuXuat = json.items || [];

            const selectKho = document.getElementById('inputMaKho');
            if (selectKho) {
                selectKho.innerHTML = '<option value="">-- Chọn kho xuất --</option>';
                json.khos.forEach(k => {
                    selectKho.innerHTML += `<option value="${k.ma_kho}">${k.ten_kho ? k.ten_kho + ' (' + k.ma_kho + ')' : k.ma_kho}</option>`;
                });
            }

            const selectLenh = document.getElementById('inputMaLenh');
            if (selectLenh) {
                selectLenh.innerHTML = '<option value="">-- Không gắn lệnh sản xuất --</option>';
                json.lenhs.forEach(l => {
                    selectLenh.innerHTML += `<option value="${l.ma_lenh}">${l.ma_lenh}</option>`;
                });
            }
        }
    } catch (e) {
        console.error('Lỗi tải danh mục:', e);
    }
}

async function loadDanhSachPhieuXuat() {
    const search = document.getElementById('searchInput')?.value || '';
    const trang_thai = document.getElementById('statusFilter')?.value || '';
    const loai_xuat = document.getElementById('loaiFilter')?.value || '';

    const params = new URLSearchParams({ action: 'list', search, trang_thai, loai_xuat });
    const tbody = document.getElementById('phieuXuatBody');

    try {
        const res = await fetch(`${API_PHIEU_XUAT}?${params.toString()}`);
        const json = await res.json();

        if (json.status !== 'success' || !json.data.length) {
            tbody.innerHTML = `<tr><td colspan="9" style="text-align:center; color: var(--text-muted);">Không tìm thấy phiếu xuất kho nào.</td></tr>`;
            return;
        }

        tbody.innerHTML = json.data.map(row => {
            const khoHienThi = row.ten_kho ? `${row.ten_kho} (${row.ma_kho})` : row.ma_kho;
            const nguoiLapHienThi = row.ten_nguoi_lap ? `${row.ten_nguoi_lap} (${row.nguoi_lap})` : (row.nguoi_lap || '-');
            const nguoiDuyetHienThi = row.nguoi_duyet
                ? (row.ten_nguoi_duyet ? `${row.ten_nguoi_duyet} (${row.nguoi_duyet})` : row.nguoi_duyet)
                : '-';

            return `
                <tr>
                    <td><strong>${row.ma_phieu_xuat}</strong></td>
                    <td>${row.ma_lenh || '-'}</td>
                    <td>${row.loai_xuat || '-'}</td>
                    <td>${khoHienThi}</td>
                    <td>${nguoiLapHienThi}</td>
                    <td>${nguoiDuyetHienThi}</td>
                    <td>${row.ngay_xuat || '-'}</td>
                    <td>${renderTrangThaiXuat(row.trang_thai)}</td>
                    <td>
                        <button class="btn btn-white" onclick="openModalChiTietXuat('${row.ma_phieu_xuat}')">Chi tiết</button>
                    </td>
                </tr>
            `;
        }).join('');
    } catch (e) {
        tbody.innerHTML = `<tr><td colspan="9" style="text-align:center; color: var(--color-tertiary);">Lỗi kết nối máy chủ!</td></tr>`;
    }
}

function renderTrangThaiXuat(status) {
    if (status === 'Đã xuất kho' || status === 'Đã duyệt') {
        return `<span style="color: #16794a; font-weight: 600;">${status}</span>`;
    }
    if (status === 'Từ chối') {
        return `<span style="color: var(--color-tertiary); font-weight: 600;">${status}</span>`;
    }
    return `<span style="color: var(--text-main); font-weight: 500;">${status || 'Chờ duyệt'}</span>`;
}

function openModalCreateXuat() {
    document.getElementById('formCreateXuat').reset();
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    document.getElementById('inputNgayXuat').value = now.toISOString().slice(0, 16);

    const tbodyItems = document.getElementById('createItemsBody');
    tbodyItems.innerHTML = '';
    addRowItemXuat();

    document.getElementById('modalCreateXuat').classList.add('show');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('show');
}

function addRowItemXuat() {
    const tbody = document.getElementById('createItemsBody');
    const options = danhMucVatTuXuat.map(it =>
        `<option value="${it.ma_hang}">${it.ma_hang} - ${it.ten_hang} (${it.don_vi_tinh || ''})</option>`
    ).join('');

    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td style="padding: 8px 12px;">
            <select class="form-input item-select">
                <option value="">-- Chọn vật tư --</option>
                ${options}
            </select>
        </td>
        <td style="padding: 8px 12px;">
            <input type="number" class="form-input item-qty" min="1" value="1">
        </td>
        <td style="padding: 8px 12px; text-align: center;">
            <button type="button" class="btn btn-red" onclick="this.closest('tr').remove()">Xóa</button>
        </td>
    `;
    tbody.appendChild(tr);
}

async function submitCreateXuat() {
    const ma_kho = document.getElementById('inputMaKho').value;
    const ma_lenh = document.getElementById('inputMaLenh').value;
    const loai_xuat = document.getElementById('inputLoaiXuat').value;
    const ngay_xuat = document.getElementById('inputNgayXuat').value;
    const ghi_chu = document.getElementById('inputGhiChu').value;

    const items = [];
    document.querySelectorAll('#createItemsBody tr').forEach(tr => {
        const ma_vat_tu = tr.querySelector('.item-select')?.value;
        const so_luong = parseFloat(tr.querySelector('.item-qty')?.value) || 0;
        if (ma_vat_tu && so_luong > 0) {
            items.push({ ma_vat_tu, so_luong });
        }
    });

    try {
        const res = await fetch(`${API_PHIEU_XUAT}?action=create`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ma_kho, ma_lenh, loai_xuat, ngay_xuat, ghi_chu, items })
        });
        const json = await res.json();
        alert(json.message);
        if (json.status === 'success') {
            closeModal('modalCreateXuat');
            loadDanhSachPhieuXuat();
        }
    } catch (e) {
        alert('Có lỗi xảy ra khi lập phiếu xuất!');
    }
}

async function openModalChiTietXuat(maPhieu) {
    currentMaPhieuXuat = maPhieu;
    try {
        const res = await fetch(`${API_PHIEU_XUAT}?action=detail&ma_phieu_xuat=${encodeURIComponent(maPhieu)}`);
        const json = await res.json();
        if (json.status !== 'success') {
            alert(json.message);
            return;
        }

        const p = json.phieu;
        document.getElementById('detailTitleXuat').textContent = `Chi tiết phiếu xuất ${p.ma_phieu_xuat}`;
        document.getElementById('detailInfoXuat').innerHTML = `
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div><span class="text-neutral">Mã phiếu xuất:</span> <strong>${p.ma_phieu_xuat}</strong></div>
                <div><span class="text-neutral">Mã lệnh SX:</span> <strong>${p.ma_lenh || '-'}</strong></div>
                <div><span class="text-neutral">Loại xuất:</span> <strong>${p.loai_xuat || '-'}</strong></div>
                <div><span class="text-neutral">Kho xuất:</span> <strong>${p.ten_kho ? p.ten_kho + ' (' + p.ma_kho + ')' : p.ma_kho}</strong></div>
                <div><span class="text-neutral">Ngày xuất:</span> <strong>${p.ngay_xuat || '-'}</strong></div>
                <div><span class="text-neutral">Người lập:</span> <strong>${p.ten_nguoi_lap ? p.ten_nguoi_lap + ' (' + p.nguoi_lap + ')' : (p.nguoi_lap || '-')}</strong></div>
                <div><span class="text-neutral">Người duyệt:</span> <strong>${p.nguoi_duyet ? (p.ten_nguoi_duyet ? p.ten_nguoi_duyet + ' (' + p.nguoi_duyet + ')' : p.nguoi_duyet) : 'Chưa duyệt'}</strong></div>
                <div><span class="text-neutral">Trạng thái:</span> ${renderTrangThaiXuat(p.trang_thai)}</div>
                <div style="grid-column: 1 / -1;"><span class="text-neutral">Ghi chú:</span> ${p.ghi_chu || 'Không có'}</div>
            </div>
        `;

        const tbody = document.getElementById('detailItemsXuat');
        if (!json.items || !json.items.length) {
            tbody.innerHTML = `<tr><td colspan="4" style="text-align:center; color: var(--text-muted);">Chưa có dữ liệu chi tiết vật tư trong phiếu này.</td></tr>`;
        } else {
            tbody.innerHTML = json.items.map((it, i) => `
                <tr>
                    <td>${i + 1}</td>
                    <td>${it.ma_vat_tu}</td>
                    <td>${it.ten_vat_tu || '-'}</td>
                    <td><strong>${it.so_luong}</strong> ${it.don_vi_tinh || ''}</td>
                </tr>
            `).join('');
        }

        const actionBtns = document.getElementById('detailActionBtnsXuat');
        if (p.trang_thai === 'Chờ duyệt') {
            actionBtns.innerHTML = `
                <button type="button" class="btn btn-red" onclick="updateTrangThaiXuat('Từ chối')">Từ chối</button>
                <button type="button" class="btn btn-dark-blue" onclick="updateTrangThaiXuat('Đã xuất kho')">Duyệt xuất kho</button>
            `;
        } else {
            actionBtns.innerHTML = '';
        }

        document.getElementById('modalDetailXuat').classList.add('show');
    } catch (e) {
        alert('Không thể tải chi tiết phiếu xuất!');
    }
}

async function updateTrangThaiXuat(trangThai) {
    if (!currentMaPhieuXuat) return;
    if (!confirm(`Xác nhận chuyển trạng thái phiếu ${currentMaPhieuXuat} sang "${trangThai}"?`)) return;

    try {
        const res = await fetch(`${API_PHIEU_XUAT}?action=update_status`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ma_phieu_xuat: currentMaPhieuXuat, trang_thai: trangThai })
        });
        const json = await res.json();
        alert(json.message);
        if (json.status === 'success') {
            closeModal('modalDetailXuat');
            loadDanhSachPhieuXuat();
        }
    } catch (e) {
        alert('Lỗi cập nhật trạng thái!');
    }
}

function formatLoaiXuat(loai) {
    const map = {
        'XUAT_VAT_TU': 'Xuất vật tư',
        'XUAT_THANH_PHAM': 'Xuất thành phẩm'
    };
    return map[loai] || loai || '-';
}