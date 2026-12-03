const API_PHIEU_NHAP = '../api/phieu_nhap_api.php';
let danhMucVatTuNhap = [];
let currentMaPhieuNhap = null;

document.addEventListener('DOMContentLoaded', () => {
    loadInitDataNhap();
    loadDanhSachPhieuNhap();

    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const loaiFilter = document.getElementById('loaiFilter');

    if (searchInput) {
        searchInput.addEventListener('input', loadDanhSachPhieuNhap);
    }
    if (statusFilter) {
        statusFilter.addEventListener('change', loadDanhSachPhieuNhap);
    }
    if (loaiFilter) {
        loaiFilter.addEventListener('change', loadDanhSachPhieuNhap);
    }
});

async function loadInitDataNhap() {
    try {
        const res = await fetch(`${API_PHIEU_NHAP}?action=init_data`);
        const json = await res.json();
        if (json.status === 'success') {
            danhMucVatTuNhap = json.items || [];
            const selectKho = document.getElementById('inputMaKho');
            if (selectKho) {
                selectKho.innerHTML = '<option value="">-- Chọn kho nhập --</option>';
                json.khos.forEach(k => {
                    selectKho.innerHTML += `<option value="${k.ma_kho}">${k.ten_kho ? k.ten_kho + ' (' + k.ma_kho + ')' : k.ma_kho}</option>`;
                });
            }
        }
    } catch (e) {
        console.error('Lỗi tải danh mục:', e);
    }
}

async function loadDanhSachPhieuNhap() {
    const search = document.getElementById('searchInput')?.value || '';
    const trang_thai = document.getElementById('statusFilter')?.value || '';
    const loai_nhap = document.getElementById('loaiFilter')?.value || '';

    const params = new URLSearchParams({ action: 'list', search, trang_thai, loai_nhap });
    const tbody = document.getElementById('phieuNhapBody');

    try {
        const res = await fetch(`${API_PHIEU_NHAP}?${params.toString()}`);
        const json = await res.json();

        if (json.status !== 'success' || !json.data.length) {
            tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; color: var(--text-muted);">Không tìm thấy phiếu nhập kho nào.</td></tr>`;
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
                    <td><strong>${row.ma_phieu_nhap}</strong></td>
                    <td>${formatLoaiNhap(row.loai_nhap)}</td>
                    <td>${khoHienThi}</td>
                    <td>${nguoiLapHienThi}</td>
                    <td>${nguoiDuyetHienThi}</td>
                    <td>${row.ngay_nhap || '-'}</td>
                    <td>${renderTrangThaiText(row.trang_thai)}</td>
                    <td>
                        <button class="btn btn-white" onclick="openModalChiTietNhap('${row.ma_phieu_nhap}')">Chi tiết</button>
                    </td>
                </tr>
            `;
        }).join('');
    } catch (e) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; color: var(--color-tertiary);">Lỗi kết nối máy chủ!</td></tr>`;
    }
}

function renderTrangThaiText(status) {
    if (status === 'Đã nhập kho' || status === 'Đã duyệt') {
        return `<span style="color: #16794a; font-weight: 600;">${status}</span>`;
    }
    if (status === 'Từ chối') {
        return `<span style="color: var(--color-tertiary); font-weight: 600;">${status}</span>`;
    }
    return `<span style="color: var(--text-main); font-weight: 500;">${status || 'Chờ duyệt'}</span>`;
}

function openModalCreateNhap() {
    document.getElementById('formCreateNhap').reset();
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    document.getElementById('inputNgayNhap').value = now.toISOString().slice(0, 16);

    const tbodyItems = document.getElementById('createItemsBody');
    tbodyItems.innerHTML = '';
    addRowItemNhap();

    document.getElementById('modalCreateNhap').classList.add('show');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('show');
}

function addRowItemNhap() {
    const tbody = document.getElementById('createItemsBody');
    const options = danhMucVatTuNhap.map(it =>
        `<option value="${it.ma_hang}">${it.ma_hang} - ${it.ten_hang} (${it.don_vi_tinh || ''})</option>`
    ).join('');

    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td style="padding: 8px 12px;">
            <select class="form-input item-select">
                <option value="">-- Chọn vật tư / hàng hóa --</option>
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

async function submitCreateNhap() {
    const ma_kho = document.getElementById('inputMaKho').value;
    const loai_nhap = document.getElementById('inputLoaiNhap').value;
    const ngay_nhap = document.getElementById('inputNgayNhap').value;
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
        const res = await fetch(`${API_PHIEU_NHAP}?action=create`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ma_kho, loai_nhap, ngay_nhap, ghi_chu, items })
        });
        const json = await res.json();
        alert(json.message);
        if (json.status === 'success') {
            closeModal('modalCreateNhap');
            loadDanhSachPhieuNhap();
        }
    } catch (e) {
        alert('Có lỗi xảy ra khi lập phiếu nhập!');
    }
}

async function openModalChiTietNhap(maPhieu) {
    currentMaPhieuNhap = maPhieu;
    try {
        const res = await fetch(`${API_PHIEU_NHAP}?action=detail&ma_phieu_nhap=${encodeURIComponent(maPhieu)}`);
        const json = await res.json();
        if (json.status !== 'success') {
            alert(json.message);
            return;
        }

        const p = json.phieu;
        document.getElementById('detailTitleNhap').textContent = `Chi tiết phiếu nhập ${p.ma_phieu_nhap}`;
        document.getElementById('detailInfoNhap').innerHTML = `
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div><span class="text-neutral">Mã phiếu nhập:</span> <strong>${p.ma_phieu_nhap}</strong></div>
                <div><span class="text-neutral">Loại nhập:</span> <strong>${formatLoaiNhap(p.loai_nhap)}</strong></div>
                <div><span class="text-neutral">Kho nhập:</span> <strong>${p.ten_kho ? p.ten_kho + ' (' + p.ma_kho + ')' : p.ma_kho}</strong></div>
                <div><span class="text-neutral">Ngày nhập:</span> <strong>${p.ngay_nhap || '-'}</strong></div>
                <div><span class="text-neutral">Người lập:</span> <strong>${p.ten_nguoi_lap ? p.ten_nguoi_lap + ' (' + p.nguoi_lap + ')' : (p.nguoi_lap || '-')}</strong></div>
                <div><span class="text-neutral">Người duyệt:</span> <strong>${p.nguoi_duyet ? (p.ten_nguoi_duyet ? p.ten_nguoi_duyet + ' (' + p.nguoi_duyet + ')' : p.nguoi_duyet) : 'Chưa duyệt'}</strong></div>
                <div><span class="text-neutral">Trạng thái:</span> ${renderTrangThaiText(p.trang_thai)}</div>
                <div style="grid-column: 1 / -1;"><span class="text-neutral">Ghi chú:</span> ${p.ghi_chu || 'Không có'}</div>
            </div>
        `;

        const tbody = document.getElementById('detailItemsNhap');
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

        const actionBtns = document.getElementById('detailActionBtnsNhap');
        if (p.trang_thai === 'Chờ duyệt') {
            actionBtns.innerHTML = `
                <button type="button" class="btn btn-red" onclick="updateTrangThaiNhap('Từ chối')">Từ chối</button>
                <button type="button" class="btn btn-dark-blue" onclick="updateTrangThaiNhap('Đã nhập kho')">Duyệt nhập kho</button>
            `;
        } else {
            actionBtns.innerHTML = '';
        }

        document.getElementById('modalDetailNhap').classList.add('show');
    } catch (e) {
        alert('Không thể tải chi tiết phiếu nhập!');
    }
}

async function updateTrangThaiNhap(trangThai) {
    if (!currentMaPhieuNhap) return;
    if (!confirm(`Xác nhận chuyển trạng thái phiếu ${currentMaPhieuNhap} sang "${trangThai}"?`)) return;

    try {
        const res = await fetch(`${API_PHIEU_NHAP}?action=update_status`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ma_phieu_nhap: currentMaPhieuNhap, trang_thai: trangThai })
        });
        const json = await res.json();
        alert(json.message);
        if (json.status === 'success') {
            closeModal('modalDetailNhap');
            loadDanhSachPhieuNhap();
        }
    } catch (e) {
        alert('Lỗi cập nhật trạng thái!');
    }
}

function formatLoaiNhap(loai) {
    const map = {
        'NHAP_VAT_TU': 'Nhập vật tư',
        'NHAP_THANH_PHAM': 'Nhập thành phẩm'
    };
    return map[loai] || loai || '-';
}