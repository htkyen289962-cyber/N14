<?php
session_start();
if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    header("Location: ../index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tiếp nhận kế hoạch - Quản đốc</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Bổ sung style Modal thống nhất với UI hiện tại */
        .page-container { padding: 24px; max-width: 1400px; margin: 0 auto; }
        .stats-row { display: flex; gap: 20px; margin-bottom: 24px; }
        .stat-card { flex: 1; padding: 20px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--bg-surface); }
        .stat-title { font-size: 13px; color: var(--text-muted); text-transform: uppercase; font-weight: 600; margin-bottom: 8px; }
        .stat-value { font-size: 24px; font-weight: 700; color: var(--color-primary); }
        .filter-row { display: flex; gap: 16px; margin-bottom: 20px; }
        
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center; }
        .modal-overlay.show { display: flex; }
        .modal-content { background: var(--bg-surface); width: 900px; max-width: 95%; max-height: 90vh; border-radius: 8px; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
        .modal-header { padding: 16px 24px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; background: #fff; }
        .modal-body { padding: 24px; overflow-y: auto; }
        .modal-footer { padding: 16px 24px; border-top: 1px solid var(--border-color); background: #f8fafc; display: flex; justify-content: flex-end; gap: 12px; }
        .close-btn { background: none; border: none; font-size: 20px; cursor: pointer; color: var(--text-muted); }
        
        .detail-group { margin-bottom: 24px; }
        .detail-group h4 { margin-bottom: 12px; color: var(--color-primary); font-size: 15px; border-left: 3px solid var(--color-secondary); padding-left: 8px; }
        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; margin-bottom: 16px; }
        .info-item .label { color: var(--text-muted); font-size: 12px; }
        .info-item .value { font-weight: 600; color: var(--text-main); font-size: 14px; }
        
        #rejectReasonBlock { display: none; margin-top: 16px; }
        .form-textarea { width: 100%; padding: 12px; border: 1px solid var(--color-tertiary); border-radius: 4px; font-family: inherit; margin-top: 8px; resize: vertical; min-height: 80px;}
    </style>
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="page-container">
    <h2 class="card-title" style="margin-bottom: 20px;">Tiếp nhận kế hoạch sản xuất</h2>

    <!-- Stats Section -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-title">Tổng kế hoạch</div>
            <div class="stat-value" id="stat-total">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Chờ duyệt</div>
            <div class="stat-value" id="stat-pending">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Đã phê duyệt</div>
            <div class="stat-value" id="stat-approved">0</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Từ chối</div>
            <div class="stat-value" id="stat-rejected">0</div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Danh sách kế hoạch chờ xử lý</h3>
        </div>
        <div class="card-body" style="padding: 16px 24px;">
            <div class="filter-row">
                <input type="text" id="searchInput" class="form-input" placeholder="Tìm mã KH hoặc mã YC..." style="width: 250px;">
                <select id="statusFilter" class="form-input" style="width: 180px;">
                    <option value="">Tất cả trạng thái</option>
                    <option value="Cho duyet">Chờ duyệt</option>
                    <option value="Da duyet">Đã duyệt</option>
                    <option value="Tu choi">Từ chối</option>
                </select>
            </div>

            <div class="table-responsive">
                <table class="table" id="planTable">
                    <thead>
                        <tr>
                            <th>Mã Kế hoạch</th>
                            <th>Mã Yêu cầu</th>
                            <th>Người lập</th>
                            <th>Ngày lập</th>
                            <th>Dự kiến thực hiện</th>
                            <th>Trạng thái</th>
                            <th style="text-align: right;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Data rendered via JS -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Chi tiết kế hoạch -->
<div class="modal-overlay" id="detailModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="card-title" id="modalTitle">Chi tiết Kế hoạch</h3>
            <button class="close-btn" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="detail-group">
                <h4>Thông tin chung</h4>
                <div class="info-grid">
                    <div class="info-item"><div class="label">Mã kế hoạch</div><div class="value" id="v_ma_kh"></div></div>
                    <div class="info-item"><div class="label">Mã yêu cầu SX</div><div class="value" id="v_ma_yc"></div></div>
                    <div class="info-item"><div class="label">Người lập</div><div class="value" id="v_nguoi_lap"></div></div>
                    <div class="info-item"><div class="label">Ngày lập</div><div class="value" id="v_ngay_lap"></div></div>
                    <div class="info-item"><div class="label">Dự kiến thực hiện</div><div class="value" id="v_du_kien"></div></div>
                    <div class="info-item"><div class="label">Mục đích yêu cầu</div><div class="value" id="v_muc_dich"></div></div>
                </div>
                <div class="info-item"><div class="label">Ghi chú kế hoạch</div><div class="value" id="v_ghi_chu"></div></div>
            </div>

            <div class="detail-group">
                <h4>Sản phẩm & BOM</h4>
                <table class="table">
                    <thead>
                        <tr><th>Mã SP</th><th>Tên sản phẩm</th><th>ĐVT</th><th>Mã BOM</th><th>SL Dự kiến</th></tr>
                    </thead>
                    <tbody id="v_products"></tbody>
                </table>
            </div>

            <div class="detail-group">
                <h4>Nhu cầu vật tư & Tồn kho</h4>
                <table class="table">
                    <thead>
                        <tr><th>Mã VT</th><th>Tên vật tư</th><th>ĐVT</th><th>Số lượng cần</th><th>Tồn kho hiện tại</th><th>Đánh giá</th></tr>
                    </thead>
                    <tbody id="v_materials"></tbody>
                </table>
            </div>
            
            <div id="rejectReasonBlock">
                <label class="info-item">
                    <div class="label" style="color: var(--color-tertiary);">Vui lòng nhập lý do từ chối:</div>
                    <textarea id="txtRejectReason" class="form-textarea" placeholder="Nhập lý do..."></textarea>
                </label>
            </div>
        </div>
        <div class="modal-footer" id="modalActionButtons">
            <button class="btn btn-white" onclick="closeModal()">Đóng</button>
            <button class="btn btn-red" id="btnShowReject" onclick="showRejectInput()">Từ chối</button>
            <button class="btn btn-red" id="btnConfirmReject" onclick="processPlan('tuchoi')" style="display:none;">Xác nhận Từ chối</button>
            <button class="btn btn-dark-blue" id="btnApprove" onclick="processPlan('duyet')">Phê duyệt</button>
        </div>
    </div>
</div>

<script>
let currentPlans = [];
let currentViewingId = null;

document.addEventListener('DOMContentLoaded', () => {
    loadPlans();
    document.getElementById('searchInput').addEventListener('input', renderTable);
    document.getElementById('statusFilter').addEventListener('change', renderTable);
});

function loadPlans() {
    fetch('../api/kehoach/get_list.php')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Update Stats
                document.getElementById('stat-total').textContent = data.stats.tong_so || 0;
                document.getElementById('stat-pending').textContent = data.stats.cho_duyet || 0;
                document.getElementById('stat-approved').textContent = data.stats.da_duyet || 0;
                document.getElementById('stat-rejected').textContent = data.stats.tu_choi || 0;
                
                currentPlans = data.data;
                renderTable();
            }
        });
}

function renderTable() {
    const search = document.getElementById('searchInput').value.toLowerCase();
    const status = document.getElementById('statusFilter').value;
    const tbody = document.querySelector('#planTable tbody');
    tbody.innerHTML = '';

    const filtered = currentPlans.filter(p => {
        const matchSearch = p.ma_ke_hoach.toLowerCase().includes(search) || p.ma_yeu_cau.toLowerCase().includes(search);
        const matchStatus = status === '' || p.trang_thai === status;
        return matchSearch && matchStatus;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding: 20px;">Không tìm thấy dữ liệu</td></tr>';
        return;
    }

    filtered.forEach(p => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><strong>${p.ma_ke_hoach}</strong></td>
            <td>${p.ma_yeu_cau}</td>
            <td>${p.nguoi_lap}</td>
            <td>${p.ngay_lap.substring(0, 10)}</td>
            <td>${p.thoi_gian_du_kien ? p.thoi_gian_du_kien : '-'}</td>
            <td>${p.trang_thai}</td>
            <td style="text-align: right;">
                <button class="btn btn-white" onclick="viewDetail('${p.ma_ke_hoach}')">Xem chi tiết</button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function viewDetail(id) {
    currentViewingId = id;
    fetch(`../api/kehoach/get_detail.php?ma_ke_hoach=${id}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const info = data.info;
                document.getElementById('modalTitle').textContent = `Chi tiết Kế hoạch: ${info.ma_ke_hoach}`;
                document.getElementById('v_ma_kh').textContent = info.ma_ke_hoach;
                document.getElementById('v_ma_yc').textContent = info.ma_yeu_cau;
                document.getElementById('v_nguoi_lap').textContent = info.ten_nguoi_lap;
                document.getElementById('v_ngay_lap').textContent = info.ngay_lap;
                document.getElementById('v_du_kien').textContent = info.thoi_gian_du_kien || '-';
                document.getElementById('v_muc_dich').textContent = info.muc_dich || '-';
                document.getElementById('v_ghi_chu').textContent = info.ghi_chu || '-';

                // Sản phẩm
                const pBody = document.getElementById('v_products');
                pBody.innerHTML = '';
                data.products.forEach(p => {
                    pBody.innerHTML += `<tr>
                        <td>${p.ma_sp}</td><td>${p.ten_sp}</td><td>${p.don_vi_tinh}</td>
                        <td>${p.ma_bom}</td><td><strong>${parseFloat(p.so_luong_du_kien)}</strong></td>
                    </tr>`;
                });

                // Vật tư
                const mBody = document.getElementById('v_materials');
                mBody.innerHTML = '';
                let isValidInventory = true;
                data.materials.forEach(m => {
                    const can = parseFloat(m.so_luong_can);
                    const ton = parseFloat(m.ton_kho_hien_tai);
                    const isEnough = ton >= can;
                    if(!isEnough) isValidInventory = false;
                    
                    mBody.innerHTML += `<tr>
                        <td>${m.ma_vat_tu}</td><td>${m.ten_vat_tu}</td><td>${m.don_vi_tinh}</td>
                        <td>${can}</td>
                        <td style="${!isEnough ? 'color: var(--color-tertiary); font-weight:bold;' : ''}">${ton}</td>
                        <td>${isEnough ? 'Đủ' : '<span style="color: var(--color-tertiary);">Thiếu</span>'}</td>
                    </tr>`;
                });

                // Reset Action UI
                document.getElementById('rejectReasonBlock').style.display = 'none';
                document.getElementById('txtRejectReason').value = '';
                
                // Chỉ hiển thị nút thao tác nếu đang chờ duyệt
                if (info.trang_thai === 'Cho duyet') {
                    document.getElementById('btnApprove').style.display = 'inline-flex';
                    document.getElementById('btnShowReject').style.display = 'inline-flex';
                    document.getElementById('btnConfirmReject').style.display = 'none';
                } else {
                    document.getElementById('btnApprove').style.display = 'none';
                    document.getElementById('btnShowReject').style.display = 'none';
                    document.getElementById('btnConfirmReject').style.display = 'none';
                }

                document.getElementById('detailModal').classList.add('show');
            }
        });
}

function showRejectInput() {
    document.getElementById('rejectReasonBlock').style.display = 'block';
    document.getElementById('btnShowReject').style.display = 'none';
    document.getElementById('btnConfirmReject').style.display = 'inline-flex';
    document.getElementById('btnApprove').style.display = 'none'; // Ẩn nút phê duyệt đi để tránh bấm nhầm
}

function processPlan(action) {
    const lyDo = document.getElementById('txtRejectReason').value;
    
    if (action === 'tuchoi' && lyDo.trim() === '') {
        alert('Vui lòng nhập lý do từ chối.');
        return;
    }

    if (!confirm(`Bạn có chắc chắn muốn ${action === 'duyet' ? 'PHÊ DUYỆT' : 'TỪ CHỐI'} kế hoạch này?`)) return;

    fetch('../api/kehoach/process.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            ma_ke_hoach: currentViewingId,
            action: action,
            ly_do: lyDo
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            closeModal();
            loadPlans(); // Reload list
        } else {
            alert(data.message);
        }
    });
}

function closeModal() {
    document.getElementById('detailModal').classList.remove('show');
    currentViewingId = null;
}
</script>
</body>
</html>