<?php
require_once '../config/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function labor_respond($statusCode, $payload)
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

function labor_value($payload, $key)
{
    return isset($payload[$key]) && is_string($payload[$key]) ? trim($payload[$key]) : '';
}

function labor_is_active($status)
{
    $value = strtoupper(str_replace([' ', '_'], '', (string) $status));
    return in_array($value, ['ACTIVE', 'HOATDONG', 'HOẠTĐỘNG', 'ĐANGHOẠTĐỘNG'], true);
}

if (empty($_SESSION['user_id'])) {
    labor_respond(401, ['error' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.']);
}

require_once '../config/database.php';
require_once '../includes/activity_log.php';

try {
    $accessStmt = $conn->prepare(
        'SELECT trang_thai, ma_vai_tro FROM nguoi_dung WHERE ma_nguoi_dung = :user_id'
    );
    $accessStmt->execute([':user_id' => (string) $_SESSION['user_id']]);
    $access = $accessStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Admin labor authorization error: ' . $exception->getMessage());
    labor_respond(500, ['error' => 'Không thể xác thực quyền quản trị.']);
}

if (!$access || $access['ma_vai_tro'] !== 'VT01' || !labor_is_active($access['trang_thai'])) {
    labor_respond(403, ['error' => 'Chức năng phân công lao động chỉ dành cho quản trị viên đang hoạt động.']);
}

if (empty($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        labor_respond(400, ['error' => 'Dữ liệu gửi lên không hợp lệ.']);
    }

    $csrfToken = labor_value($payload, 'csrf_token');
    if (!hash_equals($_SESSION['admin_csrf_token'], $csrfToken)) {
        labor_respond(403, ['error' => 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.']);
    }

    if (labor_value($payload, 'action') !== 'assign_worker') {
        labor_respond(400, ['error' => 'Thao tác phân công không được hỗ trợ.']);
    }

    $workerId = labor_value($payload, 'worker_id');
    $orderId = labor_value($payload, 'order_id');
    $department = labor_value($payload, 'department');
    $job = labor_value($payload, 'job');
    $shift = labor_value($payload, 'shift');
    $departmentLength = function_exists('mb_strlen') ? mb_strlen($department, 'UTF-8') : strlen($department);
    $jobLength = function_exists('mb_strlen') ? mb_strlen($job, 'UTF-8') : strlen($job);

    if ($workerId === '' || $orderId === '' || $department === '' || $job === ''
        || $departmentLength > 100 || $jobLength > 150
        || !in_array($shift, ['SANG', 'CHIEU', 'DEM'], true)) {
        labor_respond(422, ['error' => 'Vui lòng chọn nhân viên, lệnh, ca làm việc và nhập bộ phận/công việc hợp lệ.']);
    }

    try {
        $conn->beginTransaction();

        $workerStmt = $conn->prepare(
            'SELECT ho_ten FROM nguoi_dung
             WHERE ma_nguoi_dung = :worker_id AND ma_vai_tro = :role_id
               AND LOWER(REPLACE(REPLACE(trang_thai, " ", ""), "_", ""))
                   IN ("active", "hoatdong", "hoạtđộng", "danghoatdong", "đanghoạtđộng")
             FOR UPDATE'
        );
        $workerStmt->execute([':worker_id' => $workerId, ':role_id' => 'VT04']);
        $workerName = $workerStmt->fetchColumn();
        if (!$workerName) {
            $conn->rollBack();
            labor_respond(422, ['error' => 'Nhân viên không tồn tại, đã khóa hoặc không thuộc vai trò sản xuất.']);
        }

        $orderStmt = $conn->prepare(
            "SELECT LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', ''))
             FROM lenh_san_xuat WHERE ma_lenh = :order_id FOR UPDATE"
        );
        $orderStmt->execute([':order_id' => $orderId]);
        $orderStatus = (string) $orderStmt->fetchColumn();
        if (!in_array($orderStatus, ['chothuchien', 'chờthựchiện', 'dangthuchien', 'đangthựchiện', 'inprogress'], true)) {
            $conn->rollBack();
            labor_respond(409, ['error' => 'Lệnh không còn ở trạng thái có thể phân công.']);
        }

        $insertStmt = $conn->prepare(
            'INSERT INTO tiep_nhan_lenh_san_xuat
                (ma_lenh, ma_nguoi_dung, trang_thai, bo_phan, cong_viec, ca_lam_viec, nguoi_phan_cong)
             VALUES (:order_id, :worker_id, :status, :department, :job, :shift, :assigned_by)'
        );
        $insertStmt->execute([
            ':order_id' => $orderId,
            ':worker_id' => $workerId,
            ':status' => 'ACCEPTED',
            ':department' => $department,
            ':job' => $job,
            ':shift' => $shift,
            ':assigned_by' => (string) $_SESSION['user_id'],
        ]);
        $assignmentId = (string) $conn->lastInsertId();

        if (in_array($orderStatus, ['chothuchien', 'chờthựchiện'], true)) {
            $statusStmt = $conn->prepare(
                "UPDATE lenh_san_xuat SET trang_thai = 'Dang thuc hien' WHERE ma_lenh = :order_id"
            );
            $statusStmt->execute([':order_id' => $orderId]);
        }

        record_role_activity(
            $conn,
            (string) $_SESSION['user_id'],
            'VT01',
            'ASSIGN',
            'labor_assignment',
            $assignmentId,
            'Phân công ' . $workerName . ' vào lệnh ' . $orderId . ' · ca ' . $shift
        );
        record_role_activity(
            $conn,
            $workerId,
            'VT04',
            'ASSIGNED',
            'labor_assignment',
            $assignmentId,
            'Được Admin phân công vào lệnh ' . $orderId . ' · ca ' . $shift
        );
        $conn->commit();
        labor_respond(201, ['message' => 'Đã phân công ' . $workerName . ' vào lệnh ' . $orderId . '.']);
    } catch (PDOException $exception) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Admin labor assignment error: ' . $exception->getMessage());
        if ($exception->getCode() === '23000') {
            labor_respond(409, ['error' => 'Nhân viên này đã được phân công vào lệnh đó.']);
        }
        labor_respond(500, ['error' => 'Không thể lưu phân công. Hãy chạy sql/20261120_013343_labor_assignment_migration.sql và kiểm tra nhật ký PHP.']);
    }
}

if ($method !== 'GET') {
    header('Allow: GET, POST');
    labor_respond(405, ['error' => 'Phương thức không được hỗ trợ.']);
}

$pageSize = 10;
$requestedPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = $requestedPage && $requestedPage > 0 ? $requestedPage : 1;
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$search = function_exists('mb_substr') ? mb_substr($search, 0, 100, 'UTF-8') : substr($search, 0, 100);

try {
    $workerStmt = $conn->query(
        "SELECT ma_nguoi_dung, ho_ten
         FROM nguoi_dung
         WHERE ma_vai_tro = 'VT04'
           AND LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', ''))
               IN ('active', 'hoatdong', 'hoạtđộng', 'danghoatdong', 'đanghoạtđộng')
         ORDER BY ho_ten"
    );
    $workers = $workerStmt->fetchAll(PDO::FETCH_ASSOC);

    $ordersStmt = $conn->query(
        "SELECT lsx.ma_lenh, lsx.so_luong_xuat, lsx.han_hoan_thanh, lsx.trang_thai,
                sp.ten_sp, sp.don_vi_tinh
         FROM lenh_san_xuat lsx
         LEFT JOIN bom ON bom.ma_bom = lsx.ma_bom
         LEFT JOIN san_pham sp ON sp.ma_sp = bom.ma_sp
         WHERE LOWER(REPLACE(REPLACE(lsx.trang_thai, ' ', ''), '_', ''))
               IN ('chothuchien', 'chờthựchiện', 'dangthuchien', 'đangthựchiện', 'inprogress')
         ORDER BY (lsx.han_hoan_thanh IS NULL), lsx.han_hoan_thanh, lsx.ma_lenh"
    );
    $orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

    $totalWorkers = (int) $conn->query(
        "SELECT COUNT(*) FROM nguoi_dung
         WHERE ma_vai_tro = 'VT04'
           AND LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', ''))
               IN ('active', 'hoatdong', 'hoạtđộng', 'danghoatdong', 'đanghoạtđộng')"
    )->fetchColumn();
    $workingNow = (int) $conn->query(
        "SELECT COUNT(DISTINCT cc.ma_nguoi_dung)
         FROM cham_cong_ca cc
         INNER JOIN nguoi_dung nd ON nd.ma_nguoi_dung = cc.ma_nguoi_dung
         WHERE nd.ma_vai_tro = 'VT04'
           AND LOWER(REPLACE(REPLACE(nd.trang_thai, ' ', ''), '_', ''))
               IN ('active', 'hoatdong', 'hoạtđộng', 'danghoatdong', 'đanghoạtđộng')
           AND cc.ngay_lam = CURDATE() AND cc.gio_ket_thuc IS NULL"
    )->fetchColumn();
    $activeAssignments = (int) $conn->query(
        "SELECT COUNT(*) FROM tiep_nhan_lenh_san_xuat WHERE trang_thai = 'ACCEPTED'"
    )->fetchColumn();

    $searchWhere = '';
    $searchParams = [];
    if ($search !== '') {
        $searchWhere = "WHERE (nd.ho_ten LIKE :search_name
            OR assignment.ma_nguoi_dung LIKE :search_worker
            OR assignment.ma_lenh LIKE :search_order
            OR assignment.bo_phan LIKE :search_department
            OR assignment.cong_viec LIKE :search_job
            OR assignment.ca_lam_viec LIKE :search_shift)";
        $searchTerm = '%' . $search . '%';
        $searchParams = [
            ':search_name' => $searchTerm,
            ':search_worker' => $searchTerm,
            ':search_order' => $searchTerm,
            ':search_department' => $searchTerm,
            ':search_job' => $searchTerm,
            ':search_shift' => $searchTerm,
        ];
    }

    $countStmt = $conn->prepare(
        "SELECT COUNT(*)
         FROM tiep_nhan_lenh_san_xuat assignment
         INNER JOIN nguoi_dung nd ON nd.ma_nguoi_dung = assignment.ma_nguoi_dung
         INNER JOIN lenh_san_xuat lsx ON lsx.ma_lenh = assignment.ma_lenh
         LEFT JOIN bom ON bom.ma_bom = lsx.ma_bom
         LEFT JOIN san_pham sp ON sp.ma_sp = bom.ma_sp
         $searchWhere"
    );
    $countStmt->execute($searchParams);
    $totalAssignments = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalAssignments / $pageSize));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $pageSize;

    $assignmentStmt = $conn->prepare(
        "SELECT assignment.ma_tiep_nhan, assignment.ma_lenh, assignment.ma_nguoi_dung,
                assignment.nhan_luc, assignment.trang_thai,
                COALESCE(NULLIF(assignment.bo_phan, ''), 'Sản xuất') AS bo_phan,
                COALESCE(NULLIF(assignment.cong_viec, ''), sp.ten_sp, 'Lệnh sản xuất') AS cong_viec,
                CASE assignment.ca_lam_viec
                    WHEN 'SANG' THEN 'Ca sáng'
                    WHEN 'CHIEU' THEN 'Ca chiều'
                    WHEN 'DEM' THEN 'Ca đêm'
                    ELSE 'Chưa xếp ca'
                END AS ca_lam_viec_ten,
                nd.ho_ten,
                lsx.so_luong_xuat,
                CASE
                    WHEN assignment.trang_thai = 'DONE' THEN 'DONE'
                    WHEN EXISTS (
                        SELECT 1 FROM cham_cong_ca cc
                        WHERE cc.ma_nguoi_dung = assignment.ma_nguoi_dung
                          AND cc.ngay_lam = CURDATE() AND cc.gio_ket_thuc IS NULL
                          AND (assignment.ca_lam_viec IS NULL OR cc.ca_lam_viec = assignment.ca_lam_viec)
                    ) THEN 'WORKING'
                    ELSE 'ASSIGNED'
                END AS display_status
         FROM tiep_nhan_lenh_san_xuat assignment
         INNER JOIN nguoi_dung nd ON nd.ma_nguoi_dung = assignment.ma_nguoi_dung
         INNER JOIN lenh_san_xuat lsx ON lsx.ma_lenh = assignment.ma_lenh
         LEFT JOIN bom ON bom.ma_bom = lsx.ma_bom
         LEFT JOIN san_pham sp ON sp.ma_sp = bom.ma_sp
         $searchWhere
         ORDER BY assignment.nhan_luc DESC, assignment.ma_tiep_nhan DESC
         LIMIT $pageSize OFFSET $offset"
    );
    $assignmentStmt->execute($searchParams);
    $assignments = $assignmentStmt->fetchAll(PDO::FETCH_ASSOC);

    labor_respond(200, [
        'csrf_token' => $_SESSION['admin_csrf_token'],
        'workers' => $workers,
        'orders' => $orders,
        'assignments' => $assignments,
        'pagination' => [
            'page' => $page,
            'total_pages' => $totalPages,
            'total' => $totalAssignments,
        ],
        'stats' => [
            'total_workers' => $totalWorkers,
            'working_now' => $workingNow,
            'not_clocked_in' => max(0, $totalWorkers - $workingNow),
            'active_assignments' => $activeAssignments,
        ],
    ]);
} catch (PDOException $exception) {
    error_log('Admin labor API load error: ' . $exception->getMessage());
    labor_respond(500, [
        'error' => 'Không thể tải dữ liệu phân công. Hãy chạy sql/20261120_000315_role_features_migration.sql và sql/20261120_013343_labor_assignment_migration.sql rồi thử lại.',
    ]);
}
