<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']);
    exit;
}

require_once '../../config/database.php';

// Lấy mã người dùng của quản đốc đang đăng nhập (tùy biến session của dự án bạn)
$currentUserId = $_SESSION['ma_nguoi_dung'] ?? $_SESSION['user_id'] ?? '';

try {
    // Chỉ lấy kế hoạch "Chờ duyệt" HOẶC kế hoạch "Đã duyệt" do chính quản đốc này tiếp nhận
    $sql = "SELECT kh.*, nd.ho_ten AS nguoi_lap
            FROM ke_hoach_san_xuat kh
            LEFT JOIN nguoi_dung nd ON kh.nguoi_lap = nd.ma_nguoi_dung
            WHERE kh.trang_thai = 'Chờ duyệt'
               OR (kh.trang_thai = 'Đã duyệt' AND kh.nguoi_xu_ly = ?)
            ORDER BY kh.ngay_lap DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$currentUserId]);
    $list = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Tính thống kê khớp với danh sách hiển thị của quản đốc này
    $choDuyet = 0;
    $daDuyet = 0;
    foreach ($list as $item) {
        if ($item['trang_thai'] === 'Chờ duyệt') $choDuyet++;
        if ($item['trang_thai'] === 'Đã duyệt') $daDuyet++;
    }

    echo json_encode([
        'success' => true,
        'stats' => [
            'tong_so' => count($list),
            'cho_duyet' => $choDuyet,
            'da_duyet' => $daDuyet
        ],
        'data' => $list
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}