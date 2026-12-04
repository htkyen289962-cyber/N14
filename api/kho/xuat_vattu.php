<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

require_once '../../config/database.php';
$data = json_decode(file_get_contents("php://input"), true);
$action = $_GET['action'] ?? ($data['action'] ?? '');

try {
    if ($action === 'list') {
        $stmt = $conn->query("
            SELECT p.ma_phieu_xuat, p.ngay_lap, p.loai_xuat, p.trang_thai, p.ma_lenh, k.ten_kho, nd.ho_ten as nguoi_lap
            FROM phieu_xuat_kho p
            JOIN kho k ON p.ma_kho = k.ma_kho
            JOIN nguoi_dung nd ON p.nguoi_lap_phieu = nd.ma_nguoi_dung
            WHERE p.loai_xuat = 'Xuat san xuat'
            ORDER BY p.ngay_lap DESC
        ");
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } 
    elseif ($action === 'create_info') {
        $kho = $conn->query("SELECT ma_kho, ten_kho FROM kho WHERE trang_thai = 'Hoat dong' AND ma_loai_kho = 'LK01'")->fetchAll(PDO::FETCH_ASSOC);
        $lenh = $conn->query("SELECT ma_lenh FROM lenh_san_xuat WHERE trang_thai IN ('Chờ thực hiện', 'Đang thực hiện')")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'kho' => $kho, 'lenh' => $lenh]);
    }
    elseif ($action === 'materials' && isset($_GET['ma_lenh']) && isset($_GET['ma_kho'])) {
        $stmt = $conn->prepare("
            SELECT ct.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, ct.so_luong_can_cap,
                   IFNULL((SELECT so_luong_ton FROM ton_kho_vat_tu WHERE ma_vat_tu = ct.ma_vat_tu AND ma_kho = ?), 0) as ton_kho
            FROM chi_tiet_lenh_san_xuat ct
            JOIN vat_tu v ON ct.ma_vat_tu = v.ma_vat_tu
            WHERE ct.ma_lenh = ?
        ");
        $stmt->execute([$_GET['ma_kho'], $_GET['ma_lenh']]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }
    elseif ($action === 'detail' && isset($_GET['ma_phieu'])) {
        $stmt = $conn->prepare("
            SELECT ct.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, ct.so_luong_xuat, ct.so_luong_thuc_xuat
            FROM chi_tiet_phieu_xuat_vat_tu ct
            JOIN vat_tu v ON ct.ma_vat_tu = v.ma_vat_tu
            WHERE ct.ma_phieu_xuat = ?
        ");
        $stmt->execute([$_GET['ma_phieu']]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }
    else {
        if (!is_array($data)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Dữ liệu gửi lên không hợp lệ.']);
            exit;
        }

        if ($data['action'] === 'add') {
            $ma_kho = trim((string) ($data['ma_kho'] ?? ''));
            $ma_lenh = trim((string) ($data['ma_lenh'] ?? ''));
            $items = $data['items'] ?? null;
            if ($ma_kho === '' || $ma_lenh === '' || !is_array($items) || !$items) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Vui lòng chọn kho, lệnh và ít nhất một vật tư.']);
                exit;
            }

            $conn->beginTransaction();

            $warehouseStmt = $conn->prepare(
                "SELECT ma_kho FROM kho WHERE ma_kho = ? AND ma_loai_kho = 'LK01'
                 AND trang_thai = 'Hoat dong' FOR UPDATE"
            );
            $warehouseStmt->execute([$ma_kho]);
            if (!$warehouseStmt->fetchColumn()) {
                throw new Exception('Kho vật tư không tồn tại hoặc đang ngừng hoạt động.');
            }

            $orderStmt = $conn->prepare(
                "SELECT ma_lenh FROM lenh_san_xuat
                 WHERE ma_lenh = ? AND trang_thai IN ('Chờ thực hiện', 'Đang thực hiện') FOR UPDATE"
            );
            $orderStmt->execute([$ma_lenh]);
            if (!$orderStmt->fetchColumn()) {
                throw new Exception('Lệnh không còn ở trạng thái có thể xuất vật tư.');
            }

            $requirementsStmt = $conn->prepare(
                'SELECT ma_vat_tu, so_luong_can_cap FROM chi_tiet_lenh_san_xuat WHERE ma_lenh = ?'
            );
            $requirementsStmt->execute([$ma_lenh]);
            $requirements = [];
            foreach ($requirementsStmt->fetchAll(PDO::FETCH_ASSOC) as $requirement) {
                $requirements[$requirement['ma_vat_tu']] = (float) $requirement['so_luong_can_cap'];
            }
            if (!$requirements) {
                throw new Exception('Lệnh chưa có định mức vật tư để xuất.');
            }

            $preparedItems = [];
            $seenMaterials = [];
            $issuedStmt = $conn->prepare(
                "SELECT COALESCE(SUM(ct.so_luong_thuc_xuat), 0)
                 FROM chi_tiet_phieu_xuat_vat_tu ct
                 INNER JOIN phieu_xuat_kho px ON px.ma_phieu_xuat = ct.ma_phieu_xuat
                 WHERE px.ma_lenh = :order_id AND px.loai_xuat = 'Xuat san xuat'
                   AND px.trang_thai IN ('Chờ duyệt', 'Đã duyệt')
                   AND ct.ma_vat_tu = :material_id"
            );
            foreach ($items as $item) {
                if (!is_array($item)) {
                    throw new Exception('Dòng vật tư không hợp lệ.');
                }
                $materialId = trim((string) ($item['ma_vat_tu'] ?? ''));
                $quantity = $item['thuc_xuat'] ?? null;
                $quantityText = is_scalar($quantity) ? (string) $quantity : '';
                if ($materialId === '' || isset($seenMaterials[$materialId])
                    || !isset($requirements[$materialId])
                    || !preg_match('/^\d+(?:\.\d{1,3})?$/', $quantityText)
                    || !is_finite((float) $quantityText) || (float) $quantityText <= 0) {
                    throw new Exception('Vật tư hoặc số lượng thực xuất không hợp lệ.');
                }

                $issuedStmt->execute([':order_id' => $ma_lenh, ':material_id' => $materialId]);
                $alreadyIssued = (float) $issuedStmt->fetchColumn();
                $remainingRequirement = $requirements[$materialId] - $alreadyIssued;
                if ((float) $quantityText > $remainingRequirement) {
                    throw new Exception('Số lượng xuất vượt nhu cầu còn lại của vật tư ' . $materialId . '.');
                }

                $seenMaterials[$materialId] = true;
                $preparedItems[] = [
                    'material_id' => $materialId,
                    'requested' => $requirements[$materialId],
                    'actual' => (float) $quantityText,
                ];
            }

            // Cấp mã PX
            $maxId = $conn->query("SELECT MAX(CAST(SUBSTRING(ma_phieu_xuat, 3) AS UNSIGNED)) FROM phieu_xuat_kho WHERE ma_phieu_xuat LIKE 'PX%'")->fetchColumn();
            $ma_phieu = 'PX' . str_pad(($maxId ? $maxId + 1 : 1), 3, '0', STR_PAD_LEFT);
            
            $stmtP = $conn->prepare("INSERT INTO phieu_xuat_kho (ma_phieu_xuat, loai_xuat, ly_do_xuat, trang_thai, ma_lenh, ma_kho, nguoi_lap_phieu) VALUES (?, 'Xuat san xuat', ?, 'Chờ duyệt', ?, ?, ?)");
            $stmtP->execute([$ma_phieu, $data['ghi_chu'] ?? null, $ma_lenh, $ma_kho, $_SESSION['user_id']]);
            
            $stmtCT = $conn->prepare("INSERT INTO chi_tiet_phieu_xuat_vat_tu (ma_phieu_xuat, ma_vat_tu, so_luong_xuat, so_luong_thuc_xuat) VALUES (?, ?, ?, ?)");
            foreach ($preparedItems as $item) {
                $stmtCT->execute([$ma_phieu, $item['material_id'], $item['requested'], $item['actual']]);
            }
            $conn->commit();
            echo json_encode(['success' => true, 'message' => "Đã lập phiếu xuất: $ma_phieu"]);
        }
        elseif ($data['action'] === 'approve') {
            $conn->beginTransaction();
            $ma_phieu = $data['ma_phieu'];
            
            // Check status & get kho
            $stmtChk = $conn->prepare("SELECT trang_thai, ma_kho FROM phieu_xuat_kho WHERE ma_phieu_xuat = ? FOR UPDATE");
            $stmtChk->execute([$ma_phieu]);
            $phieu = $stmtChk->fetch(PDO::FETCH_ASSOC);
            
            if (!$phieu || $phieu['trang_thai'] !== 'Chờ duyệt') throw new Exception("Phiếu không hợp lệ hoặc đã được xử lý.");
            $ma_kho = $phieu['ma_kho'];

            // Trừ tồn kho
            $stmtItems = $conn->prepare(
                'SELECT ma_vat_tu, so_luong_xuat, so_luong_thuc_xuat FROM chi_tiet_phieu_xuat_vat_tu
                 WHERE ma_phieu_xuat = ? ORDER BY ma_vat_tu'
            );
            $stmtItems->execute([$ma_phieu]);
            $stmtUpd = $conn->prepare(
                'UPDATE ton_kho_vat_tu SET so_luong_ton = so_luong_ton - ?
                 WHERE ma_kho = ? AND ma_vat_tu = ? AND so_luong_ton >= ?'
            );
            $stmtCheckTon = $conn->prepare(
                'SELECT so_luong_ton FROM ton_kho_vat_tu
                 WHERE ma_kho = ? AND ma_vat_tu = ? FOR UPDATE'
            );

            $approvalItems = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
            if (!$approvalItems) {
                throw new Exception('Phiếu không có vật tư để xuất.');
            }
            foreach ($approvalItems as $item) {
                $quantity = $item['so_luong_thuc_xuat'];
                if (!is_numeric($quantity) || !is_finite((float) $quantity) || (float) $quantity <= 0
                    || (float) $quantity > (float) $item['so_luong_xuat']) {
                    throw new Exception('Số lượng thực xuất phải lớn hơn 0 và không vượt số lượng yêu cầu.');
                }
                $stmtCheckTon->execute([$ma_kho, $item['ma_vat_tu']]);
                $ton = $stmtCheckTon->fetchColumn();
                if ($ton === false || (float) $ton < (float) $quantity) {
                    throw new Exception("Vật tư " . $item['ma_vat_tu'] . " không đủ tồn kho để xuất!");
                }
                $stmtUpd->execute([$quantity, $ma_kho, $item['ma_vat_tu'], $quantity]);
                if ($stmtUpd->rowCount() === 0) {
                    throw new Exception('Tồn kho đã thay đổi; hãy tải lại và kiểm tra phiếu.');
                }
            }

            // Cập nhật phiếu
            $conn->prepare("UPDATE phieu_xuat_kho SET trang_thai = 'Đã duyệt', nguoi_duyet_phieu = ? WHERE ma_phieu_xuat = ?")->execute([$_SESSION['user_id'], $ma_phieu]);
            $conn->commit();
            echo json_encode(['success' => true, 'message' => "Đã duyệt và trừ tồn kho!"]);
        }
        elseif ($data['action'] === 'reject') {
            $reason = isset($data['reason']) && is_string($data['reason']) ? trim($data['reason']) : '';
            $reasonLength = function_exists('mb_strlen') ? mb_strlen($reason, 'UTF-8') : strlen($reason);
            if ($reason === '' || $reasonLength > 2000) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Vui lòng nhập lý do từ chối, tối đa 2000 ký tự.']);
                exit;
            }
            $stmt = $conn->prepare("UPDATE phieu_xuat_kho SET trang_thai = 'Từ chối', nguoi_duyet_phieu = ?, ly_do_tu_choi = ? WHERE ma_phieu_xuat = ? AND trang_thai = 'Chờ duyệt'");
            $stmt->execute([$_SESSION['user_id'], $reason, $data['ma_phieu'] ?? '']);
            if ($stmt->rowCount() === 0) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Phiếu đã được xử lý hoặc không còn tồn tại.']);
                exit;
            }
            echo json_encode(['success' => true, 'message' => "Đã từ chối phiếu."]);
        }
    }
} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>