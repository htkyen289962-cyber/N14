<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// Chỉ Nhân viên kế hoạch được lập kế hoạch tại API này.
// Việc phê duyệt kế hoạch được thực hiện bởi Quản trị viên (đại diện Giám đốc) qua admin/api.php.
if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'kehoach') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']);
    exit;
}

require_once '../../config/database.php'; 
$data = json_decode(file_get_contents("php://input"), true);
$action = $data['action'] ?? '';
$user_id = $_SESSION['user_id'];

try {
    // LẬP KẾ HOẠCH MỚI HOẶC SỬA KẾ HOẠCH BỊ TỪ CHỐI
    if ($action === 'add' || $action === 'resubmit') {
        if (empty($data['ma_yeu_cau']) || empty($data['thoi_gian_du_kien'])
            || empty($data['items']) || !is_array($data['items'])) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Vui lòng nhập yêu cầu, hạn hoàn thành và sản phẩm kế hoạch hợp lệ.']);
            exit;
        }

        $conn->beginTransaction();
        $requestStmt = $conn->prepare("SELECT ma_yeu_cau FROM phieu_yeu_cau_san_xuat WHERE ma_yeu_cau = ? AND trang_thai IN ('Đã tiếp nhận', 'Đã duyệt') FOR UPDATE");
        $requestStmt->execute([$data['ma_yeu_cau']]);
        if (!$requestStmt->fetchColumn()) {
            throw new Exception('Yêu cầu sản xuất không tồn tại hoặc chưa được phòng kế hoạch tiếp nhận.');
        }

        if ($action === 'resubmit') {
            $ma_kh = trim((string) ($data['ma_ke_hoach'] ?? ''));
            $planStmt = $conn->prepare("SELECT ma_yeu_cau FROM ke_hoach_san_xuat WHERE ma_ke_hoach = ? AND nguoi_lap = ? AND trang_thai = 'Từ chối' FOR UPDATE");
            $planStmt->execute([$ma_kh, $user_id]);
            $existingRequest = $planStmt->fetchColumn();
            if (!$existingRequest || $existingRequest !== $data['ma_yeu_cau']) {
                throw new Exception('Chỉ người lập mới được sửa kế hoạch bị từ chối, và không được đổi yêu cầu gốc.');
            }
            $conn->prepare("DELETE FROM chi_tiet_ke_hoach_san_xuat WHERE ma_ke_hoach = ?")->execute([$ma_kh]);
            $conn->prepare("
                UPDATE ke_hoach_san_xuat
                SET thoi_gian_du_kien = ?, ghi_chu = ?, trang_thai = 'Chờ duyệt',
                    nguoi_xu_ly = NULL, thoi_gian_xu_ly = NULL, ly_do_tu_choi = NULL
                WHERE ma_ke_hoach = ?
            ")->execute([$data['thoi_gian_du_kien'], $data['ghi_chu'] ?? null, $ma_kh]);
        } else {
            $maxId = $conn->query("SELECT MAX(CAST(SUBSTRING(ma_ke_hoach, 5) AS UNSIGNED)) FROM ke_hoach_san_xuat WHERE ma_ke_hoach LIKE 'KHSX%'")->fetchColumn();
            $ma_kh = 'KHSX' . str_pad(($maxId ? $maxId + 1 : 1), 3, '0', STR_PAD_LEFT);
            $stmt = $conn->prepare("INSERT INTO ke_hoach_san_xuat (ma_ke_hoach, ma_yeu_cau, nguoi_lap, thoi_gian_du_kien, ghi_chu, trang_thai) VALUES (?, ?, ?, ?, ?, 'Chờ duyệt')");
            $stmt->execute([$ma_kh, $data['ma_yeu_cau'], $user_id, $data['thoi_gian_du_kien'], $data['ghi_chu'] ?? null]);
        }

        $requestLinesStmt = $conn->prepare(
            'SELECT ma_sp, so_luong_xuat FROM chi_tiet_phieu_yeu_cau_san_xuat WHERE ma_yeu_cau = ?'
        );
        $requestLinesStmt->execute([$data['ma_yeu_cau']]);
        $requestQuantities = [];
        foreach ($requestLinesStmt->fetchAll(PDO::FETCH_ASSOC) as $requestLine) {
            $requestQuantities[$requestLine['ma_sp']] = (float) $requestLine['so_luong_xuat'];
        }
        $plannedQuantities = [];
        $stmtCT = $conn->prepare("INSERT INTO chi_tiet_ke_hoach_san_xuat (ma_ke_hoach, ma_sp, ma_bom, so_luong_du_kien) VALUES (?, ?, ?, ?)");
        foreach ($data['items'] as $it) {
            if (!is_array($it) || empty($it['ma_sp']) || empty($it['ma_bom'])
                || !isset($it['so_luong']) || !preg_match('/^\d+(?:\.\d{1,3})?$/', (string) $it['so_luong'])
                || (float) $it['so_luong'] <= 0 || !isset($requestQuantities[$it['ma_sp']])) {
                throw new Exception('Dòng sản phẩm trong kế hoạch không hợp lệ.');
            }
            $plannedQuantities[$it['ma_sp']] = ($plannedQuantities[$it['ma_sp']] ?? 0) + (float) $it['so_luong'];
            if ($plannedQuantities[$it['ma_sp']] > $requestQuantities[$it['ma_sp']]) {
                throw new Exception('Số lượng kế hoạch vượt số lượng yêu cầu cho sản phẩm ' . $it['ma_sp'] . '.');
            }
            $bomStmt = $conn->prepare("
                SELECT ma_bom FROM bom
                WHERE ma_bom = ? AND ma_sp = ? AND trang_thai = 'Đã duyệt'
                  AND (ngay_het_hieu_luc IS NULL OR ngay_het_hieu_luc >= CURDATE())
            ");
            $bomStmt->execute([$it['ma_bom'], $it['ma_sp']]);
            if (!$bomStmt->fetchColumn()) {
                throw new Exception('BOM đã chọn không được duyệt hoặc không thuộc sản phẩm.');
            }
            $stmtCT->execute([$ma_kh, $it['ma_sp'], $it['ma_bom'], $it['so_luong']]);
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => $action === 'resubmit'
            ? "Đã cập nhật kế hoạch $ma_kh và gửi duyệt lại."
            : "Đã lập kế hoạch sản xuất: $ma_kh thành công!"], JSON_UNESCAPED_UNICODE);
    }

    else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Thao tác không hợp lệ. Việc duyệt kế hoạch thuộc quyền Quản trị viên (đại diện Giám đốc).']);
    }

} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>