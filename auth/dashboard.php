<?php
declare(strict_types=1);
session_start();

// 1. Kiểm tra đăng nhập
if (!isset($_SESSION['ma_nguoi_dung'], $_SESSION['ma_vai_tro'])) {
    header("Location: login.php");
    exit();
}

$ho_ten = $_SESSION['ho_ten'] ?? 'Người dùng';

// 2. Kết nối CSDL (Sử dụng biến $conn)
require_once __DIR__ . '/../config/database.php';

// ==========================================
// 3. TRUY VẤN CÁC SỐ LIỆU KPI TỔNG QUAN
// ==========================================
try {
    // Lệnh sản xuất đang thực thi
    $stmt_orders = $conn->query("SELECT COUNT(*) FROM lenh_san_xuat WHERE trang_thai = 'Dang thuc hien'");
    $kpi_active_orders = $stmt_orders->fetchColumn() ?: 0;

    // Sản lượng đạt và phế phẩm trong ngày hôm nay
    $stmt_today = $conn->query("SELECT COALESCE(SUM(so_luong_dat), 0) AS total_dat, COALESCE(SUM(so_luong_phe_pham), 0) AS total_loi FROM tien_do_san_xuat WHERE DATE(thoi_gian_ghi_nhan) = CURDATE()");
    $today_stats = $stmt_today->fetch(PDO::FETCH_ASSOC);
    $kpi_today_dat = $today_stats['total_dat'];
    $kpi_today_loi = $today_stats['total_loi'];

    // Cảnh báo tồn kho (Giả sử tồn kho dưới 100 là sắp hết)
    $stmt_inventory = $conn->query("SELECT COUNT(*) FROM ton_kho_vat_tu WHERE so_luong_ton < 100");
    $kpi_inventory_low = $stmt_inventory->fetchColumn() ?: 0;

    // Danh sách lệnh đang chạy
    $sql_active_list = "
        SELECT 
            l.ma_lenh, 
            l.so_luong_xuat, 
            l.trang_thai,
            COALESCE(SUM(t.so_luong_dat), 0) AS tong_dat
        FROM lenh_san_xuat l
        LEFT JOIN tien_do_san_xuat t ON l.ma_lenh = t.ma_lenh
        WHERE l.trang_thai IN ('Dang thuc hien', 'Cho thuc hien')
        GROUP BY l.ma_lenh, l.so_luong_xuat, l.trang_thai
        ORDER BY l.ngay_tao DESC
        LIMIT 5
    ";
    $active_orders = $conn->query($sql_active_list)->fetchAll(PDO::FETCH_ASSOC);

    // Nhật ký tiến độ gần nhất
    $sql_logs = "
        SELECT 
            t.thoi_gian_ghi_nhan, 
            t.ma_lenh, 
            t.ca_lam_viec, 
            t.so_luong_dat, 
            t.so_luong_phe_pham, 
            t.ghi_chu, 
            n.ho_ten, 
            n.ma_nguoi_dung
        FROM tien_do_san_xuat t
        JOIN nguoi_dung n ON t.ma_nguoi_dung = n.ma_nguoi_dung
        ORDER BY t.thoi_gian_ghi_nhan DESC
        LIMIT 10
    ";
    $recent_logs = $conn->query($sql_logs)->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Tổng Quan - SMART MES</title>
    
    <!-- CSS Dependencies -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root { 
            --primary-gray: #696969; 
            --dark-gray: #4a4a4a; 
            --active-gold: #f59e0b; 
            --active-gold-hover: #d97706; 
            --light-bg: #f8fafc; 
        }
        body { 
            background-color: var(--light-bg); 
            font-family: 'Segoe UI', sans-serif; 
            color: #0f172a; 
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }
        
        .card-custom { border: 1px solid #cbd5e1; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .table-header-custom { background-color: var(--primary-gray) !important; color: #ffffff !important; font-weight: 700 !important; }
        .title-highlight { color: #374151; font-weight: 800; border-left: 5px solid var(--active-gold); padding-left: 10px; }
        th, td { font-weight: 600; }
        
        .tab-content-view { display: none; }
        .tab-content-view.active { display: block; }
    </style>
</head>
<body>

<div class="app-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="app-main">
        <?php
        $headerTitle = 'Bảng điều khiển tổng quan';
        require __DIR__ . '/../includes/header.php';
        ?>
        
        <!-- SIDEBAR -->
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

        <!-- MAIN CONTENT -->
        <div class="col-md-9 col-lg-10 offset-md-3 offset-lg-2 p-4">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="title-highlight m-0">Bảng Điều Khiển Chung Toàn Hệ Thống</h4>
                <div class="text-muted fw-bold">Xin chào, <span class="text-dark"><?= htmlspecialchars($ho_ten) ?></span>!</div>
            </div>

            <section id="view-dashboard" class="tab-content-view active">
                
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="card card-custom p-3 bg-white border-start border-4 border-primary">
                            <p class="text-muted small mb-1 fw-bold">Lệnh SX Đang Thực Thi</p>
                            <h3 class="fw-bold"><?= htmlspecialchars((string)$kpi_active_orders) ?></h3>
                            <small class="text-primary fw-bold">Toàn bộ xưởng</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-custom p-3 bg-white border-start border-4 border-success">
                            <p class="text-muted small mb-1 fw-bold">Sản Phẩm Đạt (Hôm nay)</p>
                            <h3 class="fw-bold text-success"><?= number_format((float)$kpi_today_dat) ?></h3>
                            <small class="text-muted">Cập nhật liên tục</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-custom p-3 bg-white border-start border-4 border-danger">
                            <p class="text-muted small mb-1 fw-bold">Phế Phẩm (Hôm nay)</p>
                            <h3 class="fw-bold text-danger"><?= number_format((float)$kpi_today_loi) ?></h3>
                            <small class="text-danger fw-bold">Cần lưu ý</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-custom p-3 bg-white border-start border-4 border-warning">
                            <p class="text-muted small mb-1 fw-bold">Cảnh Báo Vật Tư</p>
                            <h3 class="fw-bold"><?= htmlspecialchars((string)$kpi_inventory_low) ?></h3>
                            <small class="text-warning fw-bold text-dark">Dưới định mức an toàn</small>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-lg-7">
                        <div class="card card-custom p-4 bg-white h-100">
                            <h6 class="fw-bold mb-3">Biểu Đồ Tiến Độ (Dữ liệu tĩnh minh họa)</h6>
                            <div style="height: 250px;"><canvas id="chart-production-progress"></canvas></div>
                        </div>
                    </div>
                    
                    <div class="col-lg-5">
                        <div class="card card-custom p-4 bg-white h-100">
                            <h6 class="fw-bold mb-3">Lệnh Sản Xuất Đang Chạy (Real-time)</h6>
                            <div class="table-responsive">
                                <table class="table table-borderless align-middle small">
                                    <thead class="border-bottom">
                                        <tr class="text-muted">
                                            <th>Mã Lệnh</th>
                                            <th>Tiến Độ</th>
                                            <th>Trạng Thái</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($active_orders) > 0): ?>
                                            <?php foreach ($active_orders as $order): 
                                                $percent = 0;
                                                if ($order['so_luong_xuat'] > 0) {
                                                    $percent = round(($order['tong_dat'] / $order['so_luong_xuat']) * 100);
                                                }
                                                $bar_width = $percent > 100 ? 100 : $percent;
                                            ?>
                                            <tr>
                                                <td class="fw-bold text-warning"><?= htmlspecialchars($order['ma_lenh']) ?></td>
                                                <td>
                                                    <div class="d-flex justify-content-between small mb-1">
                                                        <span><?= number_format((float)$order['tong_dat'], 0) ?> / <?= number_format((float)$order['so_luong_xuat'], 0) ?></span>
                                                        <span><?= $percent ?>%</span>
                                                    </div>
                                                    <div class="progress" style="height: 6px;">
                                                        <div class="progress-bar <?= $percent >= 100 ? 'bg-success' : 'bg-primary' ?>" style="width: <?= $bar_width ?>%"></div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge <?= $order['trang_thai'] == 'Dang thuc hien' ? 'bg-warning text-dark' : 'bg-secondary' ?>">
                                                        <?= htmlspecialchars($order['trang_thai']) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="3" class="text-center text-muted">Không có lệnh nào đang chạy</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-custom p-4 bg-white">
                    <h6 class="fw-bold mb-3">Nhật Ký Ghi Nhận Tiến Độ Gần Đây (Toàn Xưởng)</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle text-center small mb-0">
                            <thead>
                                <tr class="table-header-custom">
                                    <th>Thời Gian</th>
                                    <th>Mã Lệnh</th>
                                    <th>Ca Làm Việc</th>
                                    <th>SL Đạt</th>
                                    <th>Phế Phẩm</th>
                                    <th>Người Ghi Nhận</th>
                                    <th>Ghi Chú</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($recent_logs) > 0): ?>
                                    <?php foreach ($recent_logs as $log): ?>
                                    <tr>
                                        <td class="text-muted"><?= date('H:i d/m/Y', strtotime($log['thoi_gian_ghi_nhan'])) ?></td>
                                        <td class="fw-bold"><?= htmlspecialchars($log['ma_lenh']) ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($log['ca_lam_viec'] ?? 'Không rõ') ?></span></td>
                                        <td class="fw-bold text-success">+<?= number_format((float)$log['so_luong_dat'], 0) ?></td>
                                        <td class="fw-bold text-danger"><?= number_format((float)$log['so_luong_phe_pham'], 0) ?></td>
                                        <td><?= htmlspecialchars($log['ho_ten']) ?> <br><small class="text-muted">(<?= htmlspecialchars($log['ma_nguoi_dung']) ?>)</small></td>
                                        <td class="text-start"><?= htmlspecialchars($log['ghi_chu'] ?? '') ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-muted">Chưa có bản ghi tiến độ nào.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </section>
            </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function switchTab(tabId, el) {
        document.querySelectorAll('.tab-content-view').forEach(s => s.classList.remove('active'));
        const target = document.getElementById(tabId);
        if(target) target.classList.add('active');
        
        document.querySelectorAll('.sidebar .nav-link').forEach(a => a.classList.remove('active'));
        if(el) el.classList.add('active');
    }

    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('chart-production-progress');
        if(ctx) {
            new Chart(ctx.getContext('2d'), { 
                type: 'bar', 
                data: { 
                    labels: ['Ca Sáng', 'Ca Chiều', 'Ca Đêm'], 
                    datasets: [
                        { label: 'Số Lượng Đạt', data: [420, 390, 120], backgroundColor: '#198754' }, 
                        { label: 'Phế Phẩm', data: [12, 18, 2], backgroundColor: '#dc3545' }
                    ] 
                }, 
                options: { 
                    responsive: true, 
                    maintainAspectRatio: false 
                } 
            });
        }
    });
</script>
</body>
</html>