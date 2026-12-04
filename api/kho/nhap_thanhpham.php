<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}

require_once '../../config/database.php';
$action = $_GET['action'] ?? (json_decode(file_get_contents("php://input"), true)['action'] ?? '');

try {
    if ($action === 'list') {
        $stmt = $conn->query("
            SELECT p.ma_phieu_nhap, p.ngay_lap, p.loai_nhap, p.trang_thai, p.ma_lenh, k.ten_kho, nd.ho_ten as nguoi_lap
            FROM phieu_nhap_kho p
            JOIN kho k ON p.ma_kho = k.ma_kho
            JOIN nguoi_dung nd ON p.nguoi_lap_phieu = nd.ma_nguoi_dung
            WHERE p.loai_nhap = 'Nhap thanh pham'
            ORDER BY p.ngay_lap DESC
        ");
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } 
    elseif ($action === 'create_info') {
        $kho = $conn->query("SELECT ma_kho, ten_kho FROM kho WHERE trang_thai = 'Hoat dong' AND ma_loai_kho = 'LK02'")->fetchAll(PDO::FETCH_ASSOC);
        $lenh = $conn->query("
            SELECT l.ma_lenh, sp.ma_sp, sp.ten_sp, sp.don_vi_tinh 
            FROM lenh_san_xuat l JOIN bom b ON l.ma_bom = b.ma_bom JOIN san_pham sp ON b.ma_sp = sp.ma_sp 
            WHERE l.trang_thai IN ('Đang thực hiện', 'Hoàn thành')
        ")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'kho' => $kho, 'lenh' => $lenh]);
    }
    elseif ($action === 'detail' && isset($_GET['ma_phieu'])) {
        $stmt = $conn->prepare("
            SELECT ct.ma_sp, sp.ten_sp, sp.don_vi_tinh, ct.so_luong_thuc_xuat
            FROM chi_tiet_phieu_nhap_san_pham ct JOIN san_pham sp ON ct.ma_sp = sp.ma_sp
            WHERE ct.ma_phieu_nhap = ?
        ");
        $stmt->execute([$_GET['ma_phieu']]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }
    else {
        $data = json_decode(file_get_contents("php://input"), true);
        if ($data['action'] === 'add') {
            $conn->beginTransaction();
            $maxId = $conn->query("SELECT MAX(CAST(SUBSTRING(ma_phieu_nhap, 3) AS UNSIGNED)) FROM phieu_nhap_kho WHERE ma_phieu_nhap LIKE 'PN%'")->fetchColumn();
            $ma_phieu = 'PN' . str_pad(($maxId ? $maxId + 1 : 1), 3, '0', STR_PAD_LEFT);
            
            $stmtP = $conn->prepare("INSERT INTO phieu_nhap_kho (ma_phieu_nhap, loai_nhap, ly_do_nhap, trang_thai, ma_lenh, ma_kho, nguoi_lap_phieu) VALUES (?, 'Nhap thanh pham', ?, 'Chờ duyệt', ?, ?, ?)");
            $stmtP->execute([$ma_phieu, $data['ghi_chu'], $data['ma_lenh'], $data['ma_kho'], $_SESSION['user_id']]);
            
            // Lưu ý: Cột lưu số lượng trong CSDL là so_luong_thuc_xuat
            $stmtCT = $conn->prepare("INSERT INTO chi_tiet_phieu_nhap_san_pham (ma_phieu_nhap, ma_sp, so_luong_thuc_xuat) VALUES (?, ?, ?)");
            $stmtCT->execute([$ma_phieu, $data['ma_sp'], $data['thuc_nhap']]);
            
            $conn->commit();
            echo json_encode(['success' => true, 'message' => "Đã lập phiếu nhập: $ma_phieu"]);
        }
        elseif ($data['action'] === 'approve') {
            $conn->beginTransaction();
            $ma_phieu = $data['ma_phieu'];
            
            $stmtChk = $conn->prepare("SELECT trang_thai, ma_kho FROM phieu_nhap_kho WHERE ma_phieu_nhap = ? FOR UPDATE");
            $stmtChk->execute([$ma_phieu]);
            $phieu = $stmtChk->fetch(PDO::FETCH_ASSOC);
            
            if (!$phieu || $phieu['trang_thai'] !== 'Chờ duyệt') throw new Exception("Phiếu không hợp lệ hoặc đã duyệt.");
            $ma_kho = $phieu['ma_kho'];

            // Cộng tồn kho (Dùng INSERT ... ON DUPLICATE KEY UPDATE)
            $stmtItems = $conn->prepare("SELECT ma_sp, so_luong_thuc_xuat FROM chi_tiet_phieu_nhap_san_pham WHERE ma_phieu_nhap = ?");
            $stmtItems->execute([$ma_phieu]);
            
            $stmtUpd = $conn->prepare("
                INSERT INTO ton_kho_san_pham (ma_kho, ma_sp, so_luong_ton) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE so_luong_ton = so_luong_ton + VALUES(so_luong_ton)
            ");
            foreach ($stmtItems->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $stmtUpd->execute([$ma_kho, $item['ma_sp'], $item['so_luong_thuc_xuat']]);
            }

            $conn->prepare("UPDATE phieu_nhap_kho SET trang_thai = 'Đã duyệt', nguoi_duyet_phieu = ? WHERE ma_phieu_nhap = ?")->execute([$_SESSION['user_id'], $ma_phieu]);
            $conn->commit();
            echo json_encode(['success' => true, 'message' => "Đã duyệt và cộng tồn kho!"]);
        }
        elseif ($data['action'] === 'reject') {
            $reason = isset($data['reason']) && is_string($data['reason']) ? trim($data['reason']) : '';
            $reasonLength = function_exists('mb_strlen') ? mb_strlen($reason, 'UTF-8') : strlen($reason);
            if ($reason === '' || $reasonLength > 2000) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Vui lòng nhập lý do từ chối, tối đa 2000 ký tự.']);
                exit;
            }
            $stmt = $conn->prepare("UPDATE phieu_nhap_kho SET trang_thai = 'Từ chối', nguoi_duyet_phieu = ?, ly_do_tu_choi = ? WHERE ma_phieu_nhap = ? AND trang_thai = 'Chờ duyệt'");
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