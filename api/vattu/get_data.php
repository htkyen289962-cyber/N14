<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

require_once '../../config/database.php';
$sys_host = $db_host ?? $servername ?? $host ?? '127.0.0.1';
$sys_db   = $db_name ?? $dbname ?? $database ?? 'htql_sanxuat';
$sys_user = $db_user ?? $username ?? $user ?? 'root';
$sys_pass = $db_pass ?? $password ?? $pass ?? '';

try {
    $conn = new PDO("mysql:host=$sys_host;dbname=$sys_db;charset=utf8", $sys_user, $sys_pass);
    $action = $_GET['action'] ?? 'all';
    $user_id = $_SESSION['user_id'];

    if ($action === 'permissions') {
        // Lấy quyền động từ bảng phan_quyen dựa vào user_id
        $stmtRole = $conn->prepare("SELECT ma_vai_tro FROM nguoi_dung WHERE ma_nguoi_dung = ?");
        $stmtRole->execute([$user_id]);
        $role_id = $stmtRole->fetchColumn();

        $stmtPerm = $conn->prepare("SELECT ma_cn, quyen_c, quyen_r, quyen_u, quyen_d FROM phan_quyen WHERE ma_vai_tro = ? AND ma_cn IN ('CN03', 'CN04')");
        $stmtPerm->execute([$role_id]);
        $perms = [];
        while ($row = $stmtPerm->fetch(PDO::FETCH_ASSOC)) {
            $perms[$row['ma_cn']] = $row;
        }
        echo json_encode(['success' => true, 'permissions' => $perms]);
        exit;
    }

    if ($action === 'list_and_stats') {
        // Thống kê
        $stats = [
            'total' => 0, 'instock' => 0, 'outstock' => 0, 'types' => 0
        ];
        
        $stats['types'] = $conn->query("SELECT COUNT(*) FROM loai_vat_tu")->fetchColumn();
        
        $sqlList = "
            SELECT v.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, v.quy_cach, v.ma_loai_vt,
                   l.ten_loai_vt, IFNULL(t.tong_ton, 0) as tong_ton
            FROM vat_tu v
            JOIN loai_vat_tu l ON v.ma_loai_vt = l.ma_loai_vt
            LEFT JOIN (
                SELECT ma_vat_tu, SUM(so_luong_ton) as tong_ton 
                FROM ton_kho_vat_tu 
                GROUP BY ma_vat_tu
            ) t ON v.ma_vat_tu = t.ma_vat_tu
            ORDER BY v.ma_vat_tu ASC
        ";
        $list = $conn->query($sqlList)->fetchAll(PDO::FETCH_ASSOC);

        $types = $conn->query("SELECT * FROM loai_vat_tu ORDER BY ten_loai_vt")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($list as $item) {
            $stats['total']++;
            if (floatval($item['tong_ton']) > 0) $stats['instock']++;
            else $stats['outstock']++;
        }

        echo json_encode(['success' => true, 'data' => $list, 'stats' => $stats, 'types' => $types]);
        exit;
    }

    if ($action === 'detail' && isset($_GET['id'])) {
        $id = $_GET['id'];
        
        // Lấy tồn kho theo kho
        $stmtStock = $conn->prepare("
            SELECT k.ten_kho, t.so_luong_ton, t.ngay_cap_nhat
            FROM ton_kho_vat_tu t JOIN kho k ON t.ma_kho = k.ma_kho
            WHERE t.ma_vat_tu = ? AND t.so_luong_ton > 0
        ");
        $stmtStock->execute([$id]);
        $stocks = $stmtStock->fetchAll(PDO::FETCH_ASSOC);

        // Lấy nhu cầu sản xuất từ lệnh đang chạy
        $stmtDemand = $conn->prepare("
            SELECT lsx.ma_lenh, lsx.trang_thai, sp.ten_sp, ctl.so_luong_can_cap,
                   IFNULL((SELECT SUM(so_luong_thuc_xuat) FROM chi_tiet_phieu_xuat_vat_tu ctx JOIN phieu_xuat_kho px ON ctx.ma_phieu_xuat = px.ma_phieu_xuat WHERE ctx.ma_vat_tu = ? AND px.ma_lenh = lsx.ma_lenh AND px.trang_thai = 'Đã duyệt'), 0) as da_cap
            FROM chi_tiet_lenh_san_xuat ctl
            JOIN lenh_san_xuat lsx ON ctl.ma_lenh = lsx.ma_lenh
            JOIN bom ON lsx.ma_bom = bom.ma_bom
            JOIN san_pham sp ON bom.ma_sp = sp.ma_sp
            WHERE ctl.ma_vat_tu = ? AND lsx.trang_thai IN ('Chờ thực hiện', 'Đang thực hiện', 'Cho thuc hien', 'Dang thuc hien')
        ");
        $stmtDemand->execute([$id, $id]);
        $demands = $stmtDemand->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'stocks' => $stocks, 'demands' => $demands]);
        exit;
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>