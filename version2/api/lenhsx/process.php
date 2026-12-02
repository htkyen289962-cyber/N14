<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

require_once '../../config/database.php';
$sys_host = $db_host ?? $servername ?? $host ?? '127.0.0.1';
$sys_db   = $db_name ?? $dbname ?? $database ?? 'htql_sanxuat';
$sys_user = $db_user ?? $username ?? $user ?? 'root';
$sys_pass = $db_pass ?? $password ?? $pass ?? '';

$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Dữ liệu gửi lên không hợp lệ.']);
    exit;
}
$action = $data['action'] ?? '';
$user_id = $_SESSION['user_id'];

try {
    $conn = new PDO("mysql:host=$sys_host;dbname=$sys_db;charset=utf8", $sys_user, $sys_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($action === 'add') {
        $ma_lenh = trim((string) ($data['ma_lenh'] ?? ''));
        $ma_ke_hoach = trim((string) ($data['ma_ke_hoach'] ?? ''));
        $ma_sp = trim((string) ($data['ma_sp'] ?? ''));
        $ma_bom = trim((string) ($data['ma_bom'] ?? ''));
        $so_luong = $data['so_luong'] ?? null;
        $so_luong_text = is_scalar($so_luong) ? (string) $so_luong : '';

        $reject = function ($statusCode, $message) use ($conn) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            http_response_code($statusCode);
            echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
            exit;
        };

        if ($ma_lenh === '' || strlen($ma_lenh) > 20 || $ma_ke_hoach === ''
            || $ma_sp === '' || $ma_bom === ''
            || !preg_match('/^\d+(?:\.\d{1,3})?$/', $so_luong_text)
            || !is_finite((float) $so_luong_text)
            || (float) $so_luong_text <= 0
            || (float) $so_luong_text > 999999999999.999) {
            $reject(422, 'Thông tin lệnh hoặc số lượng sản xuất không hợp lệ.');
        }

        $conn->beginTransaction();

        $planStmt = $conn->prepare(
            "SELECT ma_yeu_cau FROM ke_hoach_san_xuat
             WHERE ma_ke_hoach = ? AND trang_thai = 'Đã duyệt' FOR UPDATE"
        );
        $planStmt->execute([$ma_ke_hoach]);
        $ma_yeu_cau = $planStmt->fetchColumn();
        if (!$ma_yeu_cau) {
            $reject(409, 'Kế hoạch không tồn tại hoặc chưa được duyệt.');
        }

        $requestLockStmt = $conn->prepare(
            "SELECT ma_yeu_cau FROM phieu_yeu_cau_san_xuat
             WHERE ma_yeu_cau = ? AND trang_thai IN ('Đã tiếp nhận', 'Đã duyệt') FOR UPDATE"
        );
        $requestLockStmt->execute([$ma_yeu_cau]);
        if (!$requestLockStmt->fetchColumn()) {
            $reject(409, 'Yêu cầu sản xuất chưa được phòng kế hoạch tiếp nhận.');
        }

        $planLineStmt = $conn->prepare(
            'SELECT COALESCE(SUM(so_luong_du_kien), 0)
             FROM chi_tiet_ke_hoach_san_xuat
             WHERE ma_ke_hoach = ? AND ma_sp = ? AND ma_bom = ?'
        );
        $planLineStmt->execute([$ma_ke_hoach, $ma_sp, $ma_bom]);
        $plannedQuantity = (float) $planLineStmt->fetchColumn();
        if ($plannedQuantity <= 0) {
            $reject(422, 'Sản phẩm và BOM không thuộc kế hoạch đã chọn.');
        }

        $existingOrdersStmt = $conn->prepare(
            "SELECT COALESCE(SUM(so_luong_xuat), 0)
             FROM lenh_san_xuat
             WHERE ma_ke_hoach = ? AND ma_bom = ?
               AND LOWER(REPLACE(REPLACE(trang_thai, ' ', ''), '_', ''))
                   NOT IN ('hủy', 'huy', 'từchối', 'tuchoi')"
        );
        $existingOrdersStmt->execute([$ma_ke_hoach, $ma_bom]);
        $alreadyOrdered = (float) $existingOrdersStmt->fetchColumn();
        $requestQuantityStmt = $conn->prepare(
            'SELECT COALESCE(SUM(so_luong_xuat), 0)
             FROM chi_tiet_phieu_yeu_cau_san_xuat
             WHERE ma_yeu_cau = ? AND ma_sp = ?'
        );
        $requestQuantityStmt->execute([$ma_yeu_cau, $ma_sp]);
        $requestQuantity = (float) $requestQuantityStmt->fetchColumn();

        $requestOrdersStmt = $conn->prepare(
            "SELECT COALESCE(SUM(lsx.so_luong_xuat), 0)
             FROM lenh_san_xuat lsx
             INNER JOIN bom ON bom.ma_bom = lsx.ma_bom
             WHERE lsx.ma_yeu_cau = ? AND bom.ma_sp = ?
               AND LOWER(REPLACE(REPLACE(lsx.trang_thai, ' ', ''), '_', ''))
                   NOT IN ('hủy', 'huy', 'từchối', 'tuchoi')"
        );
        $requestOrdersStmt->execute([$ma_yeu_cau, $ma_sp]);
        $alreadyOrderedForRequest = (float) $requestOrdersStmt->fetchColumn();
        $remainingPlanQuantity = max(0, $plannedQuantity - $alreadyOrdered);
        $remainingRequestQuantity = max(0, $requestQuantity - $alreadyOrderedForRequest);
        if ($requestQuantity <= 0
            || round((float) $so_luong_text, 3) > round($remainingPlanQuantity, 3)
            || round((float) $so_luong_text, 3) > round($remainingRequestQuantity, 3)) {
            $remaining = min($remainingPlanQuantity, $remainingRequestQuantity);
            $reject(422, 'Số lượng vượt kế hoạch; số lượng còn có thể lập lệnh là ' . $remaining . '.');
        }

        $check = $conn->prepare('SELECT COUNT(*) FROM lenh_san_xuat WHERE ma_lenh = ?');
        $check->execute([$ma_lenh]);
        if ($check->fetchColumn() > 0) {
            $reject(409, "Mã lệnh sản xuất '$ma_lenh' đã tồn tại.");
        }

        // 1. Tạo lệnh sản xuất
        $stmtInsert = $conn->prepare("
            INSERT INTO lenh_san_xuat (ma_lenh, so_luong_xuat, ngay_bat_dau, han_hoan_thanh, trang_thai, ma_bom, ma_nguoi_dung, ma_yeu_cau, ma_ke_hoach)
            VALUES (?, ?, ?, ?, 'Chờ thực hiện', ?, ?, ?, ?)
        ");
        $stmtInsert->execute([
            $ma_lenh, $so_luong, $data['ngay_bd'], $data['ngay_kt'], $ma_bom, $user_id, $ma_yeu_cau, $ma_ke_hoach
        ]);

        // 2. Tính toán vật tư
        $stmtBom = $conn->prepare("SELECT ma_vat_tu, dinh_luong FROM chi_tiet_bom WHERE ma_bom = ?");
        $stmtBom->execute([$ma_bom]);
        $bom_items = $stmtBom->fetchAll(PDO::FETCH_ASSOC);
        if (!$bom_items) {
            $reject(422, 'BOM đã chọn chưa có định mức vật tư để lập lệnh.');
        }

        $stmtCT = $conn->prepare("INSERT INTO chi_tiet_lenh_san_xuat (ma_lenh, ma_vat_tu, so_luong_can_cap) VALUES (?, ?, ?)");
        foreach ($bom_items as $item) {
            $sl_can = floatval($item['dinh_luong']) * floatval($so_luong);
            $stmtCT->execute([$ma_lenh, $item['ma_vat_tu'], $sl_can]);
        }

        $conn->commit();
        echo json_encode([
            'success' => true,
            'message' => "Đã tạo lệnh sản xuất $ma_lenh từ kế hoạch đã duyệt. Xuất đủ vật tư trước khi bắt đầu."
        ]);
    }
    elseif ($action === 'update_status') {
        $ma_lenh = trim((string) ($data['ma_lenh'] ?? ''));
        $targetStatus = trim((string) ($data['trang_thai'] ?? ''));
        if ($ma_lenh === '' || !in_array($targetStatus, ['Đang thực hiện', 'Tạm dừng'], true)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Trạng thái lệnh không hợp lệ.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $conn->beginTransaction();
        $failStatus = function ($statusCode, $message) use ($conn) {
            if ($conn->inTransaction()) $conn->rollBack();
            http_response_code($statusCode);
            echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
            exit;
        };
        $statusStmt = $conn->prepare(
            "SELECT trang_thai FROM lenh_san_xuat WHERE ma_lenh = ? FOR UPDATE"
        );
        $statusStmt->execute([$ma_lenh]);
        $currentStatus = (string) $statusStmt->fetchColumn();
        $normalizedStatus = strtolower(str_replace([' ', '_'], '', $currentStatus));
        if ($targetStatus === 'Tạm dừng' && !in_array($normalizedStatus, ['đangthựchiện', 'dangthuchien', 'inprogress'], true)) {
            $failStatus(409, 'Chỉ được tạm dừng lệnh đang thực hiện.');
        }
        if ($targetStatus === 'Đang thực hiện'
            && !in_array($normalizedStatus, ['chothuchien', 'chờthựchiện', 'tạmngưng', 'tamngung', 'tạmdừng', 'paused'], true)) {
            $failStatus(409, 'Lệnh không ở trạng thái chờ thực hiện hoặc tạm dừng.');
        }

        if ($targetStatus === 'Đang thực hiện') {
            $requirementsCountStmt = $conn->prepare('SELECT COUNT(*) FROM chi_tiet_lenh_san_xuat WHERE ma_lenh = ?');
            $requirementsCountStmt->execute([$ma_lenh]);
            if ((int) $requirementsCountStmt->fetchColumn() === 0) {
                $failStatus(409, 'Lệnh chưa có định mức vật tư; không thể bắt đầu sản xuất.');
            }
            $materialsStmt = $conn->prepare(
                "SELECT COUNT(*) FROM chi_tiet_lenh_san_xuat required
                 WHERE required.ma_lenh = ?
                   AND required.so_luong_can_cap > (
                       SELECT COALESCE(SUM(issued.so_luong_thuc_xuat), 0)
                       FROM chi_tiet_phieu_xuat_vat_tu issued
                       INNER JOIN phieu_xuat_kho issue ON issue.ma_phieu_xuat = issued.ma_phieu_xuat
                       WHERE issue.ma_lenh = required.ma_lenh
                         AND issue.loai_xuat = 'Xuat san xuat'
                         AND issue.trang_thai = 'Đã duyệt'
                         AND issued.ma_vat_tu = required.ma_vat_tu
                   )"
            );
            $materialsStmt->execute([$ma_lenh]);
            if ((int) $materialsStmt->fetchColumn() > 0) {
                $failStatus(409, 'Chưa xuất đủ vật tư theo định mức của lệnh. Không thể chuyển sang Đang thực hiện.');
            }
        }

        $conn->prepare("UPDATE lenh_san_xuat SET trang_thai = ? WHERE ma_lenh = ?")
            ->execute([$targetStatus, $ma_lenh]);
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Đã cập nhật trạng thái lệnh thành ' . $targetStatus . '.'], JSON_UNESCAPED_UNICODE);
    }
    elseif ($action === 'cancel') {
        $ma_lenh = $data['ma_lenh'];
        // Kiểm tra ràng buộc
        $sqlCheck = "
            SELECT 
                (SELECT COUNT(*) FROM tien_do_san_xuat WHERE ma_lenh = ?) +
                (SELECT COUNT(*) FROM phieu_xuat_kho WHERE ma_lenh = ?) +
                (SELECT COUNT(*) FROM phieu_nhap_kho WHERE ma_lenh = ?) AS is_started
        ";
        $stmtCheck = $conn->prepare($sqlCheck);
        $stmtCheck->execute([$ma_lenh, $ma_lenh, $ma_lenh]);
        
        if ($stmtCheck->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'Lệnh đã phát sinh tiến độ hoặc giao dịch kho, không thể hủy.']);
            exit;
        }

        $conn->prepare("UPDATE lenh_san_xuat SET trang_thai = 'Hủy' WHERE ma_lenh = ?")->execute([$ma_lenh]);
        echo json_encode(['success' => true, 'message' => 'Đã hủy lệnh sản xuất.']);
    }
} catch (PDOException $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()]);
}
?>