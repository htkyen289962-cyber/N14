<?php
require_once 'require_admin.php';
require_once '../includes/activity_log.php';

function export_date_is_valid($value)
{
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}

function export_csv_text($value)
{
    $text = (string) $value;
    if (preg_match('/^\s*[=+\-@]/', $text)) {
        return "'" . $text;
    }
    return $text;
}

$start = isset($_GET['start']) && is_string($_GET['start']) ? trim($_GET['start']) : '';
$end = isset($_GET['end']) && is_string($_GET['end']) ? trim($_GET['end']) : '';
if (!export_date_is_valid($start) || !export_date_is_valid($end) || $start > $end) {
    http_response_code(422);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Khoảng ngày xuất báo cáo không hợp lệ.');
}

try {
    $exportStmt = $conn->prepare(
        'SELECT td.thoi_gian_ghi_nhan, td.ma_lenh, sp.ten_sp,
                nd.ho_ten, td.ca_lam_viec, td.so_luong_dat,
                td.so_luong_phe_pham, td.ghi_chu
         FROM tien_do_san_xuat td
         LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = td.ma_nguoi_dung
         LEFT JOIN lenh_san_xuat lsx ON lsx.ma_lenh = td.ma_lenh
         LEFT JOIN bom ON bom.ma_bom = lsx.ma_bom
         LEFT JOIN san_pham sp ON sp.ma_sp = bom.ma_sp
         WHERE td.thoi_gian_ghi_nhan >= :start_date
           AND td.thoi_gian_ghi_nhan < DATE_ADD(:end_date, INTERVAL 1 DAY)
         ORDER BY td.thoi_gian_ghi_nhan, td.ma_lenh, nd.ho_ten'
    );
    $exportStmt->execute([':start_date' => $start, ':end_date' => $end]);
    $rows = $exportStmt->fetchAll(PDO::FETCH_ASSOC);

    record_role_activity(
        $conn,
        (string) $_SESSION['user_id'],
        (string) $adminAccess['ma_vai_tro'],
        'EXPORT',
        'production_report',
        $start . ' - ' . $end,
        'Xuất báo cáo sản lượng và chất lượng.'
    );

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="bao_cao_san_xuat_' . $start . '_' . $end . '.csv"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo "\xEF\xBB\xBF";
    $output = fopen('php://output', 'w');
    if ($output === false) {
        throw new RuntimeException('Không thể tạo nội dung báo cáo.');
    }
    fputcsv($output, ['Thời gian', 'Mã lệnh', 'Sản phẩm', 'Nhân viên', 'Ca làm', 'Sản phẩm đạt', 'Phế phẩm', 'Ghi chú'], ',', '"', '');
    foreach ($rows as $row) {
        fputcsv($output, [
            $row['thoi_gian_ghi_nhan'],
            export_csv_text($row['ma_lenh']),
            export_csv_text($row['ten_sp']),
            export_csv_text($row['ho_ten']),
            export_csv_text($row['ca_lam_viec']),
            $row['so_luong_dat'],
            $row['so_luong_phe_pham'],
            export_csv_text($row['ghi_chu']),
        ], ',', '"', '');
    }
    fclose($output);
} catch (PDOException $exception) {
    error_log('Admin production export error: ' . $exception->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Không thể xuất báo cáo sản xuất. Hãy kiểm tra nhật ký PHP.';
}
