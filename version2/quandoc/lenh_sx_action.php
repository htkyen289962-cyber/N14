<?php
require_once 'require_manager_action.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $action = $_POST['action'];
    $ma_nguoi_dung = (string) $_SESSION['user_id'];

    // 1.1 TẠO LỆNH SẢN XUẤT
    if ($action == 'create') {
        http_response_code(409);
        exit('Vui lòng tạo lệnh từ hàng đợi kế hoạch đã duyệt.');
    }

    // 1.2 Status changes must go through the JSON API so material checks are transactional.
    elseif ($action == 'update_status') {
        http_response_code(409);
        exit('Vui lòng cập nhật trạng thái từ giao diện Quản lý lệnh sản xuất.');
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