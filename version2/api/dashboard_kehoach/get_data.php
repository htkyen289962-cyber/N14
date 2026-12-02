<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'kehoach') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']); exit;
}

require_once '../../config/database.php';
$sys_host = $db_host ?? $servername ?? $host ?? '127.0.0.1';
$sys_db   = $db_name ?? $dbname ?? $database ?? 'htql_sanxuat';
$sys_user = $db_user ?? $username ?? $user ?? 'root';
$sys_pass = $db_pass ?? $password ?? $pass ?? '';

try {
    $conn = new PDO("mysql:host=$sys_host;dbname=$sys_db;charset=utf8", $sys_user, $sys_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Thống kê tổng quan
    $yc_cho = $conn->query("SELECT COUNT(*) FROM phieu_yeu_cau_san_xuat WHERE trang_thai IN ('Chờ tiếp nhận', 'Chờ duyệt')")->fetchColumn();
    $yc_da = $conn->query("SELECT COUNT(*) FROM phieu_yeu_cau_san_xuat WHERE trang_thai IN ('Đã tiếp nhận', 'Đã duyệt')")->fetchColumn();
    
    $kh_stats = $conn->query("SELECT COUNT(*) as tong, SUM(CASE WHEN trang_thai = 'Chờ duyệt' THEN 1 ELSE 0 END) as cho FROM ke_hoach_san_xuat")->fetch(PDO::FETCH_ASSOC);
    
    $bom_hieu_luc = $conn->query("SELECT COUNT(*) FROM bom WHERE trang_thai = 'Đã duyệt' AND (ngay_het_hieu_luc IS NULL OR ngay_het_hieu_luc >= CURDATE())")->fetchColumn();

    // Tính số vật tư thiếu hụt
    $sqlThieu = "
        SELECT COUNT(nc.ma_vat_tu) 
        FROM (
            SELECT cb.ma_vat_tu, SUM(cb.dinh_luong * ct.so_luong_du_kien) as tong_nhu_cau
            FROM chi_tiet_ke_hoach_san_xuat ct
            JOIN ke_hoach_san_xuat kh ON ct.ma_ke_hoach = kh.ma_ke_hoach
            JOIN chi_tiet_bom cb ON ct.ma_bom = cb.ma_bom
            WHERE kh.trang_thai IN ('Đã duyệt', 'Đang thực hiện')
            GROUP BY cb.ma_vat_tu
        ) nc
        LEFT JOIN (
            SELECT ma_vat_tu, SUM(so_luong_ton) as tong_ton FROM ton_kho_vat_tu GROUP BY ma_vat_tu
        ) t ON nc.ma_vat_tu = t.ma_vat_tu
        WHERE nc.tong_nhu_cau > IFNULL(t.tong_ton, 0)
    ";
    $vt_thieu = $conn->query($sqlThieu)->fetchColumn();

    // 2. Dữ liệu biểu đồ (7 ngày gần nhất)
    $chart_data = $conn->query("
        SELECT ngay_yeu_cau as ngay, COUNT(*) as so_luong 
        FROM phieu_yeu_cau_san_xuat 
        GROUP BY ngay_yeu_cau 
        ORDER BY ngay DESC LIMIT 7
    ")->fetchAll(PDO::FETCH_ASSOC);
    $chart_data = array_reverse($chart_data);

    // 3. Danh sách Kế hoạch mới lập
    $active_plans = $conn->query("
        SELECT kh.ma_ke_hoach, ct.ma_sp, sp.ten_sp, ct.so_luong_du_kien as so_luong, kh.ngay_lap, kh.thoi_gian_du_kien as han_hoan_thanh, kh.trang_thai
        FROM ke_hoach_san_xuat kh
        JOIN chi_tiet_ke_hoach_san_xuat ct ON kh.ma_ke_hoach = ct.ma_ke_hoach
        JOIN san_pham sp ON ct.ma_sp = sp.ma_sp
        ORDER BY kh.ngay_lap DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    // 4. Danh sách Vật tư thiếu hụt
    $shortage_materials = $conn->query("
        SELECT nc.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, nc.tong_nhu_cau, IFNULL(t.tong_ton, 0) as tong_ton, (nc.tong_nhu_cau - IFNULL(t.tong_ton, 0)) as con_thieu
        FROM (
            SELECT cb.ma_vat_tu, SUM(cb.dinh_luong * ct.so_luong_du_kien) as tong_nhu_cau
            FROM chi_tiet_ke_hoach_san_xuat ct
            JOIN ke_hoach_san_xuat kh ON ct.ma_ke_hoach = kh.ma_ke_hoach
            JOIN chi_tiet_bom cb ON ct.ma_bom = cb.ma_bom
            WHERE kh.trang_thai IN ('Đã duyệt', 'Đang thực hiện')
            GROUP BY cb.ma_vat_tu
        ) nc
        JOIN vat_tu v ON nc.ma_vat_tu = v.ma_vat_tu
        LEFT JOIN (SELECT ma_vat_tu, SUM(so_luong_ton) as tong_ton FROM ton_kho_vat_tu GROUP BY ma_vat_tu) t ON nc.ma_vat_tu = t.ma_vat_tu
        WHERE nc.tong_nhu_cau > IFNULL(t.tong_ton, 0)
        ORDER BY con_thieu DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    // 5. Cần chú ý (Alerts)
    $alerts = ['req' => [], 'plan_wait' => [], 'bom_exp' => []];
    $alerts['req'] = $conn->query("SELECT ma_yeu_cau, ngay_yeu_cau FROM phieu_yeu_cau_san_xuat WHERE trang_thai IN ('Chờ tiếp nhận', 'Chờ duyệt') ORDER BY ngay_yeu_cau ASC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
    $alerts['plan_wait'] = $conn->query("SELECT ma_ke_hoach, ngay_lap FROM ke_hoach_san_xuat WHERE trang_thai = 'Chờ duyệt' ORDER BY ngay_lap ASC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
    $alerts['bom_exp'] = $conn->query("
        SELECT ma_bom, ngay_het_hieu_luc 
        FROM bom 
        WHERE trang_thai = 'Đã duyệt' AND ngay_het_hieu_luc IS NOT NULL AND ngay_het_hieu_luc <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) 
        ORDER BY ngay_het_hieu_luc ASC LIMIT 3
    ")->fetchAll(PDO::FETCH_ASSOC);

    // 6. Hoạt động gần đây
    $activities = $conn->query("
        SELECT 'Yêu cầu SX mới' as loai, ma_yeu_cau as ma, trang_thai as ghi_chu, ngay_yeu_cau as thoi_gian FROM phieu_yeu_cau_san_xuat
        UNION ALL
        SELECT 'Kế hoạch SX' as loai, ma_ke_hoach, trang_thai, ngay_lap FROM ke_hoach_san_xuat
        UNION ALL
        SELECT 'BOM Mới' as loai, ma_bom, trang_thai, ngay_tao FROM bom
        ORDER BY thoi_gian DESC LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'stats' => [
            'yc_cho' => $yc_cho, 'yc_da' => $yc_da,
            'kh_tong' => $kh_stats['tong'] ?? 0, 'kh_cho' => $kh_stats['cho'] ?? 0,
            'bom_hl' => $bom_hieu_luc, 'vt_thieu' => $vt_thieu
        ],
        'chart' => $chart_data,
        'active_plans' => $active_plans,
        'shortage_materials' => $shortage_materials,
        'alerts' => $alerts,
        'activities' => $activities
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>