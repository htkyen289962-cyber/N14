const API_PHIEU_XUAT = '../api/phieu_xuat_api.php';
let dsVatTuXuat = [];
let dsSanPhamXuat = [];
let currentMaPhieuXuat = null;

document.addEventListener('DOMContentLoaded', () => {
    loadInitDataXuat();
    loadDanhSachPhieuXuat();

    document.getElementById('searchInput')?.addEventListener('input', loadDanhSachPhieuXuat);
    document.getElementById('loaiFilter')?.addEventListener('change', loadDanhSachPhieuXuat);
    document.getElementById('statusFilter')?.addEventListener('change', loadDanhSachPhieuXuat);

    // Khi đổi loại xuất (Xuất sản xuất <-> Xuất bàn giao) thì đổi danh sách chọn hàng hóa
    document.getElementById('inputLoaiXuat')?.addEventListener('change', () => {
        const tbody = document.getElementById('createItemsBody');
        if (tbody) {
            tbody.innerHTML = '';
            addRowItemXuat();
        }
    });
});

function formatLoaiXuat(loai) {
    const map = {
        'Xuat san xuat': 'Xuất sản xuất',
        'Xuat ban giao': 'Xuất bàn giao'
    };
    return map[loai] || loai || '-';
}

function renderTrangThaiXuat(status) {
    if (status === 'Đã duyệt' || status === 'Da duyet') {
        return `<span style="color: #16794a; font-weight: 600;">Đã duyệt</span>`;
    }
    if (status === 'Từ chối') {
        return `<span style="color: var(--color-tertiary); font-weight: 600;">Từ chối</span>`;
    }
    return `<span style="color: var(--text-main); font-weight: 500;">${status || 'Chờ duyệt'}</span>`;
}

async function loadInitDataXuat() {
    try {
        const res = await fetch(`${API_PHIEU_XUAT}?action=init_data`);
        const json = await res.json();
        if (json.status === 'success') {
            dsVatTuXuat = json.vattus || [];
            dsSanPhamXuat = json.sanphams || [];

            const selectKho = document.getElementById('inputMaKho');
            if (selectKho) {
                selectKho.innerHTML = '<option value="">-- Chọn kho xuất --</option>';
                (json.khos || []).forEach(k => {
                    selectKho.innerHTML += `<option value="${k.ma_kho}">${k.ten_kho} (${k.ma_kho})</option>`;
                });
            }

            const selectLenh = document.getElementById('inputMaLenh');
            if (selectLenh) {
                selectLenh.innerHTML = '<option value="">-- Không gắn lệnh sản xuất --</option>';
                (json.lenhs || []).forEach(l => {
                    selectLenh.innerHTML += `<option value="${l.ma_lenh}">${l.ma_lenh}</option>`;
                });
            }
        }
    } catch (e) {
        console.error('Lỗi tải danh mục phiếu xuất:', e);
    }
}

async function loadDanhSachPhieuXuat() {
    const search = document.getElementById('searchInput')?.value || '';
    const loai_xuat = document.getElementById('loaiFilter')?.value || '';
    const trang_thai = document.getElementById('statusFilter')?.value || '';

    const params = new URLSearchParams({ action: 'list', search, loai_xuat, trang_thai });
    const tbody = document.getElementById('phieuXuatBody');

    try {
        const res = await fetch(`${API_PHIEU_XUAT}?${params.toString()}`);
        const json = await res.json();

        if (json.status !== 'success' || !json.data.length) {
            tbody.innerHTML = `<tr><td colspan="9" style="text-align:center; color: var(--text-muted);">Không tìm thấy phiếu xuất kho nào.</td></tr>`;
            return;
        }

        tbody.innerHTML = json.data.map(row => {
            const khoHienThi = row.ten_kho ? `${row.ten_kho}` : row.ma_kho;
            const nguoiLapHienThi = row.ten_nguoi_lap || row.nguoi_lap_phieu || '-';
            const nguoiDuyetHienThi = row.ten_nguoi_duyet || row.nguoi_duyet_phieu || '-';

            return `
                <tr>
                    <td><strong>${row.ma_phieu_xuat}</strong></td>
                    <td>${row.ma_lenh || '-'}</td>
                    <td>${formatLoaiXuat(row.loai_xuat)}</td>
                    <td>${khoHienThi}</td>
                    <td>${nguoiLapHienThi}</td>
                    <td>${nguoiDuyetHienThi}</td>
                    <td>${row.ngay_lap || '-'}</td>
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

function openModalCreateXuat() {
    document.getElementById('formCreateXuat').reset();
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    document.getElementById('inputNgayLap').value = now.toISOString().slice(0, 16);

    const tbodyItems = document.getElementById('createItemsBody');
    tbodyItems.innerHTML = '';
    addRowItemXuat();

    document.getElementById('modalCreateXuat').classList.add('show');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('show');
}

function addRowItemXuat() {
    const loaiXuat = document.getElementById('inputLoaiXuat')?.value || 'Xuat san xuat';
    const sourceList = (loaiXuat === 'Xuat ban giao') ? dsSanPhamXuat : dsVatTuXuat;
    const labelPlaceholder = (loaiXuat === 'Xuat ban giao') ? '-- Chọn sản phẩm bàn giao --' : '-- Chọn vật tư xuất --';

    const options = sourceList.map(it =>
        `<option value="${it.ma_hang}">${it.ma_hang} - ${it.ten_hang} (${it.don_vi_tinh || ''})</option>`
    ).join('');

    const tbody = document.getElementById('createItemsBody');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td style="padding: 8px 12px;">
            <select class="form-input item-select">
                <option value="">${labelPlaceholder}</option>
                ${options}
            </select>
        </td>
        <td style="padding: 8px 12px;">
            <input type="number" class="form-input item-qty" min="0.001" step="any" value="1">
        </td>
        <td style="padding: 8px 12px;">
            <input type="text" class="form-input item-note" placeholder="Ghi chú dòng...">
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
    const ngay_lap = document.getElementById('inputNgayLap').value;
    const ly_do_xuat = document.getElementById('inputLyDoXuat').value;

    const items = [];
    document.querySelectorAll('#createItemsBody tr').forEach(tr => {
        const ma_hang = tr.querySelector('.item-select')?.value;
        const so_luong = parseFloat(tr.querySelector('.item-qty')?.value) || 0;
        const ghi_chu = tr.querySelector('.item-note')?.value || '';
        if (ma_hang && so_luong > 0) {
            items.push({ ma_hang, so_luong, ghi_chu });
        }
    });

    try {
        const res = await fetch(`${API_PHIEU_XUAT}?action=create`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ma_kho, ma_lenh, loai_xuat, ngay_lap, ly_do_xuat, items })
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
                <div><span class="text-neutral">Loại xuất:</span> <strong>${formatLoaiXuat(p.loai_xuat)}</strong></div>
                <div><span class="text-neutral">Kho xuất:</span> <strong>${p.ten_kho ? p.ten_kho + ' (' + p.ma_kho + ')' : p.ma_kho}</strong></div>
                <div><span class="text-neutral">Ngày lập:</span> <strong>${p.ngay_lap || '-'}</strong></div>
                <div><span class="text-neutral">Người lập:</span> <strong>${p.ten_nguoi_lap || p.nguoi_lap_phieu || '-'}</strong></div>
                <div><span class="text-neutral">Người duyệt:</span> <strong>${p.ten_nguoi_duyet || p.nguoi_duyet_phieu || 'Chưa duyệt'}</strong></div>
                <div><span class="text-neutral">Trạng thái:</span> ${renderTrangThaiXuat(p.trang_thai)}</div>
                <div style="grid-column: 1 / -1;"><span class="text-neutral">Lý do xuất:</span> ${p.ly_do_xuat || 'Không có'}</div>
            </div>
        `;

        const tbody = document.getElementById('detailItemsXuat');
        if (!json.items || !json.items.length) {
            tbody.innerHTML = `<tr><td colspan="5" style="text-align:center; color: var(--text-muted);">Không có dữ liệu chi tiết trong phiếu này.</td></tr>`;
        } else {
            tbody.innerHTML = json.items.map((it, i) => `
                <tr>
                    <td>${i + 1}</td>
                    <td><strong>${it.ma_hang}</strong></td>
                    <td>${it.ten_hang || '-'}</td>
                    <td><strong>${Number(it.so_luong)}</strong> ${it.don_vi_tinh || ''}</td>
                    <td>${it.ghi_chu || '-'}</td>
                </tr>
            `).join('');
        }

        const actionBtns = document.getElementById('detailActionBtnsXuat');
        if (p.trang_thai === 'Chờ duyệt') {
            actionBtns.innerHTML = `
                <button type="button" class="btn btn-red" onclick="updateTrangThaiXuat('Từ chối')">Từ chối</button>
                <button type="button" class="btn btn-dark-blue" onclick="updateTrangThaiXuat('Đã duyệt')">Duyệt phiếu xuất</button>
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