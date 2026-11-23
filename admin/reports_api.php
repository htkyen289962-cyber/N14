<?php
require_once '../config/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function reports_respond($statusCode, $payload)
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

if (empty($_SESSION['user_id'])) {
    reports_respond(401, ['error' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.']);
}

require_once '../config/database.php';

try {
    $accessStmt = $conn->prepare(
        'SELECT nd.trang_thai, nd.ma_vai_tro
         FROM nguoi_dung nd
         WHERE nd.ma_nguoi_dung = :user_id'
    );
    $accessStmt->execute([':user_id' => (string) $_SESSION['user_id']]);
    $access = $accessStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Admin reports authorization error: ' . $exception->getMessage());
    reports_respond(500, ['error' => 'Không thể xác thực quyền quản trị.']);
}

$status = strtoupper(str_replace([' ', '_'], '', (string) ($access['trang_thai'] ?? '')));
if (!$access || strtoupper((string) $access['ma_vai_tro']) !== 'VT01'
    || !in_array($status, ['ACTIVE', 'HOATDONG', 'HOẠTĐỘNG', 'ĐANGHOẠTĐỘNG'], true)) {
    reports_respond(403, ['error' => 'Báo cáo này chỉ dành cho quản trị viên đang hoạt động.']);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    reports_respond(405, ['error' => 'Phương thức không được hỗ trợ.']);
}

try {
    $selectedMonth = isset($_GET['month']) && is_string($_GET['month']) ? $_GET['month'] : '';
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $selectedMonth)) {
        $monthStart = new DateTimeImmutable('first day of this month');
    } else {
        $monthStart = DateTimeImmutable::createFromFormat('!Y-m-d', $selectedMonth . '-01');
        if (!$monthStart) {
            $monthStart = new DateTimeImmutable('first day of this month');
        }
    }
    $start = $monthStart->modify('-5 months');
    $end = $monthStart->modify('+1 month');
    $months = [];

    for ($index = 0; $index < 6; $index++) {
        $month = $start->modify('+' . $index . ' months');
        $months[$month->format('Y-m')] = [
            'label' => $month->format('m/Y'),
            'planned_units' => 0.0,
            'good_units' => 0.0,
            'scrap_units' => 0.0,
        ];
    }

    $ordersStmt = $conn->prepare(
        "SELECT DATE_FORMAT(COALESCE(lsx.ngay_bat_dau, DATE(lsx.ngay_tao)), '%Y-%m') AS month_key,
                COALESCE(SUM(lsx.so_luong_xuat), 0) AS planned_units
         FROM lenh_san_xuat lsx
         WHERE COALESCE(lsx.ngay_bat_dau, DATE(lsx.ngay_tao)) >= :start_date
           AND COALESCE(lsx.ngay_bat_dau, DATE(lsx.ngay_tao)) < :end_date
         GROUP BY DATE_FORMAT(COALESCE(lsx.ngay_bat_dau, DATE(lsx.ngay_tao)), '%Y-%m')"
    );
    $ordersStmt->execute([
        ':start_date' => $start->format('Y-m-d'),
        ':end_date' => $end->format('Y-m-d'),
    ]);
    foreach ($ordersStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (isset($months[$row['month_key']])) {
            $months[$row['month_key']]['planned_units'] = (float) $row['planned_units'];
        }
    }

    $productionStmt = $conn->prepare(
        "SELECT DATE_FORMAT(thoi_gian_ghi_nhan, '%Y-%m') AS month_key,
                COALESCE(SUM(so_luong_dat), 0) AS good_units,
                COALESCE(SUM(so_luong_phe_pham), 0) AS scrap_units
         FROM tien_do_san_xuat
         WHERE thoi_gian_ghi_nhan >= :start_date
           AND thoi_gian_ghi_nhan < :end_date
         GROUP BY DATE_FORMAT(thoi_gian_ghi_nhan, '%Y-%m')"
    );
    $productionStmt->execute([
        ':start_date' => $start->format('Y-m-d'),
        ':end_date' => $end->format('Y-m-d'),
    ]);

    foreach ($productionStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (isset($months[$row['month_key']])) {
            $months[$row['month_key']]['good_units'] = (float) $row['good_units'];
            $months[$row['month_key']]['scrap_units'] = (float) $row['scrap_units'];
        }
    }

    $currentMonth = $months[$monthStart->format('Y-m')];
    $currentTotal = $currentMonth['good_units'] + $currentMonth['scrap_units'];
    $currentProgress = $currentMonth['planned_units'] > 0
        ? round(($currentTotal / $currentMonth['planned_units']) * 100, 1)
        : null;
    $goodTotal = 0.0;
    $scrapTotal = 0.0;
    foreach ($months as $month) {
        $goodTotal += $month['good_units'];
        $scrapTotal += $month['scrap_units'];
    }

    $orderStatusStmt = $conn->prepare(
        "SELECT lsx.trang_thai, COUNT(*) AS order_count
         FROM lenh_san_xuat lsx
         WHERE COALESCE(lsx.ngay_bat_dau, DATE(lsx.ngay_tao)) >= :start_date
           AND COALESCE(lsx.ngay_bat_dau, DATE(lsx.ngay_tao)) < :end_date
         GROUP BY lsx.trang_thai
         ORDER BY lsx.trang_thai"
    );
    $orderStatusStmt->execute([
        ':start_date' => $monthStart->format('Y-m-d'),
        ':end_date' => $end->format('Y-m-d'),
    ]);
    $orderStatus = $orderStatusStmt->fetchAll(PDO::FETCH_ASSOC);

    $workerPerformanceStmt = $conn->prepare(
        "SELECT nd.ma_nguoi_dung, nd.ho_ten,
                COALESCE(SUM(td.so_luong_dat), 0) AS good_units,
                COALESCE(SUM(td.so_luong_phe_pham), 0) AS scrap_units,
                COUNT(DISTINCT td.ma_lenh) AS order_count
         FROM tien_do_san_xuat td
         INNER JOIN nguoi_dung nd ON nd.ma_nguoi_dung = td.ma_nguoi_dung
         WHERE td.thoi_gian_ghi_nhan >= :start_date
           AND td.thoi_gian_ghi_nhan < :end_date
         GROUP BY nd.ma_nguoi_dung, nd.ho_ten
         ORDER BY good_units DESC, nd.ho_ten
         LIMIT 8"
    );
    $workerPerformanceStmt->execute([
        ':start_date' => $monthStart->format('Y-m-d'),
        ':end_date' => $end->format('Y-m-d'),
    ]);
    $workerPerformance = $workerPerformanceStmt->fetchAll(PDO::FETCH_ASSOC);

    reports_respond(200, [
        'months' => array_values($months),
        'selected_month' => $monthStart->format('Y-m'),
        'current_month' => [
            'label' => $monthStart->format('m/Y'),
            'good_units' => $currentMonth['good_units'],
            'scrap_units' => $currentMonth['scrap_units'],
            'planned_units' => $currentMonth['planned_units'],
            'total_units' => $currentTotal,
            'progress_percent' => $currentProgress,
            'defect_rate' => $currentTotal > 0
                ? round(($currentMonth['scrap_units'] / $currentTotal) * 100, 2)
                : null,
        ],
        'six_month_totals' => [
            'good_units' => $goodTotal,
            'scrap_units' => $scrapTotal,
        ],
        'order_status' => $orderStatus,
        'worker_performance' => $workerPerformance,
    ]);
} catch (PDOException $exception) {
    error_log('Admin production report error: ' . $exception->getMessage());
    reports_respond(500, ['error' => 'Không thể tải dữ liệu báo cáo sản xuất. Hãy kiểm tra nhật ký PHP.']);
}
