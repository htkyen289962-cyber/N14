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
$action = $data['action'] ?? '';
$user_id = $_SESSION['user_id'];

try {
    $conn = new PDO("mysql:host=$sys_host;dbname=$sys_db;charset=utf8", $sys_user, $sys_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($action === 'add') {
        // Lấy mã lệnh từ payload gửi lên
        $ma_lenh = $data['ma_lenh']; 
        $ma_ke_hoach = $data['ma_ke_hoach'];
        $ma_bom = $data['ma_bom'];
        $so_luong = $data['so_luong'];
        
        // Kiểm tra trùng mã lệnh
        $check = $conn->prepare("SELECT COUNT(*) FROM lenh_san_xuat WHERE ma_lenh = ?");
        $check->execute([$ma_lenh]);
        if ($check->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => "Mã lệnh sản xuất '$ma_lenh' đã tồn tại."]); exit;
        }

        // Lấy ma_yeu_cau từ kế hoạch để thỏa mãn khóa ngoại
        $stmtYC = $conn->prepare("SELECT ma_yeu_cau FROM ke_hoach_san_xuat WHERE ma_ke_hoach = ? AND trang_thai = 'Đã duyệt'");
        $stmtYC->execute([$ma_ke_hoach]);
        $ma_yeu_cau = $stmtYC->fetchColumn();
        
        if (!$ma_yeu_cau) {
            echo json_encode(['success' => false, 'message' => 'Kế hoạch không tồn tại hoặc chưa được duyệt.']); exit;
        }

        $conn->beginTransaction();

        // 1. Tạo lệnh sản xuất
        $stmtInsert = $conn->prepare("
            INSERT INTO lenh_san_xuat (ma_lenh, so_luong_xuat, ngay_bat_dau, han_hoan_thanh, trang_thai, ma_bom, ma_nguoi_dung, ma_yeu_cau, ma_ke_hoach)
            VALUES (?, ?, ?, ?, 'Chờ duyệt', ?, ?, ?, ?)
        ");
        $stmtInsert->execute([
            $ma_lenh, $so_luong, $data['ngay_bd'], $data['ngay_kt'], $ma_bom, $user_id, $ma_yeu_cau, $ma_ke_hoach
        ]);

        // 2. Tính toán vật tư
        $stmtBom = $conn->prepare("SELECT ma_vat_tu, dinh_luong FROM chi_tiet_bom WHERE ma_bom = ?");
        $stmtBom->execute([$ma_bom]);
        $bom_items = $stmtBom->fetchAll(PDO::FETCH_ASSOC);

        $stmtCT = $conn->prepare("INSERT INTO chi_tiet_lenh_san_xuat (ma_lenh, ma_vat_tu, so_luong_can_cap) VALUES (?, ?, ?)");
        foreach ($bom_items as $item) {
            $sl_can = floatval($item['dinh_luong']) * floatval($so_luong);
            $stmtCT->execute([$ma_lenh, $item['ma_vat_tu'], $sl_can]);
        }

        $conn->commit();
        echo json_encode([
            'success' => true,
            'message' => "Đã tạo lệnh sản xuất $ma_lenh. Lệnh đang chờ Admin/Giám đốc phê duyệt."
        ]);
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