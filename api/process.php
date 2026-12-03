<?php
require_once 'require_manager_action.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $action = $_POST['action'];
    $ma_nguoi_dung = (string) $_SESSION['user_id'];

    // 1.1 TẠO LỆNH SẢN XUẤT
    if ($action == 'create') {
        $ma_lenh = $_POST['ma_lenh'];
        $so_luong_xuat = $_POST['so_luong_xuat'];
        $ngay_bat_dau = $_POST['ngay_bat_dau'];
        $han_hoan_thanh = $_POST['han_hoan_thanh'];
        $ma_bom = $_POST['ma_bom'];
        $ma_yeu_cau = $_POST['ma_yeu_cau'];

        $sql = "INSERT INTO lenh_san_xuat (ma_lenh, so_luong_xuat, ngay_bat_dau, han_hoan_thanh, trang_thai, ma_bom, ma_nguoi_dung, ma_yeu_cau) 
                VALUES (?, ?, ?, ?, 'Chờ duyệt', ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if ($stmt->execute([$ma_lenh, $so_luong_xuat, $ngay_bat_dau, $han_hoan_thanh, $ma_bom, $ma_nguoi_dung, $ma_yeu_cau])) {
            echo "Tạo lệnh sản xuất thành công!";
        } else {
            echo "Lỗi: Không thể tạo lệnh.";
        }
    }

    // 1.2 CẬP NHẬT TRẠNG THÁI LỆNH
    elseif ($action == 'update_status') {
        $ma_lenh = $_POST['ma_lenh'];
        $raw_status = trim((string) ($_POST['trang_thai'] ?? ''));

        $statusMap = [
            'Dang thuc hien' => 'Đang thực hiện',
            'Đang thực hiện' => 'Đang thực hiện',
            'Hoan thanh'     => 'Hoàn thành',
            'Hoàn thành'     => 'Hoàn thành',
            'Huy'            => 'Hủy',
            'Hủy'            => 'Hủy',
        ];

        if (!isset($statusMap[$raw_status])) {
            http_response_code(422);
            exit('Trạng thái lệnh không hợp lệ.');
        }

        $trang_thai = $statusMap[$raw_status];

        $checkStmt = $conn->prepare("SELECT trang_thai FROM lenh_san_xuat WHERE ma_lenh = ?");
        $checkStmt->execute([$ma_lenh]);
        $currentStatus = strtolower(str_replace([' ', '_'], '', (string) $checkStmt->fetchColumn()));
        if ($currentStatus === '' || in_array($currentStatus, ['choduyet', 'chờduyệt', 'pending'], true)) {
            http_response_code(409);
            exit('Lệnh phải được Admin phê duyệt trước khi cập nhật.');
        }

        $sql = "UPDATE lenh_san_xuat SET trang_thai = ? WHERE ma_lenh = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt->execute([$trang_thai, $ma_lenh])) {
            echo "Cập nhật trạng thái lệnh thành công!";
        } else {
            echo "Lỗi cập nhật trạng thái.";
        }
    }

    // 1.3 TÍNH NHU CẦU VẬT TƯ (Dựa trên BOM)
    elseif ($action == 'tinh_nhu_cau') {
        $ma_lenh = $_POST['ma_lenh'];
        
        // Lấy số lượng cần sản xuất và mã BOM từ lệnh
        $stmtLenh = $conn->prepare("SELECT so_luong_xuat, ma_bom FROM lenh_san_xuat WHERE ma_lenh = ?");
        $stmtLenh->execute([$ma_lenh]);
        $lenh = $stmtLenh->fetch(PDO::FETCH_ASSOC);

        if ($lenh) {
            $sl_san_xuat = $lenh['so_luong_xuat'];
            $ma_bom = $lenh['ma_bom'];

            // Tính nhu cầu: định lượng BOM * số lượng sản xuất
            $sqlBOM = "SELECT ma_vat_tu, (dinh_luong * ?) AS so_luong_can_cap 
                       FROM chi_tiet_bom WHERE ma_bom = ?";
            $stmtBOM = $conn->prepare($sqlBOM);
            $stmtBOM->execute([$sl_san_xuat, $ma_bom]);
            $nhu_cau = $stmtBOM->fetchAll(PDO::FETCH_ASSOC);

            // Lưu vào bảng chi_tiet_lenh_san_xuat
            $sqlInsertCT = "INSERT INTO chi_tiet_lenh_san_xuat (ma_lenh, ma_vat_tu, so_luong_can_cap) VALUES (?, ?, ?)
                            ON DUPLICATE KEY UPDATE so_luong_can_cap = VALUES(so_luong_can_cap)";
            $stmtInsertCT = $conn->prepare($sqlInsertCT);
            
            foreach ($nhu_cau as $vt) {
                $stmtInsertCT->execute([$ma_lenh, $vt['ma_vat_tu'], $vt['so_luong_can_cap']]);
            }
            echo "Đã tính toán và lưu nhu cầu vật tư thành công!";
        } else {
            echo "Không tìm thấy lệnh sản xuất.";
        }
    }
}
?>