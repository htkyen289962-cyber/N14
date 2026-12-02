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

    $action = $_GET['action'] ?? '';
    
    // Lấy dữ liệu cho các bộ lọc (Dropdowns)
    if ($action === 'filters') {
        $sp = $conn->query("SELECT ma_sp, ten_sp FROM san_pham")->fetchAll(PDO::FETCH_ASSOC);
        $lenh = $conn->query("SELECT ma_lenh FROM lenh_san_xuat ORDER BY ngay_tao DESC")->fetchAll(PDO::FETCH_ASSOC);
        $kho = $conn->query("SELECT ma_kho, ten_kho FROM kho")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'sp' => $sp, 'lenh' => $lenh, 'kho' => $kho]);
        exit;
    }

    // Lấy số liệu báo cáo
    $type = $_GET['type'] ?? 'overview';
    $start_date = !empty($_GET['start_date']) ? $_GET['start_date'] . ' 00:00:00' : '2000-01-01 00:00:00';
    $end_date = !empty($_GET['end_date']) ? $_GET['end_date'] . ' 23:59:59' : '2099-12-31 23:59:59';
    $ma_sp = $_GET['ma_sp'] ?? '';
    $ma_lenh = $_GET['ma_lenh'] ?? '';
    $ma_kho = $_GET['ma_kho'] ?? '';

    $data = [];
    
    if ($type === 'overview') {
        $sql = "SELECT 
                    COUNT(ma_lenh) as tong_lenh,
                    SUM(CASE WHEN trang_thai = 'Hoàn thành' THEN 1 ELSE 0 END) as hoan_thanh,
                    SUM(CASE WHEN trang_thai = 'Đang thực hiện' THEN 1 ELSE 0 END) as dang_thuc_hien,
                    SUM(CASE WHEN trang_thai = 'Chờ thực hiện' THEN 1 ELSE 0 END) as cho_thuc_hien,
                    SUM(CASE WHEN trang_thai IN ('Tạm dừng', 'Tam dung') THEN 1 ELSE 0 END) as tam_dung,
                    SUM(CASE WHEN han_hoan_thanh < CURDATE() AND trang_thai NOT IN ('Hoàn thành', 'Hủy') THEN 1 ELSE 0 END) as qua_han,
                    (SELECT COALESCE(SUM(so_luong_dat), 0) FROM tien_do_san_xuat t
                     JOIN lenh_san_xuat l ON l.ma_lenh = t.ma_lenh
                     WHERE l.ngay_tao BETWEEN ? AND ?) as tong_dat,
                    (SELECT COALESCE(SUM(so_luong_phe_pham), 0) FROM tien_do_san_xuat t
                     JOIN lenh_san_xuat l ON l.ma_lenh = t.ma_lenh
                     WHERE l.ngay_tao BETWEEN ? AND ?) as tong_phe_pham,
                    (SELECT COALESCE(SUM(so_luong_hao_hut), 0) FROM tien_do_san_xuat t
                     JOIN lenh_san_xuat l ON l.ma_lenh = t.ma_lenh
                     WHERE l.ngay_tao BETWEEN ? AND ?) as tong_hao_hut
                FROM lenh_san_xuat 
                WHERE ngay_tao BETWEEN ? AND ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$start_date, $end_date, $start_date, $end_date, $start_date, $end_date, $start_date, $end_date]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
    } 
    elseif ($type === 'progress') {
        $sql = "SELECT l.ma_lenh, sp.ten_sp, l.so_luong_xuat as chi_tieu,
                       IFNULL(SUM(t.so_luong_dat), 0) as dat,
                       IFNULL(SUM(t.so_luong_phe_pham), 0) as loi,
                       IFNULL(SUM(t.so_luong_hao_hut), 0) as hao_hut
                FROM lenh_san_xuat l
                JOIN bom b ON l.ma_bom = b.ma_bom
                JOIN san_pham sp ON b.ma_sp = sp.ma_sp
                LEFT JOIN tien_do_san_xuat t ON l.ma_lenh = t.ma_lenh
                WHERE l.ngay_tao BETWEEN ? AND ?";
        $params = [$start_date, $end_date];
        if ($ma_lenh) { $sql .= " AND l.ma_lenh = ?"; $params[] = $ma_lenh; }
        if ($ma_sp) { $sql .= " AND sp.ma_sp = ?"; $params[] = $ma_sp; }
        $sql .= " GROUP BY l.ma_lenh ORDER BY l.ngay_tao DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    elseif ($type === 'plan_actual') {
        $sql = "
            SELECT kh.ma_ke_hoach, kh.ma_yeu_cau, kh.thoi_gian_du_kien,
                   plan_totals.so_luong_ke_hoach,
                   COALESCE(order_totals.so_luong_dat, 0) AS so_luong_dat,
                   COALESCE(order_totals.so_luong_phe_pham, 0) AS so_luong_phe_pham,
                   COALESCE(order_totals.so_luong_hao_hut, 0) AS so_luong_hao_hut,
                   COALESCE(order_totals.so_lenh, 0) AS so_lenh,
                   COALESCE(order_totals.so_lenh_hoan_thanh, 0) AS so_lenh_hoan_thanh,
                   order_totals.hoan_thanh_luc,
                   CASE
                     WHEN COALESCE(order_totals.so_lenh, 0) = 0 THEN 'Chưa tạo lệnh'
                     WHEN order_totals.so_luong_dat >= plan_totals.so_luong_ke_hoach
                       AND order_totals.so_lenh_hoan_thanh = order_totals.so_lenh
                       AND (kh.thoi_gian_du_kien IS NULL OR DATE(order_totals.hoan_thanh_luc) <= kh.thoi_gian_du_kien)
                       THEN 'Đạt đúng hạn'
                     WHEN order_totals.so_luong_dat >= plan_totals.so_luong_ke_hoach
                       AND order_totals.so_lenh_hoan_thanh = order_totals.so_lenh THEN 'Hoàn thành trễ'
                     WHEN kh.thoi_gian_du_kien >= CURDATE() THEN 'Đang trong hạn'
                     ELSE 'Chậm tiến độ'
                   END AS danh_gia
            FROM ke_hoach_san_xuat kh
            JOIN (
                SELECT ma_ke_hoach, SUM(so_luong_du_kien) AS so_luong_ke_hoach
                FROM chi_tiet_ke_hoach_san_xuat GROUP BY ma_ke_hoach
            ) plan_totals ON plan_totals.ma_ke_hoach = kh.ma_ke_hoach
            LEFT JOIN (
                SELECT lsx.ma_ke_hoach,
                       SUM(COALESCE(progress.so_luong_dat, 0)) AS so_luong_dat,
                       SUM(COALESCE(progress.so_luong_phe_pham, 0)) AS so_luong_phe_pham,
                       SUM(COALESCE(progress.so_luong_hao_hut, 0)) AS so_luong_hao_hut,
                       COUNT(*) AS so_lenh,
                       SUM(CASE WHEN lsx.trang_thai IN ('Hoàn thành', 'Hoan thanh') THEN 1 ELSE 0 END) AS so_lenh_hoan_thanh,
                       MAX(COALESCE(lsx.hoan_thanh_luc, progress.lan_ghi_nhan_cuoi)) AS hoan_thanh_luc
                FROM lenh_san_xuat lsx
                LEFT JOIN (
                    SELECT ma_lenh, SUM(so_luong_dat) AS so_luong_dat,
                           SUM(so_luong_phe_pham) AS so_luong_phe_pham,
                           SUM(so_luong_hao_hut) AS so_luong_hao_hut,
                           MAX(thoi_gian_ghi_nhan) AS lan_ghi_nhan_cuoi
                    FROM tien_do_san_xuat GROUP BY ma_lenh
                ) progress ON progress.ma_lenh = lsx.ma_lenh
                WHERE lsx.ma_ke_hoach IS NOT NULL
                  AND lsx.trang_thai NOT IN ('Hủy', 'Huy', 'Từ chối', 'Tu choi')
                GROUP BY lsx.ma_ke_hoach
            ) order_totals ON order_totals.ma_ke_hoach = kh.ma_ke_hoach
            WHERE kh.ngay_lap BETWEEN ? AND ?
            ORDER BY kh.ngay_lap DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$start_date, $end_date]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    elseif ($type === 'material') {
        $sql = "SELECT px.ma_lenh, v.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, SUM(ctx.so_luong_thuc_xuat) as tong_xuat
                FROM phieu_xuat_kho px
                JOIN chi_tiet_phieu_xuat_vat_tu ctx ON px.ma_phieu_xuat = ctx.ma_phieu_xuat
                JOIN vat_tu v ON ctx.ma_vat_tu = v.ma_vat_tu
                WHERE px.trang_thai = 'Đã duyệt' AND px.loai_xuat = 'Xuat san xuat' 
                AND px.ngay_lap BETWEEN ? AND ?";
        $params = [$start_date, $end_date];
        if ($ma_lenh) { $sql .= " AND px.ma_lenh = ?"; $params[] = $ma_lenh; }
        $sql .= " GROUP BY px.ma_lenh, v.ma_vat_tu ORDER BY px.ma_lenh, v.ma_vat_tu";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    elseif ($type === 'import') {
        $sql = "SELECT k.ten_kho, sp.ma_sp, sp.ten_sp, sp.don_vi_tinh, SUM(ctn.so_luong_thuc_xuat) as tong_nhap
                FROM phieu_nhap_kho pn
                JOIN chi_tiet_phieu_nhap_san_pham ctn ON pn.ma_phieu_nhap = ctn.ma_phieu_nhap
                JOIN san_pham sp ON ctn.ma_sp = sp.ma_sp
                JOIN kho k ON pn.ma_kho = k.ma_kho
                WHERE pn.trang_thai = 'Đã duyệt' AND pn.loai_nhap = 'Nhap thanh pham'
                AND pn.ngay_lap BETWEEN ? AND ?";
        $params = [$start_date, $end_date];
        if ($ma_sp) { $sql .= " AND sp.ma_sp = ?"; $params[] = $ma_sp; }
        if ($ma_kho) { $sql .= " AND k.ma_kho = ?"; $params[] = $ma_kho; }
        $sql .= " GROUP BY k.ma_kho, sp.ma_sp ORDER BY tong_nhap DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    elseif ($type === 'inventory') {
        // Gom tồn kho vật tư và thành phẩm
        $sqlVT = "SELECT k.ten_kho, 'Vật tư' as phan_loai, v.ma_vat_tu as ma, v.ten_vat_tu as ten, v.don_vi_tinh as dvt, t.so_luong_ton
                  FROM ton_kho_vat_tu t JOIN vat_tu v ON t.ma_vat_tu = v.ma_vat_tu JOIN kho k ON t.ma_kho = k.ma_kho";
        $sqlSP = "SELECT k.ten_kho, 'Thành phẩm' as phan_loai, sp.ma_sp as ma, sp.ten_sp as ten, sp.don_vi_tinh as dvt, t.so_luong_ton
                  FROM ton_kho_san_pham t JOIN san_pham sp ON t.ma_sp = sp.ma_sp JOIN kho k ON t.ma_kho = k.ma_kho";
        
        $sql = "SELECT * FROM ($sqlVT UNION ALL $sqlSP) AS tk WHERE 1=1";
        $params = [];
        if ($ma_kho) { $sql .= " AND ten_kho = (SELECT ten_kho FROM kho WHERE ma_kho = ?)"; $params[] = $ma_kho; }
        $sql .= " ORDER BY so_luong_ton ASC"; // Tồn thấp lên đầu
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>