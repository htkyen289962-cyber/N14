<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']);
    exit;
}

require_once '../../auth/config/database.php';
$data = json_decode(file_get_contents("php://input"), true);

$ma_ke_hoach = $data['ma_ke_hoach'] ?? '';
$action = $data['action'] ?? '';
$ly_do = $data['ly_do'] ?? '';
$nguoi_xu_ly = $_SESSION['user_id'];

if (empty($ma_ke_hoach) || !in_array($action, ['duyet', 'tuchoi'])) {
    echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ']);
    exit;
}

if ($action === 'tuchoi' && trim($ly_do) === '') {
    echo json_encode(['success' => false, 'message' => 'Vui lòng nhập lý do từ chối']);
    exit;
}

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    
    // Kiểm tra trạng thái hiện tại
    $stmtCheck = $pdo->prepare("SELECT trang_thai FROM ke_hoach_san_xuat WHERE ma_ke_hoach = ?");
    $stmtCheck->execute([$ma_ke_hoach]);
    $trang_thai_hien_tai = $stmtCheck->fetchColumn();

    if ($trang_thai_hien_tai !== 'Cho duyet') {
        echo json_encode(['success' => false, 'message' => 'Kế hoạch này đã được xử lý trước đó.']);
        exit;
    }

    // Cập nhật trạng thái
    $trang_thai_moi = ($action === 'duyet') ? 'Da duyet' : 'Tu choi';
    $thoi_gian = date('Y-m-d H:i:s');

    $stmtUpdate = $pdo->prepare("
        UPDATE ke_hoach_san_xuat 
        SET trang_thai = ?, nguoi_xu_ly = ?, thoi_gian_xu_ly = ?, ly_do_tu_choi = ? 
        WHERE ma_ke_hoach = ?
    ");
    $stmtUpdate->execute([$trang_thai_moi, $nguoi_xu_ly, $thoi_gian, $ly_do, $ma_ke_hoach]);

    echo json_encode(['success' => true, 'message' => 'Xử lý thành công']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi CSDL: ' . $e->getMessage()]);
}
?>