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
    $action = $_GET['action'] ?? '';

    // 1. Lấy dữ liệu cho bộ lọc
    if ($action === 'filters') {
        $sp = $conn->query("SELECT ma_sp, ten_sp FROM san_pham")->fetchAll(PDO::FETCH_ASSOC);
        $vt = $conn->query("SELECT ma_vat_tu, ten_vat_tu FROM vat_tu")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'sp' => $sp, 'vt' => $vt]);
        exit;
    }

    // 2. Xử lý lấy báo cáo
    $type = $_GET['type'] ?? 'req';
    $start_date = !empty($_GET['start_date']) ? $_GET['start_date'] . ' 00:00:00' : '2000-01-01 00:00:00';
    $end_date = !empty($_GET['end_date']) ? $_GET['end_date'] . ' 23:59:59' : '2099-12-31 23:59:59';
    $ma_sp = $_GET['ma_sp'] ?? '';
    $ma_vt = $_GET['ma_vt'] ?? '';

    $data = []; $chart = [];

    if ($type === 'req') {
        $sql = "SELECT ma_yeu_cau, ngay_yeu_cau, ngay_can_hoan_thanh, trang_thai, muc_dich FROM phieu_yeu_cau_san_xuat WHERE ngay_yeu_cau BETWEEN ? AND ?";
        $stmt = $conn->prepare($sql); $stmt->execute([$start_date, $end_date]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $chart = $conn->prepare("SELECT trang_thai, COUNT(*) as so_luong FROM phieu_yeu_cau_san_xuat WHERE ngay_yeu_cau BETWEEN ? AND ? GROUP BY trang_thai");
        $chart->execute([$start_date, $end_date]);
        $chart = $chart->fetchAll(PDO::FETCH_ASSOC);
    } 
    elseif ($type === 'plan') {
        $sql = "SELECT kh.ma_ke_hoach, kh.ngay_lap, kh.thoi_gian_du_kien, kh.trang_thai, ct.ma_sp, sp.ten_sp, ct.so_luong_du_kien 
                FROM ke_hoach_san_xuat kh
                JOIN chi_tiet_ke_hoach_san_xuat ct ON kh.ma_ke_hoach = ct.ma_ke_hoach
                JOIN san_pham sp ON ct.ma_sp = sp.ma_sp
                WHERE kh.ngay_lap BETWEEN ? AND ?";
        $params = [$start_date, $end_date];
        if ($ma_sp) { $sql .= " AND ct.ma_sp = ?"; $params[] = $ma_sp; }
        $stmt = $conn->prepare($sql); $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $chartSql = "SELECT kh.trang_thai, COUNT(DISTINCT kh.ma_ke_hoach) as so_luong FROM ke_hoach_san_xuat kh JOIN chi_tiet_ke_hoach_san_xuat ct ON kh.ma_ke_hoach = ct.ma_ke_hoach WHERE kh.ngay_lap BETWEEN ? AND ?";
        $chartParams = [$start_date, $end_date];
        if ($ma_sp) { $chartSql .= " AND ct.ma_sp = ?"; $chartParams[] = $ma_sp; }
        $chartSql .= " GROUP BY kh.trang_thai";
        $stmtC = $conn->prepare($chartSql); $stmtC->execute($chartParams);
        $chart = $stmtC->fetchAll(PDO::FETCH_ASSOC);
    }
    elseif ($type === 'bom') {
        $sql = "SELECT b.ma_bom, b.version, b.ngay_tao, b.trang_thai, b.ma_sp, sp.ten_sp 
                FROM bom b JOIN san_pham sp ON b.ma_sp = sp.ma_sp WHERE b.ngay_tao BETWEEN ? AND ?";
        $params = [$start_date, $end_date];
        if ($ma_sp) { $sql .= " AND b.ma_sp = ?"; $params[] = $ma_sp; }
        $stmt = $conn->prepare($sql); $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $chartSql = "SELECT b.trang_thai, COUNT(*) as so_luong FROM bom b WHERE b.ngay_tao BETWEEN ? AND ?";
        if ($ma_sp) { $chartSql .= " AND b.ma_sp = ?"; }
        $chartSql .= " GROUP BY b.trang_thai";
        $stmtC = $conn->prepare($chartSql); $stmtC->execute($params);
        $chart = $stmtC->fetchAll(PDO::FETCH_ASSOC);
    }
    elseif ($type === 'demand') {
        $sql = "SELECT kh.ma_ke_hoach, cb.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, sp.ten_sp, (cb.dinh_luong * ct.so_luong_du_kien) as nhu_cau
                FROM chi_tiet_ke_hoach_san_xuat ct
                JOIN ke_hoach_san_xuat kh ON ct.ma_ke_hoach = kh.ma_ke_hoach
                JOIN chi_tiet_bom cb ON ct.ma_bom = cb.ma_bom
                JOIN vat_tu v ON cb.ma_vat_tu = v.ma_vat_tu
                JOIN san_pham sp ON ct.ma_sp = sp.ma_sp
                WHERE kh.ngay_lap BETWEEN ? AND ? AND kh.trang_thai IN ('Chờ duyệt', 'Đã duyệt', 'Đang thực hiện')";
        $params = [$start_date, $end_date];
        if ($ma_sp) { $sql .= " AND ct.ma_sp = ?"; $params[] = $ma_sp; }
        if ($ma_vt) { $sql .= " AND cb.ma_vat_tu = ?"; $params[] = $ma_vt; }
        $stmt = $conn->prepare($sql); $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    elseif ($type === 'supply') {
        $sql = "SELECT nc.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, nc.tong_nhu_cau, IFNULL(t.tong_ton, 0) as tong_ton
                FROM (
                    SELECT cb.ma_vat_tu, SUM(cb.dinh_luong * ct.so_luong_du_kien) as tong_nhu_cau
                    FROM chi_tiet_ke_hoach_san_xuat ct
                    JOIN ke_hoach_san_xuat kh ON ct.ma_ke_hoach = kh.ma_ke_hoach
                    JOIN chi_tiet_bom cb ON ct.ma_bom = cb.ma_bom
                    WHERE kh.ngay_lap BETWEEN ? AND ? AND kh.trang_thai IN ('Chờ duyệt', 'Đã duyệt', 'Đang thực hiện')";
        $params = [$start_date, $end_date];
        if ($ma_vt) { $sql .= " AND cb.ma_vat_tu = ?"; $params[] = $ma_vt; }
        $sql .= " GROUP BY cb.ma_vat_tu ) nc 
                JOIN vat_tu v ON nc.ma_vat_tu = v.ma_vat_tu
                LEFT JOIN (SELECT ma_vat_tu, SUM(so_luong_ton) as tong_ton FROM ton_kho_vat_tu GROUP BY ma_vat_tu) t ON nc.ma_vat_tu = t.ma_vat_tu";
        
        $stmt = $conn->prepare($sql); $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode(['success' => true, 'data' => $data, 'chart' => $chart]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>