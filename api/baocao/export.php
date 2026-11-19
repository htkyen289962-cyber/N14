<?php
session_start();
if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    die('Không có quyền truy cập');
}

require_once '../../config/database.php';

$type = $_GET['type'] ?? 'overview';
$start_date = !empty($_GET['start_date']) ? $_GET['start_date'] . ' 00:00:00' : '2000-01-01 00:00:00';
$end_date = !empty($_GET['end_date']) ? $_GET['end_date'] . ' 23:59:59' : '2099-12-31 23:59:59';
$ma_sp = $_GET['ma_sp'] ?? '';
$ma_lenh = $_GET['ma_lenh'] ?? '';
$ma_kho = $_GET['ma_kho'] ?? '';

$data = [];

try {
    // 1. Lấy dữ liệu theo bộ lọc
    if ($type === 'overview') {
        $sql = "SELECT 
                    COUNT(ma_lenh) as tong_lenh,
                    SUM(CASE WHEN trang_thai = 'Hoàn thành' THEN 1 ELSE 0 END) as hoan_thanh,
                    SUM(CASE WHEN trang_thai = 'Đang thực hiện' THEN 1 ELSE 0 END) as dang_thuc_hien,
                    SUM(CASE WHEN trang_thai = 'Chờ thực hiện' THEN 1 ELSE 0 END) as cho_thuc_hien,
                    SUM(CASE WHEN han_hoan_thanh < CURDATE() AND trang_thai NOT IN ('Hoàn thành', 'Hủy') THEN 1 ELSE 0 END) as qua_han
                FROM lenh_san_xuat 
                WHERE ngay_tao BETWEEN ? AND ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$start_date, $end_date]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
    } 
    elseif ($type === 'progress') {
        $sql = "SELECT l.ma_lenh, sp.ten_sp, l.so_luong_xuat as chi_tieu,
                       IFNULL(SUM(t.so_luong_dat), 0) as dat,
                       IFNULL(SUM(t.so_luong_phe_pham), 0) as loi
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
        $sqlVT = "SELECT k.ten_kho, 'Vật tư' as phan_loai, v.ma_vat_tu as ma, v.ten_vat_tu as ten, v.don_vi_tinh as dvt, t.so_luong_ton
                  FROM ton_kho_vat_tu t JOIN vat_tu v ON t.ma_vat_tu = v.ma_vat_tu JOIN kho k ON t.ma_kho = k.ma_kho";
        $sqlSP = "SELECT k.ten_kho, 'Thành phẩm' as phan_loai, sp.ma_sp as ma, sp.ten_sp as ten, sp.don_vi_tinh as dvt, t.so_luong_ton
                  FROM ton_kho_san_pham t JOIN san_pham sp ON t.ma_sp = sp.ma_sp JOIN kho k ON t.ma_kho = k.ma_kho";
        
        $sql = "SELECT * FROM ($sqlVT UNION ALL $sqlSP) AS tk WHERE 1=1";
        $params = [];
        if ($ma_kho) { $sql .= " AND ten_kho = (SELECT ten_kho FROM kho WHERE ma_kho = ?)"; $params[] = $ma_kho; }
        $sql .= " ORDER BY so_luong_ton ASC";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 2. Xuất dữ liệu ra file CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=BaoCao_' . $type . '_' . date('Ymd_His') . '.csv');
    // Thêm BOM để mở bằng MS Excel không bị lỗi font Tiếng Việt
    echo "\xEF\xBB\xBF";
    $output = fopen('php://output', 'w');

    if ($type === 'overview') {
        fputcsv($output, ['Tổng lệnh SX', 'Hoàn thành', 'Đang thực hiện', 'Chờ thực hiện', 'Quá hạn']);
        fputcsv($output, [$data['tong_lenh'], $data['hoan_thanh'], $data['dang_thuc_hien'], $data['cho_thuc_hien'], $data['qua_han']]);
    } elseif ($type === 'progress') {
        fputcsv($output, ['Mã Lệnh', 'Sản phẩm', 'Chỉ tiêu', 'Đã đạt', 'Phế phẩm', 'Tỷ lệ hoàn thành (%)']);
        foreach ($data as $row) {
            $rate = $row['chi_tieu'] > 0 ? round(($row['dat'] / $row['chi_tieu']) * 100, 2) : 0;
            fputcsv($output, [$row['ma_lenh'], $row['ten_sp'], $row['chi_tieu'], $row['dat'], $row['loi'], $rate]);
        }
    } elseif ($type === 'material') {
        fputcsv($output, ['Mã Lệnh', 'Mã Vật Tư', 'Tên Vật Tư', 'ĐVT', 'Tổng số lượng đã xuất']);
        foreach ($data as $row) {
            fputcsv($output, [$row['ma_lenh'], $row['ma_vat_tu'], $row['ten_vat_tu'], $row['don_vi_tinh'], $row['tong_xuat']]);
        }
    } elseif ($type === 'import') {
        fputcsv($output, ['Kho Nhập', 'Mã SP', 'Tên Sản Phẩm', 'ĐVT', 'Tổng số lượng nhập']);
        foreach ($data as $row) {
            fputcsv($output, [$row['ten_kho'], $row['ma_sp'], $row['ten_sp'], $row['don_vi_tinh'], $row['tong_nhap']]);
        }
    } elseif ($type === 'inventory') {
        fputcsv($output, ['Kho', 'Phân loại', 'Mã hàng', 'Tên hàng', 'ĐVT', 'Số lượng tồn kho', 'Đánh giá']);
        foreach ($data as $row) {
            $ton = floatval($row['so_luong_ton']);
            $danhGia = $ton == 0 ? 'Hết hàng' : ($ton < 50 ? 'Thấp' : 'Bình thường');
            fputcsv($output, [$row['ten_kho'], $row['phan_loai'], $row['ma'], $row['ten'], $row['dvt'], $ton, $danhGia]);
        }
    }
    fclose($output);

} catch (PDOException $e) {
    die("Lỗi truy vấn dữ liệu: " . $e->getMessage());
}
?>