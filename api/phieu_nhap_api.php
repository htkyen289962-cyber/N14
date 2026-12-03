<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../config/database.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$currentUser = $_SESSION['ma_nguoi_dung'] ?? 'ND0072';

// Helper hỗ trợ cả PDO và MySQLi tùy file db.php của bạn
function dbFetchAll($conn, $sql, $params = []) {
    if ($conn instanceof PDO) {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

function dbFetchOne($conn, $sql, $params = []) {
    $rows = dbFetchAll($conn, $sql, $params);
    return $rows[0] ?? null;
}

function dbExecute($conn, $sql, $params = []) {
    if ($conn instanceof PDO) {
        $stmt = $conn->prepare($sql);
        return $stmt->execute($params);
    }
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    return $stmt->execute();
}

try {
    switch ($action) {
        // 1. Lấy danh sách phiếu nhập kho
        case 'list':
            $search = trim($_GET['search'] ?? '');
            $trang_thai = trim($_GET['trang_thai'] ?? '');
            $loai_nhap = trim($_GET['loai_nhap'] ?? '');

            $sql = "SELECT pn.ma_phieu_nhap, pn.ngay_nhap, pn.loai_nhap, pn.trang_thai, 
                           pn.ghi_chu, pn.ma_kho, pn.nguoi_lap, pn.nguoi_duyet,
                           k.ten_kho,
                           nl.ho_ten AS ten_nguoi_lap,
                           nd.ho_ten AS ten_nguoi_duyet
                    FROM phieu_nhap_kho pn
                    LEFT JOIN kho k ON pn.ma_kho = k.ma_kho
                    LEFT JOIN nguoi_dung nl ON pn.nguoi_lap = nl.ma_nguoi_dung
                    LEFT JOIN nguoi_dung nd ON pn.nguoi_duyet = nd.ma_nguoi_dung
                    WHERE 1=1";
            $params = [];

            if ($search !== '') {
                $sql .= " AND (pn.ma_phieu_nhap LIKE ? OR pn.ghi_chu LIKE ? OR pn.ma_kho LIKE ?)";
                $kw = "%$search%";
                $params[] = $kw;
                $params[] = $kw;
                $params[] = $kw;
            }
            if ($trang_thai !== '') {
                $sql .= " AND pn.trang_thai = ?";
                $params[] = $trang_thai;
            }
            if ($loai_nhap !== '') {
                $sql .= " AND pn.loai_nhap = ?";
                $params[] = $loai_nhap;
            }

            $sql .= " ORDER BY pn.ngay_nhap DESC, pn.ma_phieu_nhap DESC";
            $data = dbFetchAll($conn, $sql, $params);

            echo json_encode(['status' => 'success', 'data' => $data]);
            break;

        // 2. Lấy danh mục Kho & Vật tư/Thành phẩm cho Form lập phiếu
        case 'init_data':
            $khos = dbFetchAll($conn, "SELECT ma_kho, ten_kho FROM kho ORDER BY ma_kho ASC");
            $vattus = [];
            try {
                $vattus = dbFetchAll($conn, "SELECT ma_vat_tu AS ma_hang, ten_vat_tu AS ten_hang, don_vi_tinh FROM vat_tu ORDER BY ten_vat_tu ASC");
            } catch (Exception $e) {}

            echo json_encode([
                'status' => 'success',
                'khos' => $khos,
                'items' => $vattus
            ]);
            break;

        // 3. Xem chi tiết phiếu nhập
        case 'detail':
            $ma = $_GET['ma_phieu_nhap'] ?? '';
            $phieu = dbFetchOne($conn, "SELECT pn.*, k.ten_kho, nl.ho_ten AS ten_nguoi_lap, nd.ho_ten AS ten_nguoi_duyet
                                        FROM phieu_nhap_kho pn
                                        LEFT JOIN kho k ON pn.ma_kho = k.ma_kho
                                        LEFT JOIN nguoi_dung nl ON pn.nguoi_lap = nl.ma_nguoi_dung
                                        LEFT JOIN nguoi_dung nd ON pn.nguoi_duyet = nd.ma_nguoi_dung
                                        WHERE pn.ma_phieu_nhap = ?", [$ma]);

            if (!$phieu) {
                echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy phiếu nhập!']);
                exit;
            }

            $items = [];
            // Tự động dò bảng chi tiết (chi_tiet_phieu_nhap hoặc ct_phieu_nhap)
            foreach (['chi_tiet_phieu_nhap', 'ct_phieu_nhap'] as $tbl) {
                try {
                    $items = dbFetchAll($conn, "SELECT ct.*, vt.ten_vat_tu, vt.don_vi_tinh 
                                                FROM $tbl ct
                                                LEFT JOIN vat_tu vt ON ct.ma_vat_tu = vt.ma_vat_tu
                                                WHERE ct.ma_phieu_nhap = ?", [$ma]);
                    break;
                } catch (Exception $e) {}
            }

            echo json_encode(['status' => 'success', 'phieu' => $phieu, 'items' => $items]);
            break;

        // 4. Lập phiếu nhập mới
        case 'create':
            $input = json_decode(file_get_contents('php://input'), true);
            $ma_kho = $input['ma_kho'] ?? '';
            $loai_nhap = $input['loai_nhap'] ?? 'NHAP_VAT_TU';
            $ngay_nhap = !empty($input['ngay_nhap']) ? str_replace('T', ' ', $input['ngay_nhap']) : date('Y-m-d H:i:s');
            $ghi_chu = trim($input['ghi_chu'] ?? '');
            $items = $input['items'] ?? [];

            if (empty($ma_kho)) {
                echo json_encode(['status' => 'error', 'message' => 'Vui lòng chọn kho nhập!']);
                exit;
            }

            // Sinh mã PN0001...
            $last = dbFetchOne($conn, "SELECT ma_phieu_nhap FROM phieu_nhap_kho ORDER BY ma_phieu_nhap DESC LIMIT 1");
            $nextNum = $last ? ((int)preg_replace('/\D/', '', $last['ma_phieu_nhap']) + 1) : 1;
            $ma_phieu_nhap = 'PN' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);

            if ($ghi_chu === '') {
                $ghi_chu = "Phiếu nhập kho $loai_nhap #" . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
            }

            $sql = "INSERT INTO phieu_nhap_kho (ma_phieu_nhap, ngay_nhap, loai_nhap, trang_thai, ghi_chu, ma_kho, nguoi_lap, nguoi_duyet)
                    VALUES (?, ?, ?, 'Chờ duyệt', ?, ?, ?, NULL)";
            dbExecute($conn, $sql, [$ma_phieu_nhap, $ngay_nhap, $loai_nhap, $ghi_chu, $ma_kho, $currentUser]);

            // Lưu chi tiết nếu có bảng chi tiết
            if (!empty($items)) {
                foreach (['chi_tiet_phieu_nhap', 'ct_phieu_nhap'] as $tbl) {
                    try {
                        foreach ($items as $it) {
                            if (!empty($it['ma_vat_tu']) && $it['so_luong'] > 0) {
                                dbExecute($conn, "INSERT INTO $tbl (ma_phieu_nhap, ma_vat_tu, so_luong) VALUES (?, ?, ?)", [
                                    $ma_phieu_nhap,
                                    $it['ma_vat_tu'],
                                    $it['so_luong']
                                ]);
                            }
                        }
                        break;
                    } catch (Exception $e) {}
                }
            }

            echo json_encode(['status' => 'success', 'message' => "Đã lập phiếu nhập $ma_phieu_nhap thành công!"]);
            break;

        // 5. Duyệt / Từ chối phiếu nhập
        case 'update_status':
            $input = json_decode(file_get_contents('php://input'), true);
            $ma = $input['ma_phieu_nhap'] ?? '';
            $trang_thai = $input['trang_thai'] ?? ''; // 'Đã nhập kho' hoặc 'Từ chối'

            $phieu = dbFetchOne($conn, "SELECT * FROM phieu_nhap_kho WHERE ma_phieu_nhap = ?", [$ma]);
            if (!$phieu) {
                echo json_encode(['status' => 'error', 'message' => 'Phiếu không tồn tại!']);
                exit;
            }

            dbExecute($conn, "UPDATE phieu_nhap_kho SET trang_thai = ?, nguoi_duyet = ? WHERE ma_phieu_nhap = ?", [
                $trang_thai,
                $currentUser,
                $ma
            ]);

            // Nếu duyệt nhập kho -> cộng tồn kho
            if ($trang_thai === 'Đã nhập kho') {
                foreach (['chi_tiet_phieu_nhap', 'ct_phieu_nhap'] as $tbl) {
                    try {
                        $rows = dbFetchAll($conn, "SELECT ma_vat_tu, so_luong FROM $tbl WHERE ma_phieu_nhap = ?", [$ma]);
                        foreach ($rows as $r) {
                            dbExecute($conn, "INSERT INTO ton_kho (ma_kho, ma_vat_tu, so_luong_ton) VALUES (?, ?, ?)
                                              ON DUPLICATE KEY UPDATE so_luong_ton = so_luong_ton + VALUES(so_luong_ton)", [
                                $phieu['ma_kho'],
                                $r['ma_vat_tu'],
                                $r['so_luong']
                            ]);
                        }
                        break;
                    } catch (Exception $e) {}
                }
            }

            echo json_encode(['status' => 'success', 'message' => "Đã cập nhật trạng thái phiếu $ma thành: $trang_thai"]);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Action không hợp lệ']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}