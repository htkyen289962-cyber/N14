<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../config/database.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$currentUser = (string) ($_SESSION['user_id'] ?? '');

try {
    switch ($action) {
        // 1. Lấy danh sách phiếu nhập kho
        case 'list':
            $search = trim($_GET['search'] ?? '');
            $trang_thai = trim($_GET['trang_thai'] ?? '');
            $loai_nhap = trim($_GET['loai_nhap'] ?? '');

            $sql = "SELECT pn.ma_phieu_nhap, pn.ngay_lap, pn.loai_nhap, pn.ly_do_nhap, 
                           pn.trang_thai, pn.ma_lenh, pn.ma_kho, pn.nguoi_lap_phieu, pn.nguoi_duyet_phieu,
                           k.ten_kho,
                           nl.ho_ten AS ten_nguoi_lap,
                           nd.ho_ten AS ten_nguoi_duyet
                    FROM phieu_nhap_kho pn
                    LEFT JOIN kho k ON pn.ma_kho = k.ma_kho
                    LEFT JOIN nguoi_dung nl ON pn.nguoi_lap_phieu = nl.ma_nguoi_dung
                    LEFT JOIN nguoi_dung nd ON pn.nguoi_duyet_phieu = nd.ma_nguoi_dung
                    WHERE 1=1";
            $params = [];

            if ($search !== '') {
                $sql .= " AND (pn.ma_phieu_nhap LIKE ? OR pn.ma_lenh LIKE ? OR pn.ly_do_nhap LIKE ? OR k.ten_kho LIKE ?)";
                $kw = "%$search%";
                $params[] = $kw;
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

            $sql .= " ORDER BY pn.ngay_lap DESC, pn.ma_phieu_nhap DESC";
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['status' => 'success', 'data' => $data]);
            break;

        // 2. Lấy danh mục Kho, Lệnh SX, Vật tư, Sản phẩm
        case 'init_data':
            $khos = $conn->query("SELECT ma_kho, ten_kho FROM kho WHERE trang_thai = 'Hoat dong' ORDER BY ma_kho ASC")->fetchAll(PDO::FETCH_ASSOC);
            $lenhs = $conn->query("SELECT ma_lenh FROM lenh_san_xuat ORDER BY ma_lenh DESC")->fetchAll(PDO::FETCH_ASSOC);
            $vattus = $conn->query("SELECT ma_vat_tu AS ma_hang, ten_vat_tu AS ten_hang, don_vi_tinh FROM vat_tu ORDER BY ten_vat_tu ASC")->fetchAll(PDO::FETCH_ASSOC);
            $sanphams = $conn->query("SELECT ma_sp AS ma_hang, ten_sp AS ten_hang, don_vi_tinh FROM san_pham ORDER BY ten_sp ASC")->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'status' => 'success',
                'khos' => $khos,
                'lenhs' => $lenhs,
                'vattus' => $vattus,
                'sanphams' => $sanphams
            ]);
            break;

        // 3. Xem chi tiết phiếu nhập
        case 'detail':
            $ma = $_GET['ma_phieu_nhap'] ?? '';
            $stmt = $conn->prepare("SELECT pn.*, k.ten_kho, nl.ho_ten AS ten_nguoi_lap, nd.ho_ten AS ten_nguoi_duyet
                                    FROM phieu_nhap_kho pn
                                    LEFT JOIN kho k ON pn.ma_kho = k.ma_kho
                                    LEFT JOIN nguoi_dung nl ON pn.nguoi_lap_phieu = nl.ma_nguoi_dung
                                    LEFT JOIN nguoi_dung nd ON pn.nguoi_duyet_phieu = nd.ma_nguoi_dung
                                    WHERE pn.ma_phieu_nhap = ?");
            $stmt->execute([$ma]);
            $phieu = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$phieu) {
                echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy phiếu nhập!']);
                exit;
            }

            if ($phieu['loai_nhap'] === 'Nhap thanh pham') {
                $stmtCt = $conn->prepare("SELECT ct.ma_sp AS ma_hang, sp.ten_sp AS ten_hang, sp.don_vi_tinh,
                                                 ct.so_luong_thuc_xuat AS so_luong, ct.ghi_chu
                                          FROM chi_tiet_phieu_nhap_san_pham ct
                                          LEFT JOIN san_pham sp ON ct.ma_sp = sp.ma_sp
                                          WHERE ct.ma_phieu_nhap = ?");
            } else {
                $stmtCt = $conn->prepare("SELECT ct.ma_vat_tu AS ma_hang, vt.ten_vat_tu AS ten_hang, vt.don_vi_tinh,
                                                 ct.so_luong_thuc_xuat AS so_luong, ct.ghi_chu
                                          FROM chi_tiet_phieu_nhap_vat_tu ct
                                          LEFT JOIN vat_tu vt ON ct.ma_vat_tu = vt.ma_vat_tu
                                          WHERE ct.ma_phieu_nhap = ?");
            }
            $stmtCt->execute([$ma]);
            $items = $stmtCt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['status' => 'success', 'phieu' => $phieu, 'items' => $items]);
            break;

        // 4. Lập phiếu nhập mới
        case 'create':
            if (($_SESSION['vai_tro'] ?? '') !== 'quandoc' || $currentUser === '') {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => 'Chỉ Quản đốc đã đăng nhập mới được lập phiếu nhập.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true);
            $ma_kho = $input['ma_kho'] ?? '';
            $ma_lenh = !empty($input['ma_lenh']) ? $input['ma_lenh'] : null;
            $loai_nhap = $input['loai_nhap'] ?? 'Nhap mua';
            $ngay_lap = !empty($input['ngay_lap']) ? str_replace('T', ' ', $input['ngay_lap']) : date('Y-m-d H:i:s');
            $ly_do_nhap = trim($input['ly_do_nhap'] ?? '');
            $items = $input['items'] ?? [];

            if (empty($ma_kho)) {
                echo json_encode(['status' => 'error', 'message' => 'Vui lòng chọn kho nhập!']);
                exit;
            }
            if (empty($items)) {
                echo json_encode(['status' => 'error', 'message' => 'Vui lòng chọn ít nhất 1 mặt hàng nhập kho!']);
                exit;
            }

            $conn->beginTransaction();

            // Sinh mã PN017...
            $last = $conn->query("SELECT ma_phieu_nhap FROM phieu_nhap_kho ORDER BY CAST(SUBSTRING(ma_phieu_nhap, 3) AS UNSIGNED) DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            $nextNum = $last ? ((int)preg_replace('/\D/', '', $last['ma_phieu_nhap']) + 1) : 1;
            $ma_phieu_nhap = 'PN' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

            if ($ly_do_nhap === '') {
                $ly_do_nhap = ($loai_nhap === 'Nhap thanh pham')
                    ? "Nhập thành phẩm vào kho."
                    : "Nhập vật tư phục vụ sản xuất.";
            }

            $sql = "INSERT INTO phieu_nhap_kho (ma_phieu_nhap, ngay_lap, loai_nhap, ly_do_nhap, trang_thai, ma_lenh, ma_kho, nguoi_lap_phieu, nguoi_duyet_phieu)
                    VALUES (?, ?, ?, ?, 'Chờ duyệt', ?, ?, ?, NULL)";
            $conn->prepare($sql)->execute([$ma_phieu_nhap, $ngay_lap, $loai_nhap, $ly_do_nhap, $ma_lenh, $ma_kho, $currentUser]);

            if ($loai_nhap === 'Nhap thanh pham') {
                $stmtIns = $conn->prepare("INSERT INTO chi_tiet_phieu_nhap_san_pham (so_luong_thuc_xuat, ghi_chu, ma_sp, ma_phieu_nhap) VALUES (?, ?, ?, ?)");
            } else {
                $stmtIns = $conn->prepare("INSERT INTO chi_tiet_phieu_nhap_vat_tu (so_luong_thuc_xuat, ghi_chu, ma_vat_tu, ma_phieu_nhap) VALUES (?, ?, ?, ?)");
            }

            foreach ($items as $it) {
                if (!empty($it['ma_hang']) && $it['so_luong'] > 0) {
                    $stmtIns->execute([$it['so_luong'], $it['ghi_chu'] ?? null, $it['ma_hang'], $ma_phieu_nhap]);
                }
            }

            $conn->commit();
            echo json_encode(['status' => 'success', 'message' => "Đã lập phiếu nhập $ma_phieu_nhap thành công!"]);
            break;

        // 5. Duyệt / Từ chối phiếu nhập
        case 'update_status':
            if (($_SESSION['vai_tro'] ?? '') !== 'admin') {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => 'Phiếu nhập do Admin phê duyệt trong trang Phê duyệt.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true);
            $ma = $input['ma_phieu_nhap'] ?? '';
            $trang_thai = $input['trang_thai'] ?? ''; // 'Đã duyệt' hoặc 'Từ chối'
            $reason = isset($input['reason']) && is_string($input['reason']) ? trim($input['reason']) : '';
            $reasonLength = function_exists('mb_strlen') ? mb_strlen($reason, 'UTF-8') : strlen($reason);
            if (!in_array($trang_thai, ['Đã duyệt', 'Từ chối'], true)
                || ($trang_thai === 'Từ chối' && ($reason === '' || $reasonLength > 2000))) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'message' => 'Trạng thái hoặc lý do từ chối không hợp lệ.']);
                exit;
            }

            $stmt = $conn->prepare("SELECT * FROM phieu_nhap_kho WHERE ma_phieu_nhap = ?");
            $stmt->execute([$ma]);
            $phieu = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$phieu) {
                echo json_encode(['status' => 'error', 'message' => 'Phiếu nhập không tồn tại!']);
                exit;
            }
            if ($phieu['trang_thai'] !== 'Chờ duyệt') {
                echo json_encode(['status' => 'error', 'message' => 'Phiếu này đã được xử lý trước đó!']);
                exit;
            }

            $conn->beginTransaction();

            $conn->prepare("UPDATE phieu_nhap_kho SET trang_thai = ?, nguoi_duyet_phieu = ?, ly_do_tu_choi = ? WHERE ma_phieu_nhap = ?")
                 ->execute([$trang_thai, $currentUser, $trang_thai === 'Từ chối' ? $reason : null, $ma]);

            // Nếu duyệt -> cộng tồn kho vào đúng bảng (ton_kho_san_pham hoặc ton_kho_vat_tu)
            if ($trang_thai === 'Đã duyệt') {
                if ($phieu['loai_nhap'] === 'Nhap thanh pham') {
                    $rows = $conn->prepare("SELECT ma_sp, so_luong_thuc_xuat FROM chi_tiet_phieu_nhap_san_pham WHERE ma_phieu_nhap = ?");
                    $rows->execute([$ma]);
                    $stmtTon = $conn->prepare("INSERT INTO ton_kho_san_pham (so_luong_ton, ma_kho, ma_sp) VALUES (?, ?, ?)
                                               ON DUPLICATE KEY UPDATE so_luong_ton = so_luong_ton + VALUES(so_luong_ton)");
                    foreach ($rows->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        $stmtTon->execute([$r['so_luong_thuc_xuat'], $phieu['ma_kho'], $r['ma_sp']]);
                    }
                } else {
                    $rows = $conn->prepare("SELECT ma_vat_tu, so_luong_thuc_xuat FROM chi_tiet_phieu_nhap_vat_tu WHERE ma_phieu_nhap = ?");
                    $rows->execute([$ma]);
                    $stmtTon = $conn->prepare("INSERT INTO ton_kho_vat_tu (so_luong_ton, ma_kho, ma_vat_tu) VALUES (?, ?, ?)
                                               ON DUPLICATE KEY UPDATE so_luong_ton = so_luong_ton + VALUES(so_luong_ton)");
                    foreach ($rows->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        $stmtTon->execute([$r['so_luong_thuc_xuat'], $phieu['ma_kho'], $r['ma_vat_tu']]);
                    }
                }
            }

            $conn->commit();
            echo json_encode(['status' => 'success', 'message' => "Đã cập nhật trạng thái phiếu $ma thành: $trang_thai"]);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Action không hợp lệ']);
    }
} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}