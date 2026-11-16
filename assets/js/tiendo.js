let orderList = [];

document.addEventListener('DOMContentLoaded', () => {
    loadProgress();
    document.getElementById('searchInput').addEventListener('input', renderTable);
    document.getElementById('statusFilter').addEventListener('change', renderTable);
    document.getElementById('alertFilter').addEventListener('change', renderTable);
});

function loadProgress() {
    const tbody = document.querySelector('#progressTable tbody');
    tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding: 20px;">Đang tải dữ liệu...</td></tr>';

    fetch('../api/tiendo/get_list.php')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                document.getElementById('stat-active').textContent = data.stats.dang_thuc_hien;
                document.getElementById('stat-completed').textContent = data.stats.hoan_thanh;
                document.getElementById('stat-yield').textContent = parseFloat(data.stats.tong_dat);
                document.getElementById('stat-defect').textContent = parseFloat(data.stats.tong_loi);
                
                orderList = data.data;
                renderTable();
            } else {
                tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; color: red;">Lỗi CSDL: ${data.message}</td></tr>`;
            }
        })
        .catch(err => {
            tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; color: red;">Lỗi kết nối API</td></tr>`;
        });
}

function renderTable() {
    const search = document.getElementById('searchInput').value.toLowerCase();
    const status = document.getElementById('statusFilter').value;
    const alertF = document.getElementById('alertFilter').value;
    const tbody = document.querySelector('#progressTable tbody');
    tbody.innerHTML = '';
    
    const today = new Date().toISOString().split('T')[0];

    const filtered = orderList.filter(o => {
        const matchSearch = o.ma_lenh.toLowerCase().includes(search) || o.ten_sp.toLowerCase().includes(search) || o.ma_sp.toLowerCase().includes(search);
        
        let matchStatus = true;
        // Gom nhóm trạng thái không dấu và có dấu
        if (status === 'Chờ thực hiện') matchStatus = (o.trang_thai === 'Chờ thực hiện' || o.trang_thai === 'Cho thuc hien');
        else if (status === 'Đang thực hiện') matchStatus = (o.trang_thai === 'Đang thực hiện' || o.trang_thai === 'Dang thuc hien');
        else if (status === 'Hoàn thành') matchStatus = (o.trang_thai === 'Hoàn thành' || o.trang_thai === 'Hoan thanh');
        else if (status !== '') matchStatus = o.trang_thai === status;

        const rate = (parseFloat(o.tong_dat) / parseFloat(o.chi_tieu)) * 100;
        let matchAlert = true;
        
        // Logic phát hiện chậm tiến độ: Quá hạn mà chưa đạt 100%
        if (alertF === 'slow') {
            matchAlert = (o.han_hoan_thanh && o.han_hoan_thanh < today && rate < 100);
        } else if (alertF === 'defect') {
            matchAlert = parseFloat(o.tong_loi) > 0;
        }

        return matchSearch && matchStatus && matchAlert;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding: 20px;">Không có dữ liệu tiến độ</td></tr>';
        return;
    }

    filtered.forEach(o => {
        const chiTieu = parseFloat(o.chi_tieu);
        const dat = parseFloat(o.tong_dat);
        const loi = parseFloat(o.tong_loi);
        let rate = ((dat / chiTieu) * 100).toFixed(1);
        if (rate > 100) rate = 100;

        // Cảnh báo giao diện
        const isLate = o.han_hoan_thanh && o.han_hoan_thanh < today && rate < 100;
        let dateColor = isLate ? 'color: var(--color-tertiary); font-weight: bold;' : '';
        let defectColor = loi > 0 ? 'color: var(--color-tertiary); font-weight: bold;' : '';

        tbody.innerHTML += `
            <tr>
                <td><strong>${o.ma_lenh}</strong></td>
                <td>${o.ma_sp} - ${o.ten_sp}</td>
                <td style="text-align: right;">${chiTieu}</td>
                <td style="text-align: right; font-weight: bold;">${dat}</td>
                <td style="text-align: right; ${defectColor}">${loi}</td>
                <td>
                    <div class="progress-text">${rate}%</div>
                    <div class="progress-wrapper">
                        <div class="progress-fill" style="width: ${rate}%;"></div>
                    </div>
                </td>
                <td style="${dateColor}">${o.han_hoan_thanh || '-'}</td>
                <td style="text-align: right;">
                    <button class="btn btn-white" onclick="viewDetail('${o.ma_lenh}')">Lịch sử</button>
                </td>
            </tr>
        `;
    });
}

function viewDetail(ma_lenh) {
    document.getElementById('v_history').innerHTML = '<tr><td colspan="7" style="text-align:center;">Đang tải...</td></tr>';
    document.getElementById('detailModal').classList.add('show');

    fetch(`../api/tiendo/get_detail.php?ma_lenh=${ma_lenh}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const info = data.info;
                document.getElementById('modalTitle').textContent = `Tiến độ Lệnh: ${info.ma_lenh}`;
                
                document.getElementById('v_ma_lenh').textContent = info.ma_lenh;
                document.getElementById('v_san_pham').textContent = `${info.ten_sp} (${info.ma_sp})`;
                document.getElementById('v_trang_thai').textContent = info.trang_thai;
                document.getElementById('v_chi_tieu').textContent = `${parseFloat(info.chi_tieu)} ${info.don_vi_tinh}`;
                
                const rate = ((parseFloat(info.tong_dat) / parseFloat(info.chi_tieu)) * 100).toFixed(1);
                document.getElementById('v_tong_dat').textContent = `${parseFloat(info.tong_dat)} ${info.don_vi_tinh} (${rate}%)`;
                document.getElementById('v_tong_loi').textContent = parseFloat(info.tong_loi);

                const hBody = document.getElementById('v_history');
                hBody.innerHTML = '';
                
                if (data.history.length === 0) {
                    hBody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Chưa có dữ liệu ghi nhận tiến độ</td></tr>';
                } else {
                    data.history.forEach(h => {
                        const defectStyle = parseFloat(h.so_luong_phe_pham) > 0 ? 'color: var(--color-tertiary); font-weight: bold;' : '';
                        hBody.innerHTML += `
                            <tr>
                                <td>${h.ma_tien_do}</td>
                                <td>${h.thoi_gian_ghi_nhan}</td>
                                <td>${h.ca_lam_viec || '-'}</td>
                                <td>${h.nguoi_ghi_nhan}</td>
                                <td style="text-align: right; font-weight: bold;">${parseFloat(h.so_luong_dat)}</td>
                                <td style="text-align: right; ${defectStyle}">${parseFloat(h.so_luong_phe_pham)}</td>
                                <td>${h.ghi_chu || '-'}</td>
                            </tr>
                        `;
                    });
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