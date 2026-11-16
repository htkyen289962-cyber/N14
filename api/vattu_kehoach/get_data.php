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
    $action = $_GET['action'] ?? 'list';

    if ($action === 'list') {
        // Lấy danh sách loại vật tư cho bộ lọc
        $types = $conn->query("SELECT * FROM loai_vat_tu ORDER BY ten_loai_vt")->fetchAll(PDO::FETCH_ASSOC);

        // Truy vấn danh sách vật tư kèm Tồn kho và Nhu cầu dự kiến
        $sqlList = "
            SELECT 
                v.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, v.quy_cach, v.ma_loai_vt,
                l.ten_loai_vt,
                IFNULL(t.tong_ton, 0) as tong_ton,
                IFNULL(nc.tong_nhu_cau, 0) as tong_nhu_cau
            FROM vat_tu v
            JOIN loai_vat_tu l ON v.ma_loai_vt = l.ma_loai_vt
            LEFT JOIN (
                SELECT ma_vat_tu, SUM(so_luong_ton) as tong_ton 
                FROM ton_kho_vat_tu 
                GROUP BY ma_vat_tu
            ) t ON v.ma_vat_tu = t.ma_vat_tu
            LEFT JOIN (
                SELECT cb.ma_vat_tu, SUM(cb.dinh_luong * ct.so_luong_du_kien) as tong_nhu_cau
                FROM chi_tiet_ke_hoach_san_xuat ct
                JOIN ke_hoach_san_xuat kh ON ct.ma_ke_hoach = kh.ma_ke_hoach
                JOIN chi_tiet_bom cb ON ct.ma_bom = cb.ma_bom
                WHERE kh.trang_thai IN ('Chờ duyệt', 'Đã duyệt', 'Đang thực hiện')
                GROUP BY cb.ma_vat_tu
            ) nc ON v.ma_vat_tu = nc.ma_vat_tu
            ORDER BY v.ma_vat_tu ASC
        ";
        $list = $conn->query($sqlList)->fetchAll(PDO::FETCH_ASSOC);

        // Tính toán thống kê
        $stats = ['low_stock' => 0, 'shortage' => 0, 'total_demand' => 0];
        foreach ($list as $item) {
            $ton = floatval($item['tong_ton']);
            $nhu_cau = floatval($item['tong_nhu_cau']);
            $stats['total_demand'] += $nhu_cau;
            if ($ton < 50 && $ton > 0) $stats['low_stock']++;
            if ($nhu_cau > $ton) $stats['shortage']++;
        }

        echo json_encode(['success' => true, 'data' => $list, 'types' => $types, 'stats' => $stats]);
    }
    elseif ($action === 'detail' && isset($_GET['ma_vat_tu'])) {
        $id = $_GET['ma_vat_tu'];
        
        // 1. Tồn kho chi tiết theo từng kho
        $stmtStock = $conn->prepare("
            SELECT k.ten_kho, t.so_luong_ton, t.ngay_cap_nhat
            FROM ton_kho_vat_tu t JOIN kho k ON t.ma_kho = k.ma_kho
            WHERE t.ma_vat_tu = ? AND t.so_luong_ton > 0
        ");
        $stmtStock->execute([$id]);
        $stocks = $stmtStock->fetchAll(PDO::FETCH_ASSOC);

        // 2. Nhu cầu vật tư chi tiết theo từng Kế hoạch
        $stmtDemand = $conn->prepare("
            SELECT kh.ma_ke_hoach, kh.trang_thai, sp.ten_sp, ct.so_luong_du_kien as sl_san_pham,
                   (cb.dinh_luong * ct.so_luong_du_kien) as nhu_cau_vat_tu
            FROM chi_tiet_ke_hoach_san_xuat ct
            JOIN ke_hoach_san_xuat kh ON ct.ma_ke_hoach = kh.ma_ke_hoach
            JOIN chi_tiet_bom cb ON ct.ma_bom = cb.ma_bom
            JOIN san_pham sp ON ct.ma_sp = sp.ma_sp
            WHERE cb.ma_vat_tu = ? AND kh.trang_thai IN ('Chờ duyệt', 'Đã duyệt', 'Đang thực hiện')
        ");
        $stmtDemand->execute([$id]);
        $demands = $stmtDemand->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'stocks' => $stocks, 'demands' => $demands]);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>