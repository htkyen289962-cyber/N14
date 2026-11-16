<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'kehoach') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']); exit;
}

require_once '../../config/database.php';

try {
    $action = $_GET['action'] ?? '';

    if ($action === 'list') {
        // Thống kê kế hoạch
        $stats = $conn->query("
            SELECT 
                SUM(CASE WHEN trang_thai = 'Chờ duyệt' THEN 1 ELSE 0 END) as cho_duyet,
                SUM(CASE WHEN trang_thai = 'Đã duyệt' THEN 1 ELSE 0 END) as da_duyet,
                SUM(CASE WHEN trang_thai = 'Từ chối' THEN 1 ELSE 0 END) as tu_choi,
                SUM(CASE WHEN trang_thai = 'Đang thực hiện' THEN 1 ELSE 0 END) as dang_thuc_hien
            FROM ke_hoach_san_xuat
        ")->fetch(PDO::FETCH_ASSOC);

        // Danh sách kế hoạch
        $sql = "SELECT kh.*, nd.ho_ten as ten_nguoi_lap 
                FROM ke_hoach_san_xuat kh
                JOIN nguoi_dung nd ON kh.nguoi_lap = nd.ma_nguoi_dung
                ORDER BY kh.ngay_lap DESC";
        $list = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'stats' => $stats, 'data' => $list]);
    }
    elseif ($action === 'create_info') {
        // Lấy danh sách yêu cầu đã duyệt nhưng chưa lập kế hoạch (hoặc lập một phần)
        $yeu_cau = $conn->query("
            SELECT ma_yeu_cau, muc_dich 
            FROM phieu_yeu_cau_san_xuat 
            WHERE trang_thai = 'Đã duyệt'
            ORDER BY ngay_yeu_cau DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'yeu_cau' => $yeu_cau]);
    }
    elseif ($action === 'request_details' && isset($_GET['ma_yeu_cau'])) {
        // Lấy danh sách SP của Yêu cầu và các BOM đã duyệt tương ứng
        $stmtSp = $conn->prepare("
            SELECT ct.ma_sp, sp.ten_sp, sp.don_vi_tinh, ct.so_luong_xuat as so_luong_yeu_cau
            FROM chi_tiet_phieu_yeu_cau_san_xuat ct
            JOIN san_pham sp ON ct.ma_sp = sp.ma_sp
            WHERE ct.ma_yeu_cau = ?
        ");
        $stmtSp->execute([$_GET['ma_yeu_cau']]);
        $products = $stmtSp->fetchAll(PDO::FETCH_ASSOC);

        $stmtBom = $conn->prepare("SELECT ma_bom, version FROM bom WHERE ma_sp = ? AND trang_thai = 'Đã duyệt' AND (ngay_het_hieu_luc IS NULL OR ngay_het_hieu_luc >= CURDATE())");
        
        foreach ($products as &$p) {
            $stmtBom->execute([$p['ma_sp']]);
            $p['boms'] = $stmtBom->fetchAll(PDO::FETCH_ASSOC);
        }

        echo json_encode(['success' => true, 'data' => $products]);
    }
    elseif ($action === 'detail' && isset($_GET['ma_ke_hoach'])) {
        $ma = $_GET['ma_ke_hoach'];
        
        $stmtInfo = $conn->prepare("SELECT kh.*, nd.ho_ten as ten_nguoi_lap FROM ke_hoach_san_xuat kh JOIN nguoi_dung nd ON kh.nguoi_lap = nd.ma_nguoi_dung WHERE kh.ma_ke_hoach = ?");
        $stmtInfo->execute([$ma]);
        $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

        $stmtSp = $conn->prepare("
            SELECT ct.ma_sp, sp.ten_sp, sp.don_vi_tinh, ct.so_luong_du_kien, ct.ma_bom
            FROM chi_tiet_ke_hoach_san_xuat ct
            JOIN san_pham sp ON ct.ma_sp = sp.ma_sp
            WHERE ct.ma_ke_hoach = ?
        ");
        $stmtSp->execute([$ma]);
        $products = $stmtSp->fetchAll(PDO::FETCH_ASSOC);

        // Tính nhu cầu vật tư
        $materials = [];
        $stmtBom = $conn->prepare("SELECT v.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, cb.dinh_luong FROM chi_tiet_bom cb JOIN vat_tu v ON cb.ma_vat_tu = v.ma_vat_tu WHERE cb.ma_bom = ?");
        $stmtTon = $conn->prepare("SELECT SUM(so_luong_ton) FROM ton_kho_vat_tu WHERE ma_vat_tu = ?");

        foreach ($products as $p) {
            $stmtBom->execute([$p['ma_bom']]);
            $bom_items = $stmtBom->fetchAll(PDO::FETCH_ASSOC);
            foreach ($bom_items as $b) {
                $mvt = $b['ma_vat_tu'];
                $can = floatval($b['dinh_luong']) * floatval($p['so_luong_du_kien']);
                
                if (!isset($materials[$mvt])) {
                    $stmtTon->execute([$mvt]);
                    $ton = floatval($stmtTon->fetchColumn() ?: 0);
                    $materials[$mvt] = ['ma_vat_tu' => $mvt, 'ten_vat_tu' => $b['ten_vat_tu'], 'dvt' => $b['don_vi_tinh'], 'tong_can' => 0, 'ton_kho' => $ton];
                }
                $materials[$mvt]['tong_can'] += $can;
            }
        }

        echo json_encode(['success' => true, 'info' => $info, 'products' => $products, 'materials' => array_values($materials)]);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>