<?php
require_once '../config/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function worker_respond($statusCode, $payload)
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

function worker_value($payload, $key)
{
    return isset($payload[$key]) && is_string($payload[$key]) ? trim($payload[$key]) : '';
}

function worker_format_quantity($value)
{
    $formatted = rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
    return str_replace('.', ',', $formatted);
}

if (empty($_SESSION['user_id'])) {
    worker_respond(401, ['error' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.']);
}

require_once '../config/database.php';
require_once '../includes/activity_log.php';

try {
    $profileStmt = $conn->prepare(
        'SELECT ma_nguoi_dung, ho_ten, ma_vai_tro, trang_thai
         FROM nguoi_dung WHERE ma_nguoi_dung = :user_id'
    );
    $profileStmt->execute([':user_id' => (string) $_SESSION['user_id']]);
    $profile = $profileStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Worker API authorization error: ' . $exception->getMessage());
    worker_respond(500, ['error' => 'Không thể xác thực tài khoản hiện tại.']);
}

$status = strtoupper(str_replace([' ', '_'], '', (string) ($profile['trang_thai'] ?? '')));
if (!$profile || $profile['ma_vai_tro'] !== 'VT04'
    || !in_array($status, ['ACTIVE', 'HOATDONG', 'HOẠTĐỘNG', 'ĐANGHOẠTĐỘNG'], true)) {
    worker_respond(403, ['error' => 'Chức năng này chỉ dành cho nhân viên sản xuất đang hoạt động.']);
}

if (empty($_SESSION['worker_csrf_token'])) {
    $_SESSION['worker_csrf_token'] = bin2hex(random_bytes(32));
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        worker_respond(400, ['error' => 'Dữ liệu gửi lên không hợp lệ.']);
    }

    $csrfToken = worker_value($payload, 'csrf_token');
    if (!hash_equals($_SESSION['worker_csrf_token'], $csrfToken)) {
        worker_respond(403, ['error' => 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.']);
    }

    $action = worker_value($payload, 'action');
    $userId = (string) $profile['ma_nguoi_dung'];

    try {
        if ($action === 'accept_order') {
            $orderId = worker_value($payload, 'order_id');
            if ($orderId === '') {
                worker_respond(422, ['error' => 'Mã lệnh sản xuất không hợp lệ.']);
            }

            $conn->beginTransaction();

            // 1. Kiểm tra lệnh sản xuất có đang ở trạng thái hợp lệ không
            $orderStmt = $conn->prepare(
                "SELECT LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', ''))
                 FROM lenh_san_xuat
                 WHERE ma_lenh = :order_id FOR UPDATE"
            );
            $orderStmt->execute([':order_id' => $orderId]);
            $orderStatus = (string) $orderStmt->fetchColumn();
            if (!in_array($orderStatus, ['chothuchien', 'chờthựchiện', 'dangthuchien', 'đangthựchiện', 'inprogress'], true)) {
                $conn->rollBack();
                worker_respond(409, ['error' => 'Lệnh không còn ở trạng thái có thể nhận.']);
            }

            // 2. Kiểm tra Admin đã phân công lệnh này cho chính công nhân đang đăng nhập chưa
            $assignStmt = $conn->prepare(
                "SELECT ma_tiep_nhan, UPPER(COALESCE(trang_thai, '')) AS assign_status
                 FROM tiep_nhan_lenh_san_xuat
                 WHERE ma_lenh = :order_id AND ma_nguoi_dung = :user_id
                 FOR UPDATE"
            );
            $assignStmt->execute([':order_id' => $orderId, ':user_id' => $userId]);
            $assignment = $assignStmt->fetch(PDO::FETCH_ASSOC);

            if (!$assignment) {
                $conn->rollBack();
                worker_respond(403, ['error' => 'Bạn chưa được Admin phân công thực hiện lệnh sản xuất này.']);
            }

            if (in_array($assignment['assign_status'], ['ACCEPTED', 'DONE'], true)) {
                $conn->rollBack();
                worker_respond(409, ['error' => 'Bạn đã nhận lệnh sản xuất này trước đó.']);
            }

            // 3. Cập nhật bản ghi phân công sang ACCEPTED & ghi nhận thời điểm nhận lệnh
            $acceptStmt = $conn->prepare(
                "UPDATE tiep_nhan_lenh_san_xuat
                 SET trang_thai = 'ACCEPTED', nhan_luc = CURRENT_TIMESTAMP
                 WHERE ma_tiep_nhan = :assign_id"
            );
            $acceptStmt->execute([':assign_id' => $assignment['ma_tiep_nhan']]);

            // 4. Chuyển trạng thái lệnh sang Đang thực hiện nếu đang Chờ thực hiện
            if (in_array($orderStatus, ['chothuchien', 'chờthựchiện'], true)) {
                $statusStmt = $conn->prepare(
                    "UPDATE lenh_san_xuat SET trang_thai = 'Đang thực hiện'
                     WHERE ma_lenh = :order_id"
                );
                $statusStmt->execute([':order_id' => $orderId]);
            }

            record_role_activity($conn, $userId, 'VT04', 'ACCEPT', 'order', $orderId, 'Nhận thực hiện lệnh sản xuất được phân công.');
            $conn->commit();
            worker_respond(200, ['message' => 'Đã nhận lệnh ' . $orderId . '.']);
        }

        if ($action === 'save_progress') {
            $orderId = worker_value($payload, 'order_id');
            $shift = worker_value($payload, 'shift');
            $good = $payload['good_units'] ?? null;
            $scrap = $payload['scrap_units'] ?? null;
            $note = worker_value($payload, 'note');
            $allowedShifts = ['Ca sáng', 'Ca chiều', 'Ca đêm'];
            if ($orderId === '' || !in_array($shift, $allowedShifts, true)
                || !is_numeric($good) || !is_numeric($scrap)
                || !preg_match('/^\d+(?:\.\d{1,3})?$/', (string) $good)
                || !preg_match('/^\d+(?:\.\d{1,3})?$/', (string) $scrap)
                || !is_finite((float) $good) || !is_finite((float) $scrap)
                || (float) $good < 0 || (float) $scrap < 0
                || (float) $good + (float) $scrap <= 0
                || (float) $good + (float) $scrap > 1000000
                || (function_exists('mb_strlen') ? mb_strlen($note, 'UTF-8') : strlen($note)) > 500) {
                worker_respond(422, ['error' => 'Sản lượng, ca làm việc hoặc ghi chú chưa hợp lệ.']);
            }

            $conn->beginTransaction();
            $orderStmt = $conn->prepare(
                "SELECT so_luong_xuat,
                        LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', '')) AS normalized_status
                 FROM lenh_san_xuat
                 WHERE ma_lenh = :order_id FOR UPDATE"
            );
            $orderStmt->execute([':order_id' => $orderId]);
            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
            if (!$order || !in_array(
                (string) $order['normalized_status'],
                ['dangthuchien', 'đangthựchiện', 'inprogress'],
                true
            )) {
                $conn->rollBack();
                worker_respond(409, ['error' => 'Lệnh không còn trong trạng thái thực hiện.']);
            }

            $assignmentStmt = $conn->prepare(
                "SELECT ma_tiep_nhan, ca_lam_viec FROM tiep_nhan_lenh_san_xuat
                 WHERE ma_lenh = :order_id AND ma_nguoi_dung = :user_id
                   AND trang_thai = 'ACCEPTED'"
            );
            $assignmentStmt->execute([':order_id' => $orderId, ':user_id' => $userId]);
            $assignment = $assignmentStmt->fetch(PDO::FETCH_ASSOC);
            if (!$assignment) {
                $conn->rollBack();
                worker_respond(403, ['error' => 'Bạn cần nhận lệnh trước khi ghi nhận tiến độ.']);
            }
            $assignedShiftLabels = ['SANG' => 'Ca sáng', 'CHIEU' => 'Ca chiều', 'DEM' => 'Ca đêm'];
            if (!empty($assignment['ca_lam_viec'])
                && $shift !== ($assignedShiftLabels[$assignment['ca_lam_viec']] ?? null)) {
                $conn->rollBack();
                worker_respond(409, [
                    'error' => 'Lệnh ' . $orderId . ' được phân công cho ' .
                        ($assignedShiftLabels[$assignment['ca_lam_viec']] ?? 'ca khác') . '.',
                ]);
            }

            $totalsStmt = $conn->prepare(
                'SELECT COALESCE(SUM(so_luong_dat + so_luong_phe_pham), 0)
                 FROM tien_do_san_xuat WHERE ma_lenh = :order_id'
            );
            $totalsStmt->execute([':order_id' => $orderId]);
            $totalBefore = (float) $totalsStmt->fetchColumn();
            $reportedTotal = (float) $good + (float) $scrap;
            if ($totalBefore + $reportedTotal > (float) $order['so_luong_xuat']) {
                $conn->rollBack();
                $remaining = max(0, (float) $order['so_luong_xuat'] - $totalBefore);
                worker_respond(422, [
                    'error' => 'Lệnh ' . $orderId . ' còn ' . worker_format_quantity($remaining)
                        . ' sản phẩm; bạn nhập thêm ' . worker_format_quantity($reportedTotal)
                        . ' (đạt ' . worker_format_quantity($good)
                        . ' + phế phẩm ' . worker_format_quantity($scrap) . ').',
                ]);
            }

            $progressId = 'TD' . strtoupper(bin2hex(random_bytes(9)));
            $progressStmt = $conn->prepare(
                'INSERT INTO tien_do_san_xuat
                    (ma_tien_do, ca_lam_viec, so_luong_dat, so_luong_phe_pham, ghi_chu, ma_lenh, ma_nguoi_dung)
                 VALUES (:progress_id, :shift, :good, :scrap, :note, :order_id, :user_id)'
            );
            $progressStmt->execute([
                ':progress_id' => $progressId,
                ':shift' => $shift,
                ':good' => number_format((float) $good, 3, '.', ''),
                ':scrap' => number_format((float) $scrap, 3, '.', ''),
                ':note' => $note === '' ? null : $note,
                ':order_id' => $orderId,
                ':user_id' => $userId,
            ]);

            $totalAfter = $totalBefore + $reportedTotal;
            if ($totalAfter >= (float) $order['so_luong_xuat']) {
                $completeStmt = $conn->prepare(
                    "UPDATE lenh_san_xuat SET trang_thai = 'Hoàn thành' WHERE ma_lenh = :order_id"
                );
                $completeStmt->execute([':order_id' => $orderId]);
                $doneStmt = $conn->prepare(
                    "UPDATE tiep_nhan_lenh_san_xuat SET trang_thai = 'DONE'
                     WHERE ma_lenh = :order_id"
                );
                $doneStmt->execute([':order_id' => $orderId]);
            }
            record_role_activity(
                $conn,
                $userId,
                'VT04',
                'REPORT_PROGRESS',
                'order',
                $orderId,
                'Đạt: ' . (float) $good . ', phế phẩm: ' . (float) $scrap
            );
            $conn->commit();
            worker_respond(201, ['message' => 'Đã ghi nhận sản lượng và chất lượng cho lệnh ' . $orderId . '.']);
        }

        if ($action === 'clock_in') {
            $shift = worker_value($payload, 'shift');
            if (!in_array($shift, ['SANG', 'CHIEU', 'DEM'], true)) {
                worker_respond(422, ['error' => 'Ca làm việc không hợp lệ.']);
            }
            $conn->beginTransaction();
            $clockStmt = $conn->prepare(
                'INSERT INTO cham_cong_ca (ma_nguoi_dung, ngay_lam, ca_lam_viec)
                 VALUES (:user_id, CURDATE(), :shift)'
            );
            $clockStmt->execute([':user_id' => $userId, ':shift' => $shift]);
            record_role_activity($conn, $userId, 'VT04', 'CLOCK_IN', 'shift', $shift, 'Bắt đầu ca làm việc.');
            $conn->commit();
            worker_respond(201, ['message' => 'Đã ghi nhận bắt đầu ca làm việc.']);
        }

        if ($action === 'clock_out') {
            $shift = worker_value($payload, 'shift');
            if (!in_array($shift, ['SANG', 'CHIEU', 'DEM'], true)) {
                worker_respond(422, ['error' => 'Ca làm việc không hợp lệ.']);
            }
            $conn->beginTransaction();
            $clockStmt = $conn->prepare(
                'UPDATE cham_cong_ca SET gio_ket_thuc = CURRENT_TIMESTAMP
                 WHERE ma_nguoi_dung = :user_id AND ngay_lam = CURDATE()
                   AND ca_lam_viec = :shift AND gio_ket_thuc IS NULL'
            );
            $clockStmt->execute([':user_id' => $userId, ':shift' => $shift]);
            if ($clockStmt->rowCount() === 0) {
                $conn->rollBack();
                worker_respond(409, ['error' => 'Không có ca đang mở để kết thúc.']);
            }
            record_role_activity($conn, $userId, 'VT04', 'CLOCK_OUT', 'shift', $shift, 'Kết thúc ca làm việc.');
            $conn->commit();
            worker_respond(200, ['message' => 'Đã ghi nhận kết thúc ca làm việc.']);
        }

        worker_respond(400, ['error' => 'Thao tác không được hỗ trợ.']);
    } catch (PDOException $exception) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Worker API update error: ' . $exception->getMessage());
        if ($exception->getCode() === '23000') {
            worker_respond(409, ['error' => 'Thao tác bị trùng hoặc đã được ghi nhận trước đó.']);
        }
        worker_respond(500, ['error' => 'Không thể lưu thay đổi. Hãy chạy sql/20261120_000315_role_features_migration.sql nếu chưa khởi tạo các bảng hoạt động.']);
    }
}

if ($method !== 'GET') {
    header('Allow: GET, POST');
    worker_respond(405, ['error' => 'Phương thức không được hỗ trợ.']);
}

if (empty($_SESSION['worker_csrf_token'])) {
    $_SESSION['worker_csrf_token'] = bin2hex(random_bytes(32));
}

try {
    $attendanceStmt = $conn->prepare(
        'SELECT ma_cham_cong, ca_lam_viec, gio_bat_dau, gio_ket_thuc
         FROM cham_cong_ca
         WHERE ma_nguoi_dung = :user_id AND ngay_lam = CURDATE()
         ORDER BY gio_bat_dau DESC'
    );
    $attendanceStmt->execute([':user_id' => (string) $profile['ma_nguoi_dung']]);
    $attendance = $attendanceStmt->fetchAll(PDO::FETCH_ASSOC);

    $todayProgressStmt = $conn->prepare(
        'SELECT COALESCE(SUM(so_luong_dat), 0) AS good_units,
                COALESCE(SUM(so_luong_phe_pham), 0) AS scrap_units
         FROM tien_do_san_xuat
         WHERE ma_nguoi_dung = :user_id AND DATE(thoi_gian_ghi_nhan) = CURDATE()'
    );
    $todayProgressStmt->execute([':user_id' => (string) $profile['ma_nguoi_dung']]);
    $todayProgress = $todayProgressStmt->fetch(PDO::FETCH_ASSOC);

    $productionTotals = "
        LEFT JOIN (
            SELECT ma_lenh, SUM(so_luong_dat) AS good_units,
                   SUM(so_luong_phe_pham) AS scrap_units
            FROM tien_do_san_xuat GROUP BY ma_lenh
        ) progress ON progress.ma_lenh = lsx.ma_lenh";
    $orderFields = "lsx.ma_lenh, lsx.so_luong_xuat, lsx.han_hoan_thanh, lsx.trang_thai,
                    sp.ten_sp, COALESCE(progress.good_units, 0) AS good_units,
                    COALESCE(progress.scrap_units, 0) AS scrap_units";

    // Chỉ lấy các lệnh ĐÃ ĐƯỢC ADMIN PHÂN CÔNG cho công nhân hiện tại và đang chờ nhận
    $availableStmt = $conn->prepare(
        "SELECT $orderFields, own.ca_lam_viec, own.bo_phan, own.cong_viec
         FROM tiep_nhan_lenh_san_xuat own
         INNER JOIN lenh_san_xuat lsx ON lsx.ma_lenh = own.ma_lenh
         LEFT JOIN bom ON bom.ma_bom = lsx.ma_bom
         LEFT JOIN san_pham sp ON sp.ma_sp = bom.ma_sp
         $productionTotals
         WHERE own.ma_nguoi_dung = :user_id
           AND UPPER(COALESCE(own.trang_thai, '')) NOT IN ('ACCEPTED', 'DONE')
           AND LOWER(REPLACE(REPLACE(lsx.trang_thai, ' ', ''), '_', ''))
               IN ('chothuchien', 'chờthựchiện', 'dangthuchien', 'đangthựchiện', 'inprogress')
         ORDER BY (lsx.han_hoan_thanh IS NULL), lsx.han_hoan_thanh ASC, lsx.ma_lenh"
    );
    $availableStmt->execute([':user_id' => (string) $profile['ma_nguoi_dung']]);
    $availableOrders = $availableStmt->fetchAll(PDO::FETCH_ASSOC);

    $myOrdersStmt = $conn->prepare(
        "SELECT $orderFields, own.nhan_luc, own.ca_lam_viec, own.bo_phan, own.cong_viec
         FROM tiep_nhan_lenh_san_xuat own
         INNER JOIN lenh_san_xuat lsx ON lsx.ma_lenh = own.ma_lenh
         LEFT JOIN bom ON bom.ma_bom = lsx.ma_bom
         LEFT JOIN san_pham sp ON sp.ma_sp = bom.ma_sp
         $productionTotals
         WHERE own.ma_nguoi_dung = :user_id AND own.trang_thai = 'ACCEPTED'
         ORDER BY own.nhan_luc DESC"
    );
    $myOrdersStmt->execute([':user_id' => (string) $profile['ma_nguoi_dung']]);
    $myOrders = $myOrdersStmt->fetchAll(PDO::FETCH_ASSOC);

    $activityStmt = $conn->prepare(
        'SELECT hanh_dong, loai_doi_tuong, ma_doi_tuong, chi_tiet, thoi_gian
         FROM nhat_ky_hoat_dong
         WHERE ma_vai_tro = :role_id AND ma_nguoi_dung = :user_id
         ORDER BY thoi_gian DESC, ma_nhat_ky DESC LIMIT 15'
    );
    $activityStmt->execute([
        ':role_id' => 'VT04',
        ':user_id' => (string) $profile['ma_nguoi_dung'],
    ]);

    worker_respond(200, [
        'csrf_token' => $_SESSION['worker_csrf_token'],
        'profile' => ['name' => $profile['ho_ten']],
        'attendance' => $attendance,
        'today' => $todayProgress,
        'available_orders' => $availableOrders,
        'my_orders' => $myOrders,
        'activity' => $activityStmt->fetchAll(PDO::FETCH_ASSOC),
    ]);
} catch (PDOException $exception) {
    error_log('Worker API load error: ' . $exception->getMessage());
    worker_respond(500, [
        'error' => 'Không thể tải dữ liệu sản xuất. Hãy chạy sql/20261120_000315_role_features_migration.sql nếu chưa khởi tạo các bảng hoạt động.',
    ]);
}