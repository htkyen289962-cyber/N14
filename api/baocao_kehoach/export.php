<?php
session_start();
if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'kehoach') { die('Không có quyền truy cập'); }

require_once '../../config/database.php';

$type = $_GET['type'] ?? 'req';
$start_date = !empty($_GET['start_date']) ? $_GET['start_date'] . ' 00:00:00' : '2000-01-01 00:00:00';
$end_date = !empty($_GET['end_date']) ? $_GET['end_date'] . ' 23:59:59' : '2099-12-31 23:59:59';
$ma_sp = $_GET['ma_sp'] ?? '';
$ma_vt = $_GET['ma_vt'] ?? '';

try {
    $sys_host = $db_host ?? $servername ?? '127.0.0.1';
    $sys_db   = $db_name ?? $dbname ?? 'htql_sanxuat';
    $conn = new PDO("mysql:host=$sys_host;dbname=$sys_db;charset=utf8", $db_user ?? 'root', $db_pass ?? '');
    
    $data = [];
    if ($type === 'req') {
        $stmt = $conn->prepare("SELECT ma_yeu_cau, ngay_yeu_cau, ngay_can_hoan_thanh, trang_thai, muc_dich FROM phieu_yeu_cau_san_xuat WHERE ngay_yeu_cau BETWEEN ? AND ?");
        $stmt->execute([$start_date, $end_date]); $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($type === 'plan') {
        $sql = "SELECT kh.ma_ke_hoach, kh.ngay_lap, kh.thoi_gian_du_kien, kh.trang_thai, ct.ma_sp, sp.ten_sp, ct.so_luong_du_kien FROM ke_hoach_san_xuat kh JOIN chi_tiet_ke_hoach_san_xuat ct ON kh.ma_ke_hoach = ct.ma_ke_hoach JOIN san_pham sp ON ct.ma_sp = sp.ma_sp WHERE kh.ngay_lap BETWEEN ? AND ?";
        $params = [$start_date, $end_date]; if($ma_sp){ $sql.=" AND ct.ma_sp=?"; $params[]=$ma_sp; }
        $stmt = $conn->prepare($sql); $stmt->execute($params); $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($type === 'bom') {
        $sql = "SELECT b.ma_bom, sp.ten_sp, b.version, b.ngay_tao, b.trang_thai FROM bom b JOIN san_pham sp ON b.ma_sp = sp.ma_sp WHERE b.ngay_tao BETWEEN ? AND ?";
        $params = [$start_date, $end_date]; if($ma_sp){ $sql.=" AND b.ma_sp=?"; $params[]=$ma_sp; }
        $stmt = $conn->prepare($sql); $stmt->execute($params); $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($type === 'demand') {
        $sql = "SELECT kh.ma_ke_hoach, sp.ten_sp, cb.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, (cb.dinh_luong * ct.so_luong_du_kien) as nhu_cau FROM chi_tiet_ke_hoach_san_xuat ct JOIN ke_hoach_san_xuat kh ON ct.ma_ke_hoach = kh.ma_ke_hoach JOIN chi_tiet_bom cb ON ct.ma_bom = cb.ma_bom JOIN vat_tu v ON cb.ma_vat_tu = v.ma_vat_tu JOIN san_pham sp ON ct.ma_sp = sp.ma_sp WHERE kh.ngay_lap BETWEEN ? AND ? AND kh.trang_thai IN ('Chờ duyệt', 'Đã duyệt', 'Đang thực hiện')";
        $params = [$start_date, $end_date]; if($ma_sp){ $sql.=" AND ct.ma_sp=?"; $params[]=$ma_sp; } if($ma_vt){ $sql.=" AND cb.ma_vat_tu=?"; $params[]=$ma_vt; }
        $stmt = $conn->prepare($sql); $stmt->execute($params); $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($type === 'supply') {
        $sql = "SELECT nc.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, nc.tong_nhu_cau, IFNULL(t.tong_ton, 0) as tong_ton FROM (SELECT cb.ma_vat_tu, SUM(cb.dinh_luong * ct.so_luong_du_kien) as tong_nhu_cau FROM chi_tiet_ke_hoach_san_xuat ct JOIN ke_hoach_san_xuat kh ON ct.ma_ke_hoach = kh.ma_ke_hoach JOIN chi_tiet_bom cb ON ct.ma_bom = cb.ma_bom WHERE kh.ngay_lap BETWEEN ? AND ? AND kh.trang_thai IN ('Chờ duyệt', 'Đã duyệt', 'Đang thực hiện') ";
        $params = [$start_date, $end_date]; if($ma_vt){ $sql.=" AND cb.ma_vat_tu=?"; $params[]=$ma_vt; }
        $sql .= " GROUP BY cb.ma_vat_tu) nc JOIN vat_tu v ON nc.ma_vat_tu = v.ma_vat_tu LEFT JOIN (SELECT ma_vat_tu, SUM(so_luong_ton) as tong_ton FROM ton_kho_vat_tu GROUP BY ma_vat_tu) t ON nc.ma_vat_tu = t.ma_vat_tu";
        $stmt = $conn->prepare($sql); $stmt->execute($params); $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=BaoCao_KeHoach_' . date('Ymd_His') . '.csv');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM
    $out = fopen('php://output', 'w');

    if ($type === 'req') {
        fputcsv($out, ['Mã YC', 'Ngày YC', 'Hạn HT', 'Trạng thái', 'Mục đích']);
        foreach($data as $r) fputcsv($out, [$r['ma_yeu_cau'], $r['ngay_yeu_cau'], $r['ngay_can_hoan_thanh'], $r['trang_thai'], $r['muc_dich']]);
    } elseif ($type === 'plan') {
        fputcsv($out, ['Mã KH', 'Ngày lập', 'Dự kiến HT', 'Trạng thái', 'Mã SP', 'Tên SP', 'Số lượng']);
        foreach($data as $r) fputcsv($out, [$r['ma_ke_hoach'], $r['ngay_lap'], $r['thoi_gian_du_kien'], $r['trang_thai'], $r['ma_sp'], $r['ten_sp'], $r['so_luong_du_kien']]);
    } elseif ($type === 'bom') {
        fputcsv($out, ['Mã BOM', 'Sản phẩm', 'Phiên bản', 'Ngày tạo', 'Trạng thái']);
        foreach($data as $r) fputcsv($out, [$r['ma_bom'], $r['ten_sp'], $r['version'], $r['ngay_tao'], $r['trang_thai']]);
    } elseif ($type === 'demand') {
        fputcsv($out, ['Mã KH', 'Sản phẩm', 'Mã VT', 'Tên VT', 'ĐVT', 'Nhu cầu']);
        foreach($data as $r) fputcsv($out, [$r['ma_ke_hoach'], $r['ten_sp'], $r['ma_vat_tu'], $r['ten_vat_tu'], $r['don_vi_tinh'], $r['nhu_cau']]);
    } elseif ($type === 'supply') {
        fputcsv($out, ['Mã VT', 'Tên VT', 'ĐVT', 'Tổng nhu cầu', 'Tồn kho hiện tại', 'Đánh giá']);
        foreach($data as $r) {
            $diff = floatval($r['tong_ton']) - floatval($r['tong_nhu_cau']);
            $dg = $diff >= 0 ? "Đủ" : "Thiếu " . abs($diff);
            fputcsv($out, [$r['ma_vat_tu'], $r['ten_vat_tu'], $r['don_vi_tinh'], $r['tong_nhu_cau'], $r['tong_ton'], $dg]);
        }
    }
    fclose($out);
} catch (Exception $e) { die("Lỗi: " . $e->getMessage()); }
?>