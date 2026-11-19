<?php
require_once '../config/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function respond($statusCode, $payload)
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

ini_set('display_errors', '0');
set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});
set_exception_handler(function ($exception) {
    error_log('Admin API unhandled error: ' . $exception);
    respond(500, ['error' => 'Máy chủ gặp lỗi khi xử lý API quản trị. Hãy kiểm tra nhật ký lỗi PHP.']);
});

function post_value($payload, $key)
{
    return isset($payload[$key]) && is_string($payload[$key]) ? trim($payload[$key]) : '';
}

if (!isset($_SESSION['user_id'])) {
    respond(401, ['error' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.']);
}

require_once '../config/database.php';
require_once '../includes/activity_log.php';

try {
    $accessStmt = $conn->prepare(
        'SELECT nd.trang_thai, nd.ma_vai_tro
         FROM nguoi_dung nd
         WHERE nd.ma_nguoi_dung = :user_id'
    );
    $accessStmt->execute([':user_id' => (string) $_SESSION['user_id']]);
    $access = $accessStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Admin API authorization error: ' . $exception->getMessage());
    respond(500, ['error' => 'Không thể xác thực quyền quản trị.']);
}

$accessStatus = strtoupper(str_replace([' ', '_'], '', (string) ($access['trang_thai'] ?? '')));
if (!$access || strtoupper((string) $access['ma_vai_tro']) !== 'VT01'
    || !in_array($accessStatus, ['ACTIVE', 'HOATDONG', 'HOẠTĐỘNG', 'ĐANGHOẠTĐỘNG'], true)) {
    respond(403, ['error' => 'Tài khoản hiện tại không có quyền quản trị hoặc đã bị khóa.']);
}

$currentAdminRoleId = (string) $access['ma_vai_tro'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        respond(400, ['error' => 'Dữ liệu gửi lên không hợp lệ.']);
    }

    $csrfToken = post_value($payload, 'csrf_token');
    if (empty($_SESSION['admin_csrf_token']) || !hash_equals($_SESSION['admin_csrf_token'], $csrfToken)) {
        respond(403, ['error' => 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.']);
    }

    $action = post_value($payload, 'action');

    try {
        if ($action === 'create_user') {
            $username = post_value($payload, 'username');
            $fullName = post_value($payload, 'full_name');
            $password = isset($payload['password']) && is_string($payload['password']) ? $payload['password'] : '';
            $roleId = post_value($payload, 'role_id');

            $usernameLength = function_exists('mb_strlen') ? mb_strlen($username, 'UTF-8') : strlen($username);
            $fullNameLength = function_exists('mb_strlen') ? mb_strlen($fullName, 'UTF-8') : strlen($fullName);
            if ($username === '' || $usernameLength > 50 || $fullName === '' || $fullNameLength > 100 || strlen($password) < 8) {
                respond(422, ['error' => 'Vui lòng nhập tên, tên đăng nhập hợp lệ và mật khẩu ít nhất 8 ký tự.']);
            }

            $roleStmt = $conn->prepare('SELECT ma_vai_tro FROM vai_tro WHERE ma_vai_tro = :role_id');
            $roleStmt->execute([':role_id' => $roleId]);
            if (!$roleStmt->fetchColumn()) {
                respond(422, ['error' => 'Vai trò được chọn không tồn tại.']);
            }

            $duplicateStmt = $conn->prepare('SELECT COUNT(*) FROM nguoi_dung WHERE ten_dang_nhap = :username');
            $duplicateStmt->execute([':username' => $username]);
            if ((int) $duplicateStmt->fetchColumn() > 0) {
                respond(409, ['error' => 'Tên đăng nhập đã được sử dụng.']);
            }

            $userId = '';
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $userId = 'ND' . strtoupper(bin2hex(random_bytes(9)));
                $userIdStmt = $conn->prepare('SELECT COUNT(*) FROM nguoi_dung WHERE ma_nguoi_dung = :user_id');
                $userIdStmt->execute([':user_id' => $userId]);
                if ((int) $userIdStmt->fetchColumn() === 0) {
                    break;
                }
                $userId = '';
            }
            if ($userId === '') {
                respond(500, ['error' => 'Không thể cấp mã người dùng mới. Vui lòng thử lại.']);
            }

            $conn->beginTransaction();
            $insertStmt = $conn->prepare(
                'INSERT INTO nguoi_dung (ma_nguoi_dung, ten_dang_nhap, mat_khau, ho_ten, trang_thai, ma_vai_tro)
                 VALUES (:user_id, :username, :password, :full_name, :status, :role_id)'
            );
            $insertStmt->execute([
                ':user_id' => $userId,
                ':username' => $username,
                ':password' => password_hash($password, PASSWORD_DEFAULT),
                ':full_name' => $fullName,
                ':status' => 'ACTIVE',
                ':role_id' => $roleId,
            ]);
            record_role_activity($conn, (string) $_SESSION['user_id'], $currentAdminRoleId, 'CREATE', 'account', $userId, $username);
            $conn->commit();

            respond(201, ['message' => 'Đã tạo tài khoản ' . $userId . '.']);
        }

        if ($action === 'update_user') {
            $userId = post_value($payload, 'user_id');
            $roleId = post_value($payload, 'role_id');
            $status = post_value($payload, 'status');

            if ($userId === '' || !in_array($status, ['ACTIVE', 'LOCKED'], true)) {
                respond(422, ['error' => 'Thông tin cập nhật không hợp lệ.']);
            }

            $roleStmt = $conn->prepare('SELECT ma_vai_tro FROM vai_tro WHERE ma_vai_tro = :role_id');
            $roleStmt->execute([':role_id' => $roleId]);
            if (!$roleStmt->fetchColumn()) {
                respond(422, ['error' => 'Vai trò được chọn không tồn tại.']);
            }
            if ($userId === (string) $_SESSION['user_id'] && ($roleId !== $currentAdminRoleId || $status !== 'ACTIVE')) {
                respond(422, ['error' => 'Không thể tự khóa hoặc hạ quyền tài khoản đang đăng nhập.']);
            }

            $conn->beginTransaction();
            $updateStmt = $conn->prepare(
                'UPDATE nguoi_dung SET ma_vai_tro = :role_id, trang_thai = :status
                 WHERE ma_nguoi_dung = :user_id'
            );
            $updateStmt->execute([
                ':role_id' => $roleId,
                ':status' => $status,
                ':user_id' => $userId,
            ]);
            record_role_activity(
                $conn,
                (string) $_SESSION['user_id'],
                $currentAdminRoleId,
                'UPDATE',
                'account',
                $userId,
                'Cập nhật vai trò ' . $roleId . ', trạng thái ' . $status
            );
            $conn->commit();

            respond(200, ['message' => 'Đã cập nhật tài khoản ' . $userId . '.']);
        }

        if ($action === 'update_permissions') {
            $roleId = post_value($payload, 'role_id');
            $permissionData = $payload['permissions'] ?? null;
            if ($roleId === '' || !is_array($permissionData)) {
                respond(422, ['error' => 'Vai trò hoặc ma trận quyền không hợp lệ.']);
            }
            if ($roleId === $currentAdminRoleId) {
                respond(422, ['error' => 'Không thể thay đổi quyền của vai trò quản trị viên gốc.']);
            }

            $roleStmt = $conn->prepare('SELECT ma_vai_tro FROM vai_tro WHERE ma_vai_tro = :role_id');
            $roleStmt->execute([':role_id' => $roleId]);
            if (!$roleStmt->fetchColumn()) {
                respond(422, ['error' => 'Vai trò được chọn không tồn tại.']);
            }

            $functionIds = $conn->query('SELECT ma_cn FROM chuc_nang')->fetchAll(PDO::FETCH_COLUMN);
            $actionColumns = ['C' => 'quyen_c', 'R' => 'quyen_r', 'U' => 'quyen_u', 'D' => 'quyen_d'];
            if (count($permissionData) !== count($functionIds)) {
                respond(422, ['error' => 'Ma trận quyền phải bao gồm đầy đủ các chức năng hiện có.']);
            }

            $permissionRows = [];
            foreach ($functionIds as $functionId) {
                if (!isset($permissionData[$functionId]) || !is_array($permissionData[$functionId])
                    || count($permissionData[$functionId]) !== count($actionColumns)) {
                    respond(422, ['error' => 'Dữ liệu quyền của một chức năng chưa đầy đủ.']);
                }

                $row = [];
                foreach ($actionColumns as $letter => $column) {
                    $value = $permissionData[$functionId][$letter] ?? null;
                    if (!is_int($value) || !in_array($value, [0, 1], true)) {
                        respond(422, ['error' => 'Quyền chỉ được nhận giá trị 0 hoặc 1.']);
                    }
                    $row[$column] = $value;
                }
                $permissionRows[$functionId] = $row;
            }

            $conn->beginTransaction();
            try {
                $permissionStmt = $conn->prepare(
                    'INSERT INTO phan_quyen (ma_cn, ma_vai_tro, quyen_c, quyen_r, quyen_u, quyen_d)
                     VALUES (:function_id, :role_id, :create_permission, :read_permission, :update_permission, :delete_permission)
                     ON DUPLICATE KEY UPDATE quyen_c = VALUES(quyen_c), quyen_r = VALUES(quyen_r),
                        quyen_u = VALUES(quyen_u), quyen_d = VALUES(quyen_d)'
                );
                foreach ($permissionRows as $functionId => $permissions) {
                    $permissionStmt->execute([
                        ':function_id' => $functionId,
                        ':role_id' => $roleId,
                        ':create_permission' => $permissions['quyen_c'],
                        ':read_permission' => $permissions['quyen_r'],
                        ':update_permission' => $permissions['quyen_u'],
                        ':delete_permission' => $permissions['quyen_d'],
                    ]);
                }
                record_role_activity(
                    $conn,
                    (string) $_SESSION['user_id'],
                    $currentAdminRoleId,
                    'UPDATE_PERMISSIONS',
                    'role',
                    $roleId,
                    'Cập nhật ' . count($permissionRows) . ' chức năng.'
                );
                $conn->commit();
            } catch (PDOException $exception) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                throw $exception;
            }

            respond(200, ['message' => 'Đã cập nhật ma trận quyền cho vai trò ' . $roleId . '.']);
        }

        if ($action === 'review_document') {
            $documentType = post_value($payload, 'document_type');
            $documentId = post_value($payload, 'document_id');
            $decision = post_value($payload, 'decision');
            $documentTables = [
                'request' => ['table' => 'phieu_yeu_cau_san_xuat', 'id' => 'ma_yeu_cau', 'reviewer' => 'nguoi_duyet_phieu', 'pending' => ['choduyet', 'pending', 'chờduyệt']],
                'receipt' => ['table' => 'phieu_nhap_kho', 'id' => 'ma_phieu_nhap', 'reviewer' => 'nguoi_duyet_phieu', 'pending' => ['choduyet', 'pending', 'chờduyệt']],
                'issue' => ['table' => 'phieu_xuat_kho', 'id' => 'ma_phieu_xuat', 'reviewer' => 'nguoi_duyet_phieu', 'pending' => ['choduyet', 'pending', 'chờduyệt']],
                'bom' => ['table' => 'bom', 'id' => 'ma_bom', 'reviewer' => 'nguoi_duyet_bom', 'pending' => ['chuaduyet', 'choduyet', 'pending']],
                'order' => ['table' => 'lenh_san_xuat', 'id' => 'ma_lenh', 'reviewer' => null, 'pending' => ['choduyet', 'pending']],
            ];

            if (!isset($documentTables[$documentType]) || $documentId === '' || !in_array($decision, ['approve', 'reject'], true)) {
                respond(422, ['error' => 'Phiếu cần xử lý không hợp lệ.']);
            }

            $table = $documentTables[$documentType]['table'];
            $idColumn = $documentTables[$documentType]['id'];
            $reviewerColumn = $documentTables[$documentType]['reviewer'];
            $pendingStatuses = implode("', '", $documentTables[$documentType]['pending']);
            $newStatus = $decision === 'approve'
                ? ($documentType === 'order' ? 'Cho thuc hien' : 'Da duyet')
                : 'Tu choi';
            $reviewerUpdate = $reviewerColumn ? ", `$reviewerColumn` = :reviewer" : '';
            $reviewStmt = $conn->prepare(
                "UPDATE `$table` SET trang_thai = :status$reviewerUpdate
                 WHERE `$idColumn` = :document_id
                   AND LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', ''))
                       IN ('$pendingStatuses')"
            );
            $reviewParameters = [':status' => $newStatus, ':document_id' => $documentId];
            if ($reviewerColumn) {
                $reviewParameters[':reviewer'] = (string) $_SESSION['user_id'];
            }
            $conn->beginTransaction();
            $reviewStmt->execute($reviewParameters);

            if ($reviewStmt->rowCount() === 0) {
                $conn->rollBack();
                respond(409, ['error' => 'Phiếu đã được xử lý hoặc không còn tồn tại.']);
            }

            record_role_activity(
                $conn,
                (string) $_SESSION['user_id'],
                $currentAdminRoleId,
                strtoupper($decision),
                $documentType,
                $documentId,
                $newStatus
            );
            $conn->commit();
            respond(200, ['message' => $decision === 'approve' ? 'Đã phê duyệt phiếu ' . $documentId . '.' : 'Đã từ chối phiếu ' . $documentId . '.']);
        }

        respond(400, ['error' => 'Thao tác không được hỗ trợ.']);
    } catch (PDOException $exception) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Admin API database error: ' . $exception->getMessage());
        respond(500, ['error' => 'Không thể lưu thay đổi. Hãy chạy admin/role_features_migration.sql nếu chưa khởi tạo nhật ký hoạt động.']);
    }
}

if ($method !== 'GET') {
    header('Allow: GET, POST');
    respond(405, ['error' => 'Phương thức không được hỗ trợ.']);
}

if (empty($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}

try {
    $profileStmt = $conn->prepare(
        "SELECT nd.ma_nguoi_dung, nd.ma_vai_tro, nd.ho_ten, nd.ten_dang_nhap,
                CASE WHEN LOWER(REPLACE(REPLACE(nd.trang_thai, ' ', ''), '_', ''))
                    IN ('active', 'hoatdong', 'hoạtđộng', 'danghoatdong', 'đanghoạtđộng')
                    THEN 'ACTIVE' ELSE 'LOCKED' END AS trang_thai,
                nd.ngay_tao, vt.ten_vai_tro
         FROM nguoi_dung nd
         INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
         WHERE nd.ma_nguoi_dung = :user_id"
    );
    $profileStmt->execute([':user_id' => (string) $_SESSION['user_id']]);
    $profile = $profileStmt->fetch(PDO::FETCH_ASSOC);
    if (!$profile) {
        respond(404, ['error' => 'Không tìm thấy tài khoản quản trị đang đăng nhập.']);
    }

    $roles = $conn->query('SELECT ma_vai_tro, ten_vai_tro FROM vai_tro ORDER BY ma_vai_tro')->fetchAll(PDO::FETCH_ASSOC);
    $users = $conn->query(
        "SELECT nd.ma_nguoi_dung, nd.ho_ten, nd.ten_dang_nhap,
                CASE WHEN LOWER(REPLACE(REPLACE(nd.trang_thai, ' ', ''), '_', ''))
                    IN ('active', 'hoatdong', 'hoạtđộng', 'danghoatdong', 'đanghoạtđộng')
                    THEN 'ACTIVE' ELSE 'LOCKED' END AS trang_thai,
                nd.ma_vai_tro, vt.ten_vai_tro
         FROM nguoi_dung nd
         INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
         ORDER BY nd.ma_nguoi_dung"
    )->fetchAll(PDO::FETCH_ASSOC);
    $permissionRows = $conn->query(
        'SELECT ma_vai_tro, ma_CN AS ma_cn, quyen_C AS quyen_c, quyen_R AS quyen_r,
                quyen_U AS quyen_u, quyen_D AS quyen_d FROM phan_quyen'
    )->fetchAll(PDO::FETCH_ASSOC);
    $functions = $conn->query(
        'SELECT ma_CN AS ma_cn, ten_CN AS ten_cn FROM chuc_nang
         ORDER BY ma_CN'
    )->fetchAll(PDO::FETCH_ASSOC);
    $pending = $conn->query(
        "SELECT * FROM (
            SELECT b.ma_bom AS document_id, 'bom' AS document_type,
                   'Kế hoạch/BOM' AS document_type_name, b.ngay_tao AS created_at,
                   CONCAT(sp.ten_sp, ' · phiên bản ', b.version, ': ', COALESCE(b.ghi_chu, '')) AS description,
                   nd.ho_ten AS creator_name
            FROM bom b
            LEFT JOIN san_pham sp ON sp.ma_sp = b.ma_sp
            LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = b.nguoi_lap_bom
            WHERE LOWER(REPLACE(REPLACE(b.trang_thai, ' ', ''), '_', '')) IN ('chuaduyet', 'choduyet', 'pending')
            UNION ALL
            SELECT yc.ma_yeu_cau AS document_id, 'request' AS document_type,
                   'Kế hoạch sản xuất' AS document_type_name, yc.ngay_yeu_cau AS created_at,
                   yc.muc_dich AS description, nd.ho_ten AS creator_name
            FROM phieu_yeu_cau_san_xuat yc
            LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = yc.nguoi_lap_phieu
            WHERE LOWER(REPLACE(REPLACE(yc.trang_thai, ' ', ''), '_', '')) IN ('choduyet', 'pending', 'chờduyệt')
            UNION ALL
            SELECT lsx.ma_lenh, 'order', 'Yêu cầu tạo lệnh sản xuất',
                   lsx.ngay_tao, CONCAT('Số lượng yêu cầu: ', lsx.so_luong_xuat), nd.ho_ten
            FROM lenh_san_xuat lsx
            LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = lsx.ma_nguoi_dung
            WHERE LOWER(REPLACE(REPLACE(lsx.trang_thai, ' ', ''), '_', '')) IN ('choduyet', 'pending')
            UNION ALL
            SELECT pn.ma_phieu_nhap AS document_id, 'receipt' AS document_type,
                   'Phiếu nhập kho' AS document_type_name, pn.ngay_lap AS created_at,
                   pn.ly_do_nhap AS description, nd.ho_ten AS creator_name
            FROM phieu_nhap_kho pn
            LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = pn.nguoi_lap_phieu
            WHERE LOWER(REPLACE(REPLACE(pn.trang_thai, ' ', ''), '_', '')) IN ('choduyet', 'pending', 'chờduyệt')
            UNION ALL
            SELECT px.ma_phieu_xuat AS document_id, 'issue' AS document_type,
                   'Phiếu xuất kho' AS document_type_name, px.ngay_lap AS created_at,
                   px.ly_do_xuat AS description, nd.ho_ten AS creator_name
            FROM phieu_xuat_kho px
            LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = px.nguoi_lap_phieu
            WHERE LOWER(REPLACE(REPLACE(px.trang_thai, ' ', ''), '_', '')) IN ('choduyet', 'pending', 'chờduyệt')
        ) AS pending_documents
        ORDER BY created_at DESC"
    )->fetchAll(PDO::FETCH_ASSOC);
    $activityStmt = $conn->prepare(
        'SELECT log.hanh_dong, log.loai_doi_tuong AS document_type_name,
                log.ma_doi_tuong AS document_id, log.thoi_gian AS created_at,
                log.chi_tiet, nd.ho_ten AS actor_name
         FROM nhat_ky_hoat_dong log
         LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = log.ma_nguoi_dung
         WHERE log.ma_vai_tro = :role_id
         ORDER BY log.thoi_gian DESC, log.ma_nhat_ky DESC
         LIMIT 12'
    );
    $activityStmt->execute([':role_id' => $currentAdminRoleId]);
    $activity = $activityStmt->fetchAll(PDO::FETCH_ASSOC);

    $permissions = [];
    foreach ($permissionRows as $permission) {
        $grants = '';
        foreach (['quyen_c' => 'C', 'quyen_r' => 'R', 'quyen_u' => 'U', 'quyen_d' => 'D'] as $column => $letter) {
            if ((int) $permission[$column] === 1) {
                $grants .= $letter;
            }
        }
        $permissions[$permission['ma_vai_tro']][$permission['ma_cn']] = $grants;
    }

    $activeUsers = (int) $conn->query(
        "SELECT COUNT(*) FROM nguoi_dung
         WHERE LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', ''))
           IN ('active', 'hoatdong', 'hoạtđộng', 'danghoatdong', 'đanghoạtđộng')"
    )->fetchColumn();
    $activeOrders = (int) $conn->query(
        "SELECT COUNT(*) FROM lenh_san_xuat
         WHERE LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', ''))
           IN ('dangthuchien', 'đangthựchiện', 'inprogress')"
    )->fetchColumn();
    $totalOrders = (int) $conn->query('SELECT COUNT(*) FROM lenh_san_xuat')->fetchColumn();
    $pendingCount = (int) $conn->query(
        "SELECT
            (SELECT COUNT(*) FROM phieu_yeu_cau_san_xuat WHERE LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', '')) IN ('choduyet', 'pending', 'chờduyệt'))
            + (SELECT COUNT(*) FROM phieu_nhap_kho WHERE LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', '')) IN ('choduyet', 'pending', 'chờduyệt'))
            + (SELECT COUNT(*) FROM phieu_xuat_kho WHERE LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', '')) IN ('choduyet', 'pending', 'chờduyệt'))
            + (SELECT COUNT(*) FROM bom WHERE LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', '')) IN ('chuaduyet', 'choduyet', 'pending'))
            + (SELECT COUNT(*) FROM lenh_san_xuat WHERE LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', '')) IN ('choduyet', 'pending'))"
    )->fetchColumn();

    respond(200, [
        'csrf_token' => $_SESSION['admin_csrf_token'],
        'profile' => $profile,
        'roles' => $roles,
        'users' => $users,
        'functions' => $functions,
        'permissions' => $permissions,
        'pending' => $pending,
        'activity' => $activity,
        'stats' => [
            'active_users' => $activeUsers,
            'active_orders' => $activeOrders,
            'total_orders' => $totalOrders,
            'pending' => $pendingCount,
        ],
    ]);
} catch (PDOException $exception) {
    error_log('Admin API load error: ' . $exception->getMessage());
    respond(500, ['error' => 'Không thể tải dữ liệu quản trị. Hãy chạy admin/role_features_migration.sql và kiểm tra nhật ký PHP.']);
}
