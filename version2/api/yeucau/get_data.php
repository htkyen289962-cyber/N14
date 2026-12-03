<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'kehoach') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']); exit;
}

require_once '../../config/database.php';
$sys_host = $db_host ?? $servername ?? $host ?? '127.0.0.1';
$sys_db   = $db_name ?? $dbname ?? $database ?? 'htql_sanxuat';
$sys_user = $db_user ?? $username ?? $user ?? 'root';
$sys_pass = $db_pass ?? $password ?? $pass ?? '';

try {
    $conn = new PDO("mysql:host=$sys_host;dbname=$sys_db;charset=utf8", $sys_user, $sys_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $action = $_GET['action'] ?? '';

    if ($action === 'list') {
        // Thống kê trạng thái
        $stats = $conn->query("
            SELECT 
                SUM(CASE WHEN trang_thai IN ('Chờ tiếp nhận', 'Chờ duyệt') THEN 1 ELSE 0 END) as cho_tiep_nhan,
                SUM(CASE WHEN trang_thai IN ('Đã tiếp nhận', 'Đã duyệt') THEN 1 ELSE 0 END) as da_tiep_nhan,
                SUM(CASE WHEN trang_thai = 'Từ chối' THEN 1 ELSE 0 END) as tu_choi
            FROM phieu_yeu_cau_san_xuat
        ")->fetch(PDO::FETCH_ASSOC);

        // Danh sách yêu cầu
        $sql = "SELECT y.*, nd.ho_ten as nguoi_lap 
                FROM phieu_yeu_cau_san_xuat y
                JOIN nguoi_dung nd ON y.nguoi_lap_phieu = nd.ma_nguoi_dung
                ORDER BY y.ngay_yeu_cau DESC";
        $list = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'stats' => $stats, 'data' => $list]);
    }
    elseif ($action === 'detail' && isset($_GET['ma_yeu_cau'])) {
        $ma = $_GET['ma_yeu_cau'];
        
        // 1. Thông tin chung của phiếu
        $stmtInfo = $conn->prepare("SELECT y.*, nd.ho_ten as nguoi_lap FROM phieu_yeu_cau_san_xuat y JOIN nguoi_dung nd ON y.nguoi_lap_phieu = nd.ma_nguoi_dung WHERE y.ma_yeu_cau = ?");
        $stmtInfo->execute([$ma]);
        $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

        // 2. Danh sách sản phẩm và tự động tìm BOM hợp lệ mới nhất
        $stmtSp = $conn->prepare("
            SELECT ct.ma_sp, sp.ten_sp, sp.don_vi_tinh, ct.so_luong_xuat, ct.ghi_chu,
                   (SELECT ma_bom FROM bom WHERE ma_sp = ct.ma_sp AND trang_thai = 'Đã duyệt' AND (ngay_het_hieu_luc IS NULL OR ngay_het_hieu_luc >= CURDATE()) ORDER BY version DESC LIMIT 1) as bom_hop_le
            FROM chi_tiet_phieu_yeu_cau_san_xuat ct
            JOIN san_pham sp ON ct.ma_sp = sp.ma_sp
            WHERE ct.ma_yeu_cau = ?
        ");
        $stmtSp->execute([$ma]);
        $products = $stmtSp->fetchAll(PDO::FETCH_ASSOC);

        // 3. Tính toán tổng vật tư cần thiết từ BOM và đối chiếu tồn kho
        $materials = [];
        $stmtBom = $conn->prepare("SELECT v.ma_vat_tu, v.ten_vat_tu, v.don_vi_tinh, cb.dinh_luong FROM chi_tiet_bom cb JOIN vat_tu v ON cb.ma_vat_tu = v.ma_vat_tu WHERE cb.ma_bom = ?");
        $stmtTon = $conn->prepare("SELECT SUM(so_luong_ton) FROM ton_kho_vat_tu WHERE ma_vat_tu = ?");

        foreach ($products as $p) {
            if ($p['bom_hop_le']) {
                $stmtBom->execute([$p['bom_hop_le']]);
                $bom_items = $stmtBom->fetchAll(PDO::FETCH_ASSOC);
                foreach ($bom_items as $b) {
                    $mvt = $b['ma_vat_tu'];
                    // Tính số lượng vật tư = Định lượng BOM * Số lượng SP yêu cầu
                    $can = floatval($b['dinh_luong']) * floatval($p['so_luong_xuat']);
                    
                    if (!isset($materials[$mvt])) {
                        $stmtTon->execute([$mvt]);
                        $ton = floatval($stmtTon->fetchColumn() ?: 0);
                        $materials[$mvt] = [
                            'ma_vat_tu' => $mvt, 'ten_vat_tu' => $b['ten_vat_tu'], 
                            'dvt' => $b['don_vi_tinh'], 'tong_can' => 0, 'ton_kho' => $ton
                        ];
                    }
                    $materials[$mvt]['tong_can'] += $can;
                }
            }
        }

        echo json_encode(['success' => true, 'info' => $info, 'products' => $products, 'materials' => array_values($materials)]);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>