<?php
require_once '../config/database.php';
require_once '../config/session.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $action = $_POST['action'];
    $ma_nguoi_dung = $_SESSION['ma_nguoi_dung'] ?? 'ND002'; // Quản đốc[cite: 1]

    // 2.1 XUẤT KHO VẬT TƯ (Dành cho Lệnh sản xuất)
    if ($action == 'xuat_vat_tu') {
        $ma_phieu_xuat = $_POST['ma_phieu_xuat'];
        $ma_lenh = $_POST['ma_lenh'];
        $ma_kho = $_POST['ma_kho']; // VD: KHO001[cite: 1]
        $ly_do = $_POST['ly_do_xuat'];
        
        // Mảng chi tiết xuất: [['ma_vat_tu' => 'VTU001', 'so_luong' => 20], ...]
        $chi_tiet_xuat = json_decode($_POST['chi_tiet_xuat'], true); 

        try {
            $conn->beginTransaction();

            // Tạo phiếu xuất
            $sqlPX = "INSERT INTO phieu_xuat_kho (ma_phieu_xuat, loai_xuat, ly_do_xuat, ma_lenh, ma_kho, nguoi_lap_phieu) 
                      VALUES (?, 'Xuat san xuat', ?, ?, ?, ?)";
            $conn->prepare($sqlPX)->execute([$ma_phieu_xuat, $ly_do, $ma_lenh, $ma_kho, $ma_nguoi_dung]);

            // Thêm chi tiết và trừ tồn kho
            $sqlCT = "INSERT INTO chi_tiet_phieu_xuat_vat_tu (ma_phieu_xuat, ma_vat_tu, so_luong_xuat, so_luong_thuc_xuat) VALUES (?, ?, ?, ?)";
            $stmtCT = $conn->prepare($sqlCT);

            $sqlTruKho = "UPDATE ton_kho_vat_tu SET so_luong_ton = so_luong_ton - ? WHERE ma_kho = ? AND ma_vat_tu = ?";
            $stmtTruKho = $conn->prepare($sqlTruKho);

            foreach ($chi_tiet_xuat as $item) {
                // Thêm vào chi tiết phiếu xuất
                $stmtCT->execute([$ma_phieu_xuat, $item['ma_vat_tu'], $item['so_luong'], $item['so_luong']]);
                
                // Trừ tồn kho thực tế
                $stmtTruKho->execute([$item['so_luong'], $ma_kho, $item['ma_vat_tu']]);
            }

            $conn->commit();
            echo "Lập phiếu xuất và trừ tồn kho vật tư thành công!";
        } catch (Exception $e) {
            $conn->rollBack();
            echo "Lỗi xuất kho: " . $e->getMessage();
        }
    }

    // 2.2 NHẬP KHO THÀNH PHẨM (Sau khi nghiệm thu)
    elseif ($action == 'nhap_thanh_pham') {
        $ma_phieu_nhap = $_POST['ma_phieu_nhap'];
        $ma_lenh = $_POST['ma_lenh'];
        $ma_kho = $_POST['ma_kho']; // VD: KHO002[cite: 1]
        $ly_do = $_POST['ly_do_nhap'];
        
        // Mảng chi tiết nhập: [['ma_sp' => 'SP001', 'so_luong' => 5], ...]
        $chi_tiet_nhap = json_decode($_POST['chi_tiet_nhap'], true);

        try {
            $conn->beginTransaction();

            // Tạo phiếu nhập
            $sqlPN = "INSERT INTO phieu_nhap_kho (ma_phieu_nhap, loai_nhap, ly_do_nhap, ma_lenh, ma_kho, nguoi_lap_phieu) 
                      VALUES (?, 'Nhap thanh pham', ?, ?, ?, ?)";
            $conn->prepare($sqlPN)->execute([$ma_phieu_nhap, $ly_do, $ma_lenh, $ma_kho, $ma_nguoi_dung]);

            // Thêm chi tiết và cộng tồn kho
            $sqlCT = "INSERT INTO chi_tiet_phieu_nhap_san_pham (ma_phieu_nhap, ma_sp, so_luong_thuc_xuat) VALUES (?, ?, ?)";
            $stmtCT = $conn->prepare($sqlCT);

            $sqlCongKho = "UPDATE ton_kho_san_pham SET so_luong_ton = so_luong_ton + ? WHERE ma_kho = ? AND ma_sp = ?";
            $stmtCongKho = $conn->prepare($sqlCongKho);

            foreach ($chi_tiet_nhap as $item) {
                // Thêm vào chi tiết phiếu nhập
                $stmtCT->execute([$ma_phieu_nhap, $item['ma_sp'], $item['so_luong']]);
                
                // Cộng tồn kho thực tế
                $stmtCongKho->execute([$item['so_luong'], $ma_kho, $item['ma_sp']]);
            }

            $conn->commit();
            echo "Lập phiếu nhập và cộng tồn kho thành phẩm thành công!";
        } catch (Exception $e) {
            $conn->rollBack();
            echo "Lỗi nhập kho: " . $e->getMessage();
        }
    }
}
?>