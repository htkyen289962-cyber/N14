<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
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
    $kh_da_duyet = $conn->query("SELECT COUNT(*) FROM ke_hoach_san_xuat WHERE trang_thai = 'Đã duyệt'")->fetchColumn();
    $lenh_stats = $conn->query("
        SELECT 
            COUNT(*) as tong, 
            SUM(CASE WHEN trang_thai = 'Đang thực hiện' THEN 1 ELSE 0 END) as dang_thuc_hien,
            SUM(CASE WHEN trang_thai = 'Hoàn thành' THEN 1 ELSE 0 END) as hoan_thanh
        FROM lenh_san_xuat
    ")->fetch(PDO::FETCH_ASSOC);
    $sl_stats = $conn->query("SELECT SUM(so_luong_dat) as dat, SUM(so_luong_phe_pham) as loi FROM tien_do_san_xuat")->fetch(PDO::FETCH_ASSOC);

    // 2. Dữ liệu biểu đồ (7 ngày gần nhất)
    $chart_data = $conn->query("
        SELECT DATE(thoi_gian_ghi_nhan) as ngay, SUM(so_luong_dat) as dat, SUM(so_luong_phe_pham) as loi 
        FROM tien_do_san_xuat 
        GROUP BY DATE(thoi_gian_ghi_nhan) 
        ORDER BY ngay DESC LIMIT 7
    ")->fetchAll(PDO::FETCH_ASSOC);
    $chart_data = array_reverse($chart_data); // Đảo ngược để vẽ từ cũ đến mới

    // 3. Danh sách Lệnh SX đang thực hiện
    $active_orders = $conn->query("
        SELECT l.ma_lenh, sp.ten_sp, l.so_luong_xuat as chi_tieu, l.han_hoan_thanh,
               IFNULL((SELECT SUM(so_luong_dat) FROM tien_do_san_xuat WHERE ma_lenh = l.ma_lenh), 0) as dat
        FROM lenh_san_xuat l
        JOIN bom b ON l.ma_bom = b.ma_bom
        JOIN san_pham sp ON b.ma_sp = sp.ma_sp
        WHERE l.trang_thai = 'Đang thực hiện'
        ORDER BY l.han_hoan_thanh ASC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    // 4. Thông tin chú ý (Alerts)
    $alerts = ['plans' => [], 'late_orders' => [], 'low_stock' => []];
    $alerts['plans'] = $conn->query("SELECT ma_ke_hoach, ngay_lap FROM ke_hoach_san_xuat WHERE trang_thai = 'Đã duyệt' ORDER BY ngay_lap ASC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    
    // Lệnh quá hạn hoặc chậm (tỷ lệ < 100% nhưng sắp đến hạn trong 3 ngày)
    $alerts['late_orders'] = $conn->query("
        SELECT l.ma_lenh, l.han_hoan_thanh, 
               IF(l.han_hoan_thanh < CURDATE(), 'Quá hạn', 'Sắp đến hạn') as tinh_trang
        FROM lenh_san_xuat l
        WHERE l.trang_thai IN ('Chờ thực hiện', 'Đang thực hiện') 
        AND l.han_hoan_thanh <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)
        ORDER BY l.han_hoan_thanh ASC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Vật tư tồn thấp (< 50)
    $alerts['low_stock'] = $conn->query("
        SELECT v.ma_vat_tu, v.ten_vat_tu, t.so_luong_ton 
        FROM ton_kho_vat_tu t JOIN vat_tu v ON t.ma_vat_tu = v.ma_vat_tu 
        WHERE t.so_luong_ton < 50 ORDER BY t.so_luong_ton ASC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    // 5. Hoạt động gần đây (Union 10 log mới nhất)
    $activities = $conn->query("
        SELECT 'Kế hoạch mới' as loai, ma_ke_hoach as ma, trang_thai as ghi_chu, ngay_lap as thoi_gian FROM ke_hoach_san_xuat
        UNION ALL
        SELECT 'Lệnh SX' as loai, ma_lenh, trang_thai, ngay_tao FROM lenh_san_xuat
        UNION ALL
        SELECT 'Cập nhật tiến độ' as loai, ma_lenh, CONCAT('Đạt: ', so_luong_dat, ' - Lỗi: ', so_luong_phe_pham), thoi_gian_ghi_nhan FROM tien_do_san_xuat
        ORDER BY thoi_gian DESC LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'stats' => [
            'kh_da_duyet' => $kh_da_duyet,
            'lenh_tong' => $lenh_stats['tong'] ?? 0,
            'lenh_dang' => $lenh_stats['dang_thuc_hien'] ?? 0,
            'lenh_xong' => $lenh_stats['hoan_thanh'] ?? 0,
            'sl_dat' => $sl_stats['dat'] ?? 0,
            'sl_loi' => $sl_stats['loi'] ?? 0
        ],
        'chart' => $chart_data,
        'active_orders' => $active_orders,
        'alerts' => $alerts,
        'activities' => $activities
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>