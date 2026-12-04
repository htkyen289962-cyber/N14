<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// 1. Cho phép cả Quản đốc và NV Kế hoạch truy cập file này
if (!isset($_SESSION['vai_tro']) || !in_array($_SESSION['vai_tro'], ['quandoc', 'kehoach'])) {
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']);
    exit;
}

require_once '../../config/database.php'; 
$data = json_decode(file_get_contents("php://input"), true);
$action = $data['action'] ?? '';
$user_id = $_SESSION['user_id'];

try {
    // LẬP KẾ HOẠCH MỚI (DÀNH CHO NHÂN VIÊN KẾ HOẠCH)
    if ($action === 'add') {
        if ($_SESSION['vai_tro'] !== 'kehoach') {
            echo json_encode(['success' => false, 'message' => 'Chỉ Nhân viên kế hoạch mới được phép tạo kế hoạch']); exit;
        }

        $conn->beginTransaction();
        
        // Tự động sinh mã KHSX
        $maxId = $conn->query("SELECT MAX(CAST(SUBSTRING(ma_ke_hoach, 5) AS UNSIGNED)) FROM ke_hoach_san_xuat WHERE ma_ke_hoach LIKE 'KHSX%'")->fetchColumn();
        $ma_kh = 'KHSX' . str_pad(($maxId ? $maxId + 1 : 1), 3, '0', STR_PAD_LEFT);

        $stmt = $conn->prepare("INSERT INTO ke_hoach_san_xuat (ma_ke_hoach, ma_yeu_cau, nguoi_lap, thoi_gian_du_kien, ghi_chu, trang_thai) VALUES (?, ?, ?, ?, ?, 'Chờ duyệt')");
        $stmt->execute([$ma_kh, $data['ma_yeu_cau'], $user_id, $data['thoi_gian_du_kien'], $data['ghi_chu']]);

        $stmtCT = $conn->prepare("INSERT INTO chi_tiet_ke_hoach_san_xuat (ma_ke_hoach, ma_sp, ma_bom, so_luong_du_kien) VALUES (?, ?, ?, ?)");
        foreach ($data['items'] as $it) {
            $stmtCT->execute([$ma_kh, $it['ma_sp'], $it['ma_bom'], $it['so_luong']]);
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => "Đã lập kế hoạch sản xuất: $ma_kh thành công!"]);
    }

    // CẬP NHẬT & GỬI DUYỆT LẠI KẾ HOẠCH (KHI CHỜ DUYỆT HOẶC TỪ CHỐI)
    elseif ($action === 'update') {
        if ($_SESSION['vai_tro'] !== 'kehoach') {
            echo json_encode(['success' => false, 'message' => 'Chỉ Nhân viên kế hoạch mới được phép sửa kế hoạch']); exit;
        }

        $ma_ke_hoach = $data['ma_ke_hoach'] ?? '';
        if (empty($ma_ke_hoach) || empty($data['thoi_gian_du_kien']) || empty($data['items'])) {
            echo json_encode(['success' => false, 'message' => 'Dữ liệu cập nhật không hợp lệ']); exit;
        }

        $conn->beginTransaction();

        $stmtCheck = $conn->prepare("SELECT trang_thai FROM ke_hoach_san_xuat WHERE ma_ke_hoach = ? FOR UPDATE");
        $stmtCheck->execute([$ma_ke_hoach]);
        $trang_thai = $stmtCheck->fetchColumn();

        if (!$trang_thai) {
            $conn->rollBack();
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy kế hoạch']); exit;
        }

        if (!in_array($trang_thai, ['Chờ duyệt', 'Cho duyet', 'Từ chối', 'Tu choi'], true)) {
            $conn->rollBack();
            echo json_encode(['success' => false, 'message' => 'Chỉ có thể sửa kế hoạch ở trạng thái Chờ duyệt hoặc Từ chối']); exit;
        }

        $isRejected = in_array($trang_thai, ['Từ chối', 'Tu choi'], true);

        // Cập nhật thông tin chung, đưa trạng thái về Chờ duyệt và xóa thông tin từ chối cũ (nếu có)
        $stmtUpdate = $conn->prepare("
            UPDATE ke_hoach_san_xuat 
            SET thoi_gian_du_kien = ?, 
                ghi_chu = ?, 
                trang_thai = 'Chờ duyệt',
                nguoi_xu_ly = NULL,
                thoi_gian_xu_ly = NULL,
                ly_do_tu_choi = NULL
            WHERE ma_ke_hoach = ?
        ");
        $stmtUpdate->execute([$data['thoi_gian_du_kien'], $data['ghi_chu'] ?? '', $ma_ke_hoach]);

        // Cập nhật lại chi tiết sản phẩm & BOM
        $stmtDelCT = $conn->prepare("DELETE FROM chi_tiet_ke_hoach_san_xuat WHERE ma_ke_hoach = ?");
        $stmtDelCT->execute([$ma_ke_hoach]);

        $stmtCT = $conn->prepare("INSERT INTO chi_tiet_ke_hoach_san_xuat (ma_ke_hoach, ma_sp, ma_bom, so_luong_du_kien) VALUES (?, ?, ?, ?)");
        foreach ($data['items'] as $it) {
            $stmtCT->execute([$ma_ke_hoach, $it['ma_sp'], $it['ma_bom'], $it['so_luong']]);
        }

        $conn->commit();
        $msg = $isRejected
            ? "Đã sửa và gửi duyệt lại kế hoạch $ma_ke_hoach thành công!"
            : "Đã cập nhật thông tin kế hoạch $ma_ke_hoach thành công!";
        echo json_encode(['success' => true, 'message' => $msg]);
    }

    // XÓA KẾ HOẠCH (CHỈ KHI TRẠNG THÁI LÀ CHỜ DUYỆT HOẶC TỪ CHỐI)
    elseif ($action === 'delete') {
        if ($_SESSION['vai_tro'] !== 'kehoach') {
            echo json_encode(['success' => false, 'message' => 'Chỉ Nhân viên kế hoạch mới được phép xóa kế hoạch']); exit;
        }

        $ma_ke_hoach = $data['ma_ke_hoach'] ?? '';
        if (empty($ma_ke_hoach)) {
            echo json_encode(['success' => false, 'message' => 'Mã kế hoạch không hợp lệ']); exit;
        }

        $conn->beginTransaction();

        $stmtCheck = $conn->prepare("SELECT trang_thai FROM ke_hoach_san_xuat WHERE ma_ke_hoach = ? FOR UPDATE");
        $stmtCheck->execute([$ma_ke_hoach]);
        $trang_thai = $stmtCheck->fetchColumn();

        if (!$trang_thai) {
            $conn->rollBack();
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy kế hoạch']); exit;
        }

        if (!in_array($trang_thai, ['Chờ duyệt', 'Cho duyet', 'Từ chối', 'Tu choi'], true)) {
            $conn->rollBack();
            echo json_encode(['success' => false, 'message' => 'Chỉ có thể xóa kế hoạch ở trạng thái Chờ duyệt hoặc Từ chối']); exit;
        }

        $stmtDelCT = $conn->prepare("DELETE FROM chi_tiet_ke_hoach_san_xuat WHERE ma_ke_hoach = ?");
        $stmtDelCT->execute([$ma_ke_hoach]);

        $stmtDelKH = $conn->prepare("DELETE FROM ke_hoach_san_xuat WHERE ma_ke_hoach = ?");
        $stmtDelKH->execute([$ma_ke_hoach]);

        $conn->commit();
        echo json_encode(['success' => true, 'message' => "Đã xóa kế hoạch $ma_ke_hoach thành công!"]);
    }
    
    // DUYỆT / TỪ CHỐI KẾ HOẠCH (DÀNH CHO QUẢN ĐỐC)
    elseif (in_array($action, ['duyet', 'tuchoi'])) {
        if ($_SESSION['vai_tro'] !== 'quandoc') {
            echo json_encode(['success' => false, 'message' => 'Chỉ Quản đốc mới được phép duyệt/từ chối kế hoạch']); exit;
        }

        $ma_ke_hoach = $data['ma_ke_hoach'] ?? '';
        $ly_do = isset($data['ly_do']) && is_string($data['ly_do']) ? trim($data['ly_do']) : '';

        if (empty($ma_ke_hoach)) {
            echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ']); exit;
        }
        if ($action === 'tuchoi' && $ly_do === '') {
            echo json_encode(['success' => false, 'message' => 'Vui lòng nhập lý do từ chối']); exit;
        }
        $reasonLength = function_exists('mb_strlen') ? mb_strlen($ly_do, 'UTF-8') : strlen($ly_do);
        if ($action === 'tuchoi' && $reasonLength > 2000) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Lý do từ chối không được vượt quá 2000 ký tự']); exit;
        }

        $conn->beginTransaction();
        $stmtCheck = $conn->prepare("SELECT trang_thai FROM ke_hoach_san_xuat WHERE ma_ke_hoach = ? FOR UPDATE");
        $stmtCheck->execute([$ma_ke_hoach]);
        $currentStatus = strtolower(str_replace([' ', '_'], '', (string) $stmtCheck->fetchColumn()));
        if (!in_array($currentStatus, ['choduyet', 'chờduyệt'], true)) {
            $conn->rollBack();
            echo json_encode(['success' => false, 'message' => 'Kế hoạch đã được xử lý.']); exit;
        }

        $trang_thai = ($action === 'duyet') ? 'Đã duyệt' : 'Từ chối';
        $thoi_gian = date('Y-m-d H:i:s');

        $stmtUpdate = $conn->prepare("
            UPDATE ke_hoach_san_xuat 
            SET trang_thai = ?, nguoi_xu_ly = ?, thoi_gian_xu_ly = ?, ly_do_tu_choi = ? 
            WHERE ma_ke_hoach = ?
        ");
        $stmtUpdate->execute([$trang_thai, $user_id, $thoi_gian, $ly_do, $ma_ke_hoach]);

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Xử lý kế hoạch thành công']);
    }

} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>