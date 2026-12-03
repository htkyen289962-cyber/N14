<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../config/database.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$currentUser = $_SESSION['ma_nguoi_dung'] ?? 'ND0067';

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
        // 1. Lấy danh sách phiếu xuất kho
        case 'list':
            $search = trim($_GET['search'] ?? '');
            $trang_thai = trim($_GET['trang_thai'] ?? '');
            $loai_xuat = trim($_GET['loai_xuat'] ?? '');

            $sql = "SELECT px.ma_phieu_xuat, px.ngay_xuat, px.loai_xuat, px.trang_thai, 
                           px.ghi_chu, px.ma_kho, px.nguoi_lap, px.nguoi_duyet, px.ma_lenh,
                           k.ten_kho,
                           nl.ho_ten AS ten_nguoi_lap,
                           nd.ho_ten AS ten_nguoi_duyet
                    FROM phieu_xuat_kho px
                    LEFT JOIN kho k ON px.ma_kho = k.ma_kho
                    LEFT JOIN nguoi_dung nl ON px.nguoi_lap = nl.ma_nguoi_dung
                    LEFT JOIN nguoi_dung nd ON px.nguoi_duyet = nd.ma_nguoi_dung
                    WHERE 1=1";
            $params = [];

            if ($search !== '') {
                $sql .= " AND (px.ma_phieu_xuat LIKE ? OR px.ma_lenh LIKE ? OR px.ghi_chu LIKE ?)";
                $kw = "%$search%";
                $params[] = $kw;
                $params[] = $kw;
                $params[] = $kw;
            }
            if ($trang_thai !== '') {
                $sql .= " AND px.trang_thai = ?";
                $params[] = $trang_thai;
            }
            if ($loai_xuat !== '') {
                $sql .= " AND px.loai_xuat = ?";
                $params[] = $loai_xuat;
            }

            $sql .= " ORDER BY px.ngay_xuat DESC, px.ma_phieu_xuat DESC";
            $data = dbFetchAll($conn, $sql, $params);

            echo json_encode(['status' => 'success', 'data' => $data]);
            break;

        // 2. Lấy danh mục Kho, Lệnh sản xuất, Vật tư
        case 'init_data':
            $khos = dbFetchAll($conn, "SELECT ma_kho, ten_kho FROM kho ORDER BY ma_kho ASC");
            $lenhs = [];
            try {
                $lenhs = dbFetchAll($conn, "SELECT ma_lenh FROM lenh_san_xuat ORDER BY ma_lenh DESC");
            } catch (Exception $e) {}

            $vattus = [];
            try {
                $vattus = dbFetchAll($conn, "SELECT ma_vat_tu AS ma_hang, ten_vat_tu AS ten_hang, don_vi_tinh FROM vat_tu ORDER BY ten_vat_tu ASC");
            } catch (Exception $e) {}

            echo json_encode([
                'status' => 'success',
                'khos' => $khos,
                'lenhs' => $lenhs,
                'items' => $vattus
            ]);
            break;

        // 3. Chi tiết phiếu xuất
        case 'detail':
            $ma = $_GET['ma_phieu_xuat'] ?? '';
            $phieu = dbFetchOne($conn, "SELECT px.*, k.ten_kho, nl.ho_ten AS ten_nguoi_lap, nd.ho_ten AS ten_nguoi_duyet
                                        FROM phieu_xuat_kho px
                                        LEFT JOIN kho k ON px.ma_kho = k.ma_kho
                                        LEFT JOIN nguoi_dung nl ON px.nguoi_lap = nl.ma_nguoi_dung
                                        LEFT JOIN nguoi_dung nd ON px.nguoi_duyet = nd.ma_nguoi_dung
                                        WHERE px.ma_phieu_xuat = ?", [$ma]);

            if (!$phieu) {
                echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy phiếu xuất!']);
                exit;
            }

            $items = [];
            foreach (['chi_tiet_phieu_xuat', 'ct_phieu_xuat'] as $tbl) {
                try {
                    $items = dbFetchAll($conn, "SELECT ct.*, vt.ten_vat_tu, vt.don_vi_tinh 
                                                FROM $tbl ct
                                                LEFT JOIN vat_tu vt ON ct.ma_vat_tu = vt.ma_vat_tu
                                                WHERE ct.ma_phieu_xuat = ?", [$ma]);
                    break;
                } catch (Exception $e) {}
            }

            echo json_encode(['status' => 'success', 'phieu' => $phieu, 'items' => $items]);
            break;

        // 4. Lập phiếu xuất mới
        case 'create':
            $input = json_decode(file_get_contents('php://input'), true);
            $ma_kho = $input['ma_kho'] ?? '';
            $ma_lenh = !empty($input['ma_lenh']) ? $input['ma_lenh'] : null;
            $loai_xuat = $input['loai_xuat'] ?? 'XUAT_VAT_TU';
            $ngay_xuat = !empty($input['ngay_xuat']) ? str_replace('T', ' ', $input['ngay_xuat']) : date('Y-m-d H:i:s');
            $ghi_chu = trim($input['ghi_chu'] ?? '');
            $items = $input['items'] ?? [];

            if (empty($ma_kho)) {
                echo json_encode(['status' => 'error', 'message' => 'Vui lòng chọn kho xuất!']);
                exit;
            }

            $last = dbFetchOne($conn, "SELECT ma_phieu_xuat FROM phieu_xuat_kho ORDER BY ma_phieu_xuat DESC LIMIT 1");
            $nextNum = $last ? ((int)preg_replace('/\D/', '', $last['ma_phieu_xuat']) + 1) : 1;
            $ma_phieu_xuat = 'PX' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);

            if ($ghi_chu === '') {
                $ghi_chu = "Phiếu xuất kho $loai_xuat #" . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
            }

            $sql = "INSERT INTO phieu_xuat_kho (ma_phieu_xuat, ngay_xuat, loai_xuat, trang_thai, ghi_chu, ma_kho, nguoi_lap, nguoi_duyet, ma_lenh)
                    VALUES (?, ?, ?, 'Chờ duyệt', ?, ?, ?, NULL, ?)";
            dbExecute($conn, $sql, [$ma_phieu_xuat, $ngay_xuat, $loai_xuat, $ghi_chu, $ma_kho, $currentUser, $ma_lenh]);

            if (!empty($items)) {
                foreach (['chi_tiet_phieu_xuat', 'ct_phieu_xuat'] as $tbl) {
                    try {
                        foreach ($items as $it) {
                            if (!empty($it['ma_vat_tu']) && $it['so_luong'] > 0) {
                                dbExecute($conn, "INSERT INTO $tbl (ma_phieu_xuat, ma_vat_tu, so_luong) VALUES (?, ?, ?)", [
                                    $ma_phieu_xuat,
                                    $it['ma_vat_tu'],
                                    $it['so_luong']
                                ]);
                            }
                        }
                        break;
                    } catch (Exception $e) {}
                }
            }

            echo json_encode(['status' => 'success', 'message' => "Đã lập phiếu xuất $ma_phieu_xuat thành công!"]);
            break;

        // 5. Duyệt / Từ chối phiếu xuất
        case 'update_status':
            $input = json_decode(file_get_contents('php://input'), true);
            $ma = $input['ma_phieu_xuat'] ?? '';
            $trang_thai = $input['trang_thai'] ?? ''; // 'Đã xuất kho' hoặc 'Từ chối'

            $phieu = dbFetchOne($conn, "SELECT * FROM phieu_xuat_kho WHERE ma_phieu_xuat = ?", [$ma]);
            if (!$phieu) {
                echo json_encode(['status' => 'error', 'message' => 'Phiếu không tồn tại!']);
                exit;
            }

            dbExecute($conn, "UPDATE phieu_xuat_kho SET trang_thai = ?, nguoi_duyet = ? WHERE ma_phieu_xuat = ?", [
                $trang_thai,
                $currentUser,
                $ma
            ]);

            // Nếu duyệt xuất kho -> trừ tồn kho
            if ($trang_thai === 'Đã xuất kho') {
                foreach (['chi_tiet_phieu_xuat', 'ct_phieu_xuat'] as $tbl) {
                    try {
                        $rows = dbFetchAll($conn, "SELECT ma_vat_tu, so_luong FROM $tbl WHERE ma_phieu_xuat = ?", [$ma]);
                        foreach ($rows as $r) {
                            dbExecute($conn, "UPDATE ton_kho SET so_luong_ton = GREATEST(0, so_luong_ton - ?) 
                                              WHERE ma_kho = ? AND ma_vat_tu = ?", [
                                $r['so_luong'],
                                $phieu['ma_kho'],
                                $r['ma_vat_tu']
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