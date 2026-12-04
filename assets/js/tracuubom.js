let bomList = [];

document.addEventListener('DOMContentLoaded', () => {
    loadBOMs();
    document.getElementById('searchInput').addEventListener('input', renderTable);
    document.getElementById('statusFilter').addEventListener('change', renderTable);
});

function loadBOMs() {
    const tbody = document.querySelector('#bomTable tbody');
    tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding: 20px;">Đang tải dữ liệu...</td></tr>';

    fetch('../api/bom/get_list.php')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                bomList = data.data;
                renderTable();
            } else {
                tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; color: red;">Lỗi: ${data.message}</td></tr>`;
            }
        })
        .catch(err => {
            tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; color: red;">Lỗi kết nối API</td></tr>`;
        });
}

function renderTable() {
    const search = document.getElementById('searchInput').value.toLowerCase();
    const status = document.getElementById('statusFilter').value;
    const tbody = document.querySelector('#bomTable tbody');
    tbody.innerHTML = '';

    const filtered = bomList.filter(b => {
        const matchSearch = b.ma_bom.toLowerCase().includes(search) || 
                            b.ma_sp.toLowerCase().includes(search) || 
                            b.ten_sp.toLowerCase().includes(search);
        const matchStatus = status === '' || b.trang_thai === status;
        return matchSearch && matchStatus;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding: 20px;">Không tìm thấy BOM nào</td></tr>';
        return;
    }

    filtered.forEach(b => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><strong>${b.ma_bom}</strong></td>
            <td>${b.ma_sp}</td>
            <td>${b.ten_sp}</td>
            <td>${b.version}</td>
            <td>${b.trang_thai}</td>
            <td>${b.ngay_tao}</td>
            <td>${b.ngay_het_hieu_luc || '-'}</td>
            <td style="text-align: right;">
                <button class="btn btn-white" onclick="viewDetail('${b.ma_bom}')">Chi tiết</button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function viewDetail(ma_bom) {
    document.getElementById('v_materials').innerHTML = '<tr><td colspan="5">Đang tải...</td></tr>';
    document.getElementById('detailModal').classList.add('show');

    fetch(`../api/bom/get_detail.php?ma_bom=${ma_bom}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const info = data.info;
                document.getElementById('modalTitle').textContent = `Định mức (BOM): ${info.ma_bom}`;
                document.getElementById('v_ma_bom').textContent = info.ma_bom;
                document.getElementById('v_version').textContent = info.version;
                document.getElementById('v_san_pham').textContent = `${info.ma_sp} - ${info.ten_sp}`;
                document.getElementById('v_trang_thai').textContent = info.trang_thai;
                document.getElementById('v_ngay_tao').textContent = info.ngay_tao;
                document.getElementById('v_ngay_het_hieu_luc').textContent = info.ngay_het_hieu_luc || 'Vô thời hạn';
                document.getElementById('v_ly_do_tu_choi').textContent = info.ly_do_tu_choi || '';
                document.getElementById('rejectionReasonField').style.display = info.ly_do_tu_choi ? '' : 'none';

                // Render Vật tư
                const mBody = document.getElementById('v_materials');
                mBody.innerHTML = '';
                data.materials.forEach(m => {
                    mBody.innerHTML += `
                        <tr>
                            <td>${m.ma_vat_tu}</td>
                            <td>${m.ten_vat_tu}</td>
                            <td>${m.quy_cach || '-'}</td>
                            <td>${m.don_vi_tinh}</td>
                            <td style="text-align: right; font-weight: bold;">${parseFloat(m.dinh_luong)}</td>
                        </tr>
                    `;
                });

                // Render Phiên bản khác
                const vBody = document.getElementById('v_other_versions');
                const vBlock = document.getElementById('otherVersionsBlock');
                
                if (data.other_versions.length > 0) {
                    vBlock.style.display = 'block';
                    vBody.innerHTML = '';
                    data.other_versions.forEach(v => {
                        vBody.innerHTML += `
                            <tr>
                                <td>${v.ma_bom}</td>
                                <td>${v.version}</td>
                                <td>${v.trang_thai}</td>
                                <td>${v.ngay_tao}</td>
                                <td style="text-align: right;">
                                    <button class="btn btn-white" onclick="viewDetail('${v.ma_bom}')">Xem BOM này</button>
                                </td>
                            </tr>
                        `;
                    });
                } else {
                    vBlock.style.display = 'none';
                }
            } else {
                alert(data.message);
                closeModal();
            }
        });
}

function closeModal() {
    document.getElementById('detailModal').classList.remove('show');
}