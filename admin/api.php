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
require_once '../includes/auto_code.php';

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

if ($method === 'GET' && isset($_GET['employee_id'])) {
    $employeeId = is_string($_GET['employee_id']) ? trim($_GET['employee_id']) : '';
    if ($employeeId === '') {
        respond(422, ['error' => 'Mã nhân viên không hợp lệ.']);
    }

    try {
        $employeeStmt = $conn->prepare(
            "SELECT nd.ma_nguoi_dung, nd.ho_ten, nd.ten_dang_nhap, nd.so_dien_thoai,
                    nd.ngay_tao, nd.ma_vai_tro, nd.trang_thai, vt.ten_vai_tro,
                    CASE WHEN LOWER(REPLACE(REPLACE(nd.trang_thai, ' ', ''), '_', ''))
                        IN ('active', 'hoatdong', 'hoạtđộng', 'danghoatdong', 'đanghoạtđộng')
                        THEN 'Đang hoạt động' ELSE 'Đã khóa' END AS account_status
             FROM nguoi_dung nd
             INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
             WHERE nd.ma_nguoi_dung = :employee_id AND nd.ma_vai_tro <> 'VT01'"
        );
        $employeeStmt->execute([':employee_id' => $employeeId]);
        $employee = $employeeStmt->fetch(PDO::FETCH_ASSOC);
        if (!$employee) {
            respond(404, ['error' => 'Không tìm thấy nhân viên.']);
        }

        $assignmentsStmt = $conn->prepare(
            "SELECT lsx.ma_lenh AS item_id, sp.ten_sp AS item_name,
                    lsx.so_luong_xuat AS quantity, sp.don_vi_tinh AS unit,
                    CONCAT('Trạng thái: ', lsx.trang_thai, ' · Nhận lúc: ',
                           DATE_FORMAT(tn.nhan_luc, '%d/%m/%Y %H:%i')) AS note
             FROM tiep_nhan_lenh_san_xuat tn
             INNER JOIN lenh_san_xuat lsx ON lsx.ma_lenh = tn.ma_lenh
             LEFT JOIN bom ON bom.ma_bom = lsx.ma_bom
             LEFT JOIN san_pham sp ON sp.ma_sp = bom.ma_sp
             WHERE tn.ma_nguoi_dung = :employee_id
               AND tn.trang_thai = 'ACCEPTED'
               AND LOWER(REPLACE(REPLACE(lsx.trang_thai, ' ', ''), '_', ''))
                   IN ('dangthuchien', 'đangthựchiện', 'inprogress')
             ORDER BY tn.nhan_luc DESC"
        );
        $assignmentsStmt->execute([':employee_id' => $employeeId]);

        $fields = [
            ['label' => 'Mã nhân viên', 'value' => $employee['ma_nguoi_dung']],
            ['label' => 'Họ tên', 'value' => $employee['ho_ten']],
            ['label' => 'Tên đăng nhập', 'value' => $employee['ten_dang_nhap']],
            ['label' => 'Số điện thoại', 'value' => $employee['so_dien_thoai']],
            ['label' => 'Vai trò', 'value' => $employee['ten_vai_tro']],
            ['label' => 'Trạng thái tài khoản', 'value' => $employee['account_status']],
            ['label' => 'Ngày tạo tài khoản', 'value' => $employee['ngay_tao']],
        ];
        respond(200, [
            'document' => ['title' => 'Thông tin nhân viên ' . $employee['ho_ten']],
            'fields' => $fields,
            'items' => $assignmentsStmt->fetchAll(PDO::FETCH_ASSOC),
            'items_title' => 'Lệnh sản xuất đang được giao',
        ]);
    } catch (Throwable $exception) {
        error_log('Admin employee detail API error: ' . $exception->getMessage());
        respond(500, ['error' => 'Không thể tải thông tin nhân viên. Hãy kiểm tra nhật ký lỗi PHP.']);
    }
}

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
        if ($action === 'create_product_category') {
            $categoryName = post_value($payload, 'category_name');
            $categoryNameLength = function_exists('mb_strlen')
                ? mb_strlen($categoryName, 'UTF-8')
                : strlen($categoryName);

            if ($categoryName === '' || $categoryNameLength > 100) {
                respond(422, ['error' => 'Vui lòng nhập tên loại sản phẩm hợp lệ.']);
            }

            $conn->beginTransaction();
            $categoryId = next_auto_code($conn, 'product_category');
            $insertCategory = $conn->prepare(
                'INSERT INTO loai_san_pham (ma_loai_sp, ten_loai_sp)
                 VALUES (:category_id, :category_name)'
            );
            $insertCategory->execute([
                ':category_id' => $categoryId,
                ':category_name' => $categoryName,
            ]);
            record_role_activity(
                $conn,
                (string) $_SESSION['user_id'],
                $currentAdminRoleId,
                'CREATE',
                'product_category',
                $categoryId,
                'Admin thêm loại sản phẩm ' . $categoryName . '.'
            );
            $conn->commit();
            respond(201, [
                'message' => 'Đã thêm loại sản phẩm ' . $categoryId . '.',
                'category' => [
                    'ma_loai_sp' => $categoryId,
                    'ten_loai_sp' => $categoryName,
                ],
            ]);
        }

        if ($action === 'create_product') {
            $productName = post_value($payload, 'product_name');
            $unit = post_value($payload, 'unit');
            $categoryId = post_value($payload, 'category_id');
            $productNameLength = function_exists('mb_strlen')
                ? mb_strlen($productName, 'UTF-8')
                : strlen($productName);
            $unitLength = function_exists('mb_strlen')
                ? mb_strlen($unit, 'UTF-8')
                : strlen($unit);

            if ($productName === '' || $productNameLength > 150 || $unit === ''
                || $unitLength > 30 || $categoryId === '') {
                respond(422, ['error' => 'Vui lòng nhập tên, đơn vị tính và loại sản phẩm hợp lệ.']);
            }

            $categoryStmt = $conn->prepare(
                'SELECT ma_loai_sp FROM loai_san_pham WHERE ma_loai_sp = :category_id'
            );
            $categoryStmt->execute([':category_id' => $categoryId]);
            if (!$categoryStmt->fetchColumn()) {
                respond(422, ['error' => 'Loại sản phẩm đã chọn không tồn tại.']);
            }

            $conn->beginTransaction();
            $productId = next_auto_code($conn, 'product');
            $insertProduct = $conn->prepare(
                'INSERT INTO san_pham (ma_sp, ten_sp, don_vi_tinh, ma_loai_sp)
                 VALUES (:product_id, :product_name, :unit, :category_id)'
            );
            $insertProduct->execute([
                ':product_id' => $productId,
                ':product_name' => $productName,
                ':unit' => $unit,
                ':category_id' => $categoryId,
            ]);
            record_role_activity(
                $conn,
                (string) $_SESSION['user_id'],
                $currentAdminRoleId,
                'CREATE',
                'product',
                $productId,
                'Admin thêm sản phẩm ' . $productName . '.'
            );
            $conn->commit();
            respond(201, [
                'message' => 'Đã thêm sản phẩm ' . $productId . '.',
                'product' => [
                    'ma_sp' => $productId,
                    'ten_sp' => $productName,
                    'don_vi_tinh' => $unit,
                ],
            ]);
        }

        if ($action === 'create_request') {
            $purpose = post_value($payload, 'purpose');
            $dueDate = post_value($payload, 'due_date');
            $items = $payload['items'] ?? null;
            if ($purpose === '' || $dueDate === '' || !is_array($items) || count($items) === 0) {
                respond(422, ['error' => 'Vui lòng nhập mục đích, hạn hoàn thành và ít nhất một sản phẩm.']);
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
                respond(422, ['error' => 'Ngày cần hoàn thành không hợp lệ.']);
            }

            $validItems = [];
            foreach ($items as $item) {
                if (!is_array($item)) {
                    respond(422, ['error' => 'Danh sách sản phẩm không hợp lệ.']);
                }
                $productId = post_value($item, 'product_id');
                $quantity = $item['quantity'] ?? null;
                $note = post_value($item, 'note');
                $noteLength = function_exists('mb_strlen') ? mb_strlen($note, 'UTF-8') : strlen($note);
                if ($productId === '' || !is_numeric($quantity) || (float) $quantity <= 0
                    || $noteLength > 500) {
                    respond(422, ['error' => 'Sản phẩm hoặc số lượng trong yêu cầu không hợp lệ.']);
                }
                $productStmt = $conn->prepare('SELECT ma_sp FROM san_pham WHERE ma_sp = :product_id');
                $productStmt->execute([':product_id' => $productId]);
                if (!$productStmt->fetchColumn()) {
                    respond(422, ['error' => 'Sản phẩm ' . $productId . ' không tồn tại.']);
                }
                $validItems[] = [
                    'product_id' => $productId,
                    'quantity' => (float) $quantity,
                    'note' => $note,
                ];
            }

            $conn->beginTransaction();
            $maxId = $conn->query(
                "SELECT MAX(CAST(SUBSTRING(ma_yeu_cau, 3) AS UNSIGNED))
                 FROM phieu_yeu_cau_san_xuat WHERE ma_yeu_cau LIKE 'YC%'"
            )->fetchColumn();
            $requestId = 'YC' . str_pad((int) $maxId + 1, 3, '0', STR_PAD_LEFT);
            $insertRequest = $conn->prepare(
                'INSERT INTO phieu_yeu_cau_san_xuat
                    (ma_yeu_cau, ngay_yeu_cau, ngay_can_hoan_thanh, muc_dich, trang_thai,
                     nguoi_lap_phieu, nguoi_duyet_phieu)
                 VALUES (:request_id, CURDATE(), :due_date, :purpose, :status,
                         :creator, NULL)'
            );
            $insertRequest->execute([
                ':request_id' => $requestId,
                ':due_date' => $dueDate,
                ':purpose' => $purpose,
                ':status' => 'Chờ duyệt',
                ':creator' => (string) $_SESSION['user_id'],
            ]);
            $insertItem = $conn->prepare(
                'INSERT INTO chi_tiet_phieu_yeu_cau_san_xuat
                    (so_luong_xuat, ghi_chu, ma_yeu_cau, ma_sp)
                 VALUES (:quantity, :note, :request_id, :product_id)'
            );
            foreach ($validItems as $item) {
                $insertItem->execute([
                    ':quantity' => number_format($item['quantity'], 3, '.', ''),
                    ':note' => $item['note'],
                    ':request_id' => $requestId,
                    ':product_id' => $item['product_id'],
                ]);
            }
            record_role_activity(
                $conn,
                (string) $_SESSION['user_id'],
                $currentAdminRoleId,
                'CREATE',
                'production_request',
                $requestId,
                'Giám đốc/Admin tạo yêu cầu sản xuất.'
            );
            $conn->commit();
            respond(201, ['message' => 'Đã tạo yêu cầu sản xuất ' . $requestId . ' và gửi đến Nhân viên Kế hoạch.']);
        }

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
            $reason = trim(post_value($payload, 'reason'));
            $documentTables = [
                'request' => ['table' => 'phieu_yeu_cau_san_xuat', 'id' => 'ma_yeu_cau', 'reviewer' => 'nguoi_duyet_phieu', 'pending' => ['choduyet', 'pending', 'chờduyệt']],
                'receipt' => ['table' => 'phieu_nhap_kho', 'id' => 'ma_phieu_nhap', 'reviewer' => 'nguoi_duyet_phieu', 'pending' => ['choduyet', 'pending', 'chờduyệt']],
                'issue' => ['table' => 'phieu_xuat_kho', 'id' => 'ma_phieu_xuat', 'reviewer' => 'nguoi_duyet_phieu', 'pending' => ['choduyet', 'pending', 'chờduyệt']],
                'bom' => ['table' => 'bom', 'id' => 'ma_bom', 'reviewer' => 'nguoi_duyet_bom', 'pending' => ['chuaduyet', 'choduyet', 'pending']],
                'order' => ['table' => 'lenh_san_xuat', 'id' => 'ma_lenh', 'reviewer' => null, 'pending' => ['choduyet', 'pending', 'chờduyệt']],
            ];

            if (!isset($documentTables[$documentType]) || $documentId === '' || !in_array($decision, ['approve', 'reject'], true)) {
                respond(422, ['error' => 'Phiếu cần xử lý không hợp lệ.']);
            }
            $reasonLength = function_exists('mb_strlen') ? mb_strlen($reason, 'UTF-8') : strlen($reason);
            if ($decision === 'reject' && ($reason === '' || $reasonLength > 2000)) {
                respond(422, ['error' => 'Vui lòng nhập lý do từ chối, tối đa 2000 ký tự.']);
            }

            $table = $documentTables[$documentType]['table'];
            $idColumn = $documentTables[$documentType]['id'];
            $reviewerColumn = $documentTables[$documentType]['reviewer'];
            $pendingStatuses = implode("', '", $documentTables[$documentType]['pending']);
            $newStatus = $decision === 'reject'
                ? 'Từ chối'
                : ($documentType === 'order' ? 'Chờ thực hiện' : 'Đã duyệt');
            $reviewerUpdate = $reviewerColumn ? ", `$reviewerColumn` = :reviewer" : '';
            $reviewStmt = $conn->prepare(
                "UPDATE `$table` SET trang_thai = :status, ly_do_tu_choi = :reason$reviewerUpdate
                 WHERE `$idColumn` = :document_id
                   AND LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', ''))
                       IN ('$pendingStatuses')"
            );
            $reviewParameters = [
                ':status' => $newStatus,
                ':reason' => $decision === 'reject' ? $reason : null,
                ':document_id' => $documentId,
            ];
            if ($reviewerColumn) {
                $reviewParameters[':reviewer'] = (string) $_SESSION['user_id'];
            }
            $conn->beginTransaction();

            if ($decision === 'approve' && in_array($documentType, ['receipt', 'issue'], true)) {
                $isReceipt = $documentType === 'receipt';
                $documentStmt = $conn->prepare(
                    $isReceipt
                        ? 'SELECT trang_thai, ma_kho, loai_nhap FROM phieu_nhap_kho WHERE ma_phieu_nhap = :document_id FOR UPDATE'
                        : 'SELECT trang_thai, ma_kho, loai_xuat FROM phieu_xuat_kho WHERE ma_phieu_xuat = :document_id FOR UPDATE'
                );
                $documentStmt->execute([':document_id' => $documentId]);
                $warehouseDocument = $documentStmt->fetch(PDO::FETCH_ASSOC);
                $warehouseStatus = strtolower(str_replace([' ', '_'], '', (string) ($warehouseDocument['trang_thai'] ?? '')));
                if (!$warehouseDocument || !in_array($warehouseStatus, $documentTables[$documentType]['pending'], true)) {
                    $conn->rollBack();
                    respond(409, ['error' => 'Phiếu đã được xử lý hoặc không còn tồn tại.']);
                }

                $warehouseType = $isReceipt ? $warehouseDocument['loai_nhap'] : $warehouseDocument['loai_xuat'];
                if ($isReceipt) {
                    if ($warehouseType === 'Nhap mua') {
                        $detailTable = 'chi_tiet_phieu_nhap_vat_tu';
                        $detailIdColumn = 'ma_vat_tu';
                        $stockTable = 'ton_kho_vat_tu';
                    } elseif ($warehouseType === 'Nhap thanh pham') {
                        $detailTable = 'chi_tiet_phieu_nhap_san_pham';
                        $detailIdColumn = 'ma_sp';
                        $stockTable = 'ton_kho_san_pham';
                    } else {
                        $conn->rollBack();
                        respond(422, ['error' => 'Loại phiếu nhập chưa được hỗ trợ cập nhật tồn kho.']);
                    }
                } else {
                    if ($warehouseType === 'Xuat san xuat') {
                        $detailTable = 'chi_tiet_phieu_xuat_vat_tu';
                        $detailIdColumn = 'ma_vat_tu';
                        $stockTable = 'ton_kho_vat_tu';
                    } elseif ($warehouseType === 'Xuat ban giao') {
                        $detailTable = 'chi_tiet_phieu_xuat_san_pham';
                        $detailIdColumn = 'ma_sp';
                        $stockTable = 'ton_kho_san_pham';
                    } else {
                        $conn->rollBack();
                        respond(422, ['error' => 'Loại phiếu xuất chưa được hỗ trợ cập nhật tồn kho.']);
                    }
                }

                $quantityColumn = !$isReceipt && $warehouseType === 'Xuat ban giao'
                    ? 'so_luong_xuat'
                    : 'so_luong_thuc_xuat';
                $requestedColumn = !$isReceipt ? ', so_luong_xuat AS requested' : '';
                $itemsStmt = $conn->prepare(
                    "SELECT `$detailIdColumn` AS item_id, `$quantityColumn` AS quantity$requestedColumn
                     FROM `$detailTable` WHERE " .
                    ($isReceipt ? 'ma_phieu_nhap' : 'ma_phieu_xuat') .
                    ' = :document_id ORDER BY `' . $detailIdColumn . '`'
                );
                $itemsStmt->execute([':document_id' => $documentId]);
                $warehouseItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
                if (!$warehouseItems) {
                    $conn->rollBack();
                    respond(422, ['error' => 'Phiếu không có dòng hàng để cập nhật tồn kho.']);
                }

                foreach ($warehouseItems as $item) {
                    $quantity = (float) $item['quantity'];
                    if (!is_finite($quantity) || $quantity <= 0) {
                        $conn->rollBack();
                        respond(422, ['error' => 'Số lượng trên phiếu phải lớn hơn 0.']);
                    }
                    if (!$isReceipt && $quantity > (float) $item['requested']) {
                        $conn->rollBack();
                        respond(422, ['error' => 'Số lượng xuất vượt số lượng được yêu cầu cho mặt hàng ' . $item['item_id'] . '.']);
                    }

                    if ($isReceipt) {
                        $stockStmt = $conn->prepare(
                            "INSERT INTO `$stockTable` (ma_kho, `$detailIdColumn`, so_luong_ton)
                             VALUES (:warehouse_id, :item_id, :quantity)
                             ON DUPLICATE KEY UPDATE so_luong_ton = so_luong_ton + VALUES(so_luong_ton)"
                        );
                        $stockStmt->execute([
                            ':warehouse_id' => $warehouseDocument['ma_kho'],
                            ':item_id' => $item['item_id'],
                            ':quantity' => $quantity,
                        ]);
                        continue;
                    }

                    $stockStmt = $conn->prepare(
                        "SELECT so_luong_ton FROM `$stockTable`
                         WHERE ma_kho = :warehouse_id AND `$detailIdColumn` = :item_id FOR UPDATE"
                    );
                    $stockStmt->execute([
                        ':warehouse_id' => $warehouseDocument['ma_kho'],
                        ':item_id' => $item['item_id'],
                    ]);
                    $stock = $stockStmt->fetchColumn();
                    if ($stock === false || (float) $stock < $quantity) {
                        $conn->rollBack();
                        respond(409, ['error' => 'Tồn kho không đủ cho mặt hàng ' . $item['item_id'] . '.']);
                    }

                    $updateStockStmt = $conn->prepare(
                        "UPDATE `$stockTable` SET so_luong_ton = so_luong_ton - :quantity
                         WHERE ma_kho = :warehouse_id AND `$detailIdColumn` = :item_id
                           AND so_luong_ton >= :minimum_stock"
                    );
                    $updateStockStmt->execute([
                        ':quantity' => $quantity,
                        ':warehouse_id' => $warehouseDocument['ma_kho'],
                        ':item_id' => $item['item_id'],
                        ':minimum_stock' => $quantity,
                    ]);
                    if ($updateStockStmt->rowCount() === 0) {
                        $conn->rollBack();
                        respond(409, ['error' => 'Tồn kho đã thay đổi; hãy tải lại và kiểm tra phiếu.']);
                    }
                }
            }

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
    } catch (Throwable $exception) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        if ($exception instanceof PDOException
            && in_array($action, ['create_product', 'create_product_category'], true)
            && $exception->getCode() === '23000'
            && isset($exception->errorInfo[1]) && (int) $exception->errorInfo[1] === 1062) {
            $duplicateMessage = $action === 'create_product_category'
                ? 'Mã loại sản phẩm đã tồn tại.'
                : 'Mã sản phẩm đã tồn tại.';
            respond(409, ['error' => $duplicateMessage]);
        }
        error_log('Admin API database error: ' . $exception->getMessage());
        respond(500, ['error' => 'Không thể lưu thay đổi. Hãy kiểm tra nhật ký lỗi PHP và các migration cơ sở dữ liệu đã được áp dụng.']);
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
    $products = $conn->query(
        'SELECT ma_sp, ten_sp, don_vi_tinh FROM san_pham ORDER BY ten_sp'
    )->fetchAll(PDO::FETCH_ASSOC);
    $productCategories = $conn->query(
        'SELECT ma_loai_sp, ten_loai_sp FROM loai_san_pham ORDER BY ten_loai_sp'
    )->fetchAll(PDO::FETCH_ASSOC);
    $pending = $conn->query(
        "SELECT * FROM (
            SELECT b.ma_bom AS document_id, 'bom' AS document_type,
                   'Định mức BOM' AS document_type_name, b.ngay_tao AS created_at,
                   CONCAT(sp.ten_sp, ' · phiên bản ', b.version, ': ', COALESCE(b.ghi_chu, '')) AS description,
                   nd.ho_ten AS creator_name, b.trang_thai AS status
            FROM bom b
            LEFT JOIN san_pham sp ON sp.ma_sp = b.ma_sp
            LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = b.nguoi_lap_bom
            WHERE LOWER(REPLACE(REPLACE(b.trang_thai, ' ', ''), '_', '')) IN ('chuaduyet', 'choduyet', 'pending')
            UNION ALL
            SELECT lsx.ma_lenh AS document_id, 'order' AS document_type,
                   'Yêu cầu tạo lệnh sản xuất' AS document_type_name,
                   lsx.ngay_tao AS created_at, CONCAT('Số lượng yêu cầu: ', lsx.so_luong_xuat) AS description,
                   nd.ho_ten AS creator_name, lsx.trang_thai AS status
            FROM lenh_san_xuat lsx
            LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = lsx.ma_nguoi_dung
            WHERE LOWER(REPLACE(REPLACE(lsx.trang_thai, ' ', ''), '_', '')) IN ('choduyet', 'pending')
            UNION ALL
            SELECT pn.ma_phieu_nhap AS document_id, 'receipt' AS document_type,
                   'Phiếu nhập kho' AS document_type_name, pn.ngay_lap AS created_at,
                   pn.ly_do_nhap AS description, nd.ho_ten AS creator_name, pn.trang_thai AS status
            FROM phieu_nhap_kho pn
            LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = pn.nguoi_lap_phieu
            WHERE LOWER(REPLACE(REPLACE(pn.trang_thai, ' ', ''), '_', '')) IN ('choduyet', 'pending', 'chờduyệt')
            UNION ALL
            SELECT px.ma_phieu_xuat AS document_id, 'issue' AS document_type,
                   'Phiếu xuất kho' AS document_type_name, px.ngay_lap AS created_at,
                   px.ly_do_xuat AS description, nd.ho_ten AS creator_name, px.trang_thai AS status
            FROM phieu_xuat_kho px
            LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = px.nguoi_lap_phieu
            WHERE LOWER(REPLACE(REPLACE(px.trang_thai, ' ', ''), '_', '')) IN ('choduyet', 'pending', 'chờduyệt')
        ) AS pending_documents
        ORDER BY created_at DESC"
    )->fetchAll(PDO::FETCH_ASSOC);
    $approvalHistory = $conn->query(
        "SELECT * FROM (
            SELECT yc.ma_yeu_cau AS document_id, 'request' AS document_type,
                   'Yêu cầu sản xuất' AS document_type_name, yc.ngay_yeu_cau AS created_at,
                   yc.muc_dich AS description, creator.ho_ten AS creator_name,
                   reviewer.ho_ten AS reviewer_name, yc.trang_thai AS status
            FROM phieu_yeu_cau_san_xuat yc
            LEFT JOIN nguoi_dung creator ON creator.ma_nguoi_dung = yc.nguoi_lap_phieu
            LEFT JOIN nguoi_dung reviewer ON reviewer.ma_nguoi_dung = yc.nguoi_duyet_phieu
            WHERE LOWER(REPLACE(REPLACE(yc.trang_thai, ' ', ''), '_', ''))
                IN ('daduyet', 'đãduyệt', 'approved', 'datiepnhan', 'đãtiếpnhận', 'tuchoi', 'từchối', 'rejected')
            UNION ALL
            SELECT kh.ma_ke_hoach AS document_id, 'plan' AS document_type,
                   'Kế hoạch sản xuất' AS document_type_name,
                   COALESCE(kh.thoi_gian_xu_ly, kh.ngay_lap) AS created_at,
                   kh.ghi_chu AS description, creator.ho_ten AS creator_name,
                   reviewer.ho_ten AS reviewer_name, kh.trang_thai AS status
            FROM ke_hoach_san_xuat kh
            LEFT JOIN nguoi_dung creator ON creator.ma_nguoi_dung = kh.nguoi_lap
            LEFT JOIN nguoi_dung reviewer ON reviewer.ma_nguoi_dung = kh.nguoi_xu_ly
            WHERE LOWER(REPLACE(REPLACE(kh.trang_thai, ' ', ''), '_', ''))
                IN ('daduyet', 'đãduyệt', 'approved', 'tuchoi', 'từchối', 'rejected')
            UNION ALL
            SELECT b.ma_bom AS document_id, 'bom' AS document_type,
                   'Định mức BOM' AS document_type_name, b.ngay_tao AS created_at,
                   CONCAT(sp.ten_sp, ' · phiên bản ', b.version, ': ', COALESCE(b.ghi_chu, '')) AS description,
                   creator.ho_ten AS creator_name, reviewer.ho_ten AS reviewer_name,
                   b.trang_thai AS status
            FROM bom b
            LEFT JOIN san_pham sp ON sp.ma_sp = b.ma_sp
            LEFT JOIN nguoi_dung creator ON creator.ma_nguoi_dung = b.nguoi_lap_bom
            LEFT JOIN nguoi_dung reviewer ON reviewer.ma_nguoi_dung = b.nguoi_duyet_bom
            WHERE LOWER(REPLACE(REPLACE(b.trang_thai, ' ', ''), '_', ''))
                IN ('daduyet', 'đãduyệt', 'approved', 'tuchoi', 'từchối', 'rejected')
            UNION ALL
            SELECT lsx.ma_lenh AS document_id, 'order' AS document_type,
                   'Lệnh sản xuất' AS document_type_name, lsx.ngay_tao AS created_at,
                   CONCAT('Số lượng yêu cầu: ', lsx.so_luong_xuat) AS description,
                   creator.ho_ten AS creator_name, NULL AS reviewer_name, lsx.trang_thai AS status
            FROM lenh_san_xuat lsx
            LEFT JOIN nguoi_dung creator ON creator.ma_nguoi_dung = lsx.ma_nguoi_dung
            WHERE LOWER(REPLACE(REPLACE(lsx.trang_thai, ' ', ''), '_', ''))
                IN ('daduyet', 'đãduyệt', 'approved', 'chothuchien', 'chờthựchiện', 'tuchoi', 'từchối', 'rejected')
            UNION ALL
            SELECT pn.ma_phieu_nhap AS document_id, 'receipt' AS document_type,
                   'Phiếu nhập kho' AS document_type_name, pn.ngay_lap AS created_at,
                   pn.ly_do_nhap AS description, creator.ho_ten AS creator_name,
                   reviewer.ho_ten AS reviewer_name, pn.trang_thai AS status
            FROM phieu_nhap_kho pn
            LEFT JOIN nguoi_dung creator ON creator.ma_nguoi_dung = pn.nguoi_lap_phieu
            LEFT JOIN nguoi_dung reviewer ON reviewer.ma_nguoi_dung = pn.nguoi_duyet_phieu
            WHERE LOWER(REPLACE(REPLACE(pn.trang_thai, ' ', ''), '_', ''))
                IN ('daduyet', 'đãduyệt', 'approved', 'tuchoi', 'từchối', 'rejected')
            UNION ALL
            SELECT px.ma_phieu_xuat AS document_id, 'issue' AS document_type,
                   'Phiếu xuất kho' AS document_type_name, px.ngay_lap AS created_at,
                   px.ly_do_xuat AS description, creator.ho_ten AS creator_name,
                   reviewer.ho_ten AS reviewer_name, px.trang_thai AS status
            FROM phieu_xuat_kho px
            LEFT JOIN nguoi_dung creator ON creator.ma_nguoi_dung = px.nguoi_lap_phieu
            LEFT JOIN nguoi_dung reviewer ON reviewer.ma_nguoi_dung = px.nguoi_duyet_phieu
            WHERE LOWER(REPLACE(REPLACE(px.trang_thai, ' ', ''), '_', ''))
                IN ('daduyet', 'đãduyệt', 'approved', 'tuchoi', 'từchối', 'rejected')
        ) AS approval_history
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
    $runningOrders = $conn->query(
        "SELECT lsx.ma_lenh, lsx.so_luong_xuat AS quantity,
                lsx.han_hoan_thanh AS due_date, lsx.trang_thai,
                sp.ten_sp, sp.don_vi_tinh
         FROM lenh_san_xuat lsx
         LEFT JOIN bom ON bom.ma_bom = lsx.ma_bom
         LEFT JOIN san_pham sp ON sp.ma_sp = bom.ma_sp
         WHERE LOWER(REPLACE(REPLACE(lsx.trang_thai, ' ', ''), '_', ''))
           IN ('dangthuchien', 'đangthựchiện', 'inprogress')
         ORDER BY (lsx.han_hoan_thanh IS NULL), lsx.han_hoan_thanh, lsx.ma_lenh"
    )->fetchAll(PDO::FETCH_ASSOC);
    $activeOrders = count($runningOrders);
    $totalOrders = (int) $conn->query('SELECT COUNT(*) FROM lenh_san_xuat')->fetchColumn();
    $pendingCount = (int) $conn->query(
        "SELECT
            (SELECT COUNT(*) FROM phieu_nhap_kho WHERE LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', '')) IN ('choduyet', 'pending', 'chờduyệt'))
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
        'products' => $products,
        'product_categories' => $productCategories,
        'permissions' => $permissions,
        'pending' => $pending,
        'approval_history' => $approvalHistory,
        'running_orders' => $runningOrders,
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
    respond(500, ['error' => 'Không thể tải dữ liệu quản trị. Hãy chạy sql/20261120_000315_role_features_migration.sql và kiểm tra nhật ký PHP.']);
}
