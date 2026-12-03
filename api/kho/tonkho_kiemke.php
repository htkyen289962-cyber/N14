<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập.']);
    exit;
}

require_once '../../config/database.php';

$input = json_decode(file_get_contents("php://input"), true);
$action = $_GET['action'] ?? ($input['action'] ?? '');

try {
    if ($action === 'tonkho') {
        $khoList = $conn->query("SELECT * FROM kho WHERE trang_thai = 'Hoat dong'")->fetchAll(PDO::FETCH_ASSOC);
        
        $sqlVT = "SELECT t.ma_kho, k.ten_kho, t.ma_vat_tu as ma_hang, v.ten_vat_tu as ten_hang, 'Vật tư' as phan_loai, v.don_vi_tinh, t.so_luong_ton, t.ngay_cap_nhat 
                  FROM ton_kho_vat_tu t 
                  JOIN vat_tu v ON t.ma_vat_tu = v.ma_vat_tu 
                  JOIN kho k ON t.ma_kho = k.ma_kho";
        $vt = $conn->query($sqlVT)->fetchAll(PDO::FETCH_ASSOC);
        
        $sqlSP = "SELECT t.ma_kho, k.ten_kho, t.ma_sp as ma_hang, sp.ten_sp as ten_hang, 'Thành phẩm' as phan_loai, sp.don_vi_tinh, t.so_luong_ton, t.ngay_cap_nhat 
                  FROM ton_kho_san_pham t 
                  JOIN san_pham sp ON t.ma_sp = sp.ma_sp 
                  JOIN kho k ON t.ma_kho = k.ma_kho";
        $sp = $conn->query($sqlSP)->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true, 
            'kho' => $khoList, 
            'data' => array_merge($vt, $sp)
        ]);
    }
    elseif ($action === 'add_kiemke') {
        $data = $input ?? json_decode(file_get_contents("php://input"), true);
        
        if (empty($data['ma_kho']) || empty($data['items']) || !is_array($data['items'])) {
            echo json_encode(['success' => false, 'message' => 'Dữ liệu kiểm kê không hợp lệ.']);
            exit;
        }

        $conn->beginTransaction();
        
        // Tạo mã phiếu kiểm kê tự động tăng (PKK001, PKK002...)
        $maxId = $conn->query("SELECT MAX(CAST(SUBSTRING(ma_kiem_ke, 4) AS UNSIGNED)) FROM phieu_kiem_ke WHERE ma_kiem_ke LIKE 'PKK%'")->fetchColumn();
        $ma_kk = 'PKK' . str_pad(($maxId ? $maxId + 1 : 1), 3, '0', STR_PAD_LEFT);
        
        // Lưu thông tin chung phiếu kiểm kê
        $stmtP = $conn->prepare("INSERT INTO phieu_kiem_ke (ma_kiem_ke, ma_kho, loai_kiem_ke, nguoi_kiem_ke, ghi_chu) VALUES (?, ?, ?, ?, ?)");
        $stmtP->execute([
            $ma_kk, 
            $data['ma_kho'], 
            $data['loai_kk'], 
            $_SESSION['user_id'], 
            $data['ghi_chu'] ?? ''
        ]);
        
        // Chuẩn bị câu lệnh lưu chi tiết kiểm kê
        $stmtCT = $conn->prepare("INSERT INTO chi_tiet_kiem_ke (ma_kiem_ke, ma_hang, ton_he_thong, ton_thuc_te, chenh_lech) VALUES (?, ?, ?, ?, ?)");
        
        // Chuẩn bị câu lệnh cập nhật lại tồn kho thực tế theo phân loại hàng
        if ($data['loai_kk'] === 'Vật tư') {
            $stmtUpdateTon = $conn->prepare("UPDATE ton_kho_vat_tu SET so_luong_ton = ? WHERE ma_kho = ? AND ma_vat_tu = ?");
        } else {
            $stmtUpdateTon = $conn->prepare("UPDATE ton_kho_san_pham SET so_luong_ton = ? WHERE ma_kho = ? AND ma_sp = ?");
        }

        foreach ($data['items'] as $it) {
            // 1. Lưu chi tiết từng dòng hàng kiểm kê
            $stmtCT->execute([
                $ma_kk, 
                $it['ma_hang'], 
                $it['ton_sys'], 
                $it['ton_thuc'], 
                $it['chenh']
            ]);

            // 2. Cập nhật lại số lượng tồn kho theo tồn thực tế
            $stmtUpdateTon->execute([
                $it['ton_thuc'], 
                $data['ma_kho'], 
                $it['ma_hang']
            ]);
        }
        
        $conn->commit();
        echo json_encode([
            'success' => true, 
            'message' => "Đã lưu kết quả kiểm kê: $ma_kk và cập nhật tồn kho thực tế thành công."
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Hành động không hợp lệ.']);
    }
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
?>