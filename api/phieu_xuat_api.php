<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../config/database.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$currentUser = (string) ($_SESSION['user_id'] ?? '');

try {
    switch ($action) {
        // 1. Lấy danh sách phiếu xuất kho
        case 'list':
            $search = trim($_GET['search'] ?? '');
            $trang_thai = trim($_GET['trang_thai'] ?? '');
            $loai_xuat = trim($_GET['loai_xuat'] ?? '');

            $sql = "SELECT px.ma_phieu_xuat, px.ngay_lap, px.loai_xuat, px.ly_do_xuat, 
                           px.trang_thai, px.ma_lenh, px.ma_kho, px.nguoi_lap_phieu, px.nguoi_duyet_phieu,
                           k.ten_kho,
                           nl.ho_ten AS ten_nguoi_lap,
                           nd.ho_ten AS ten_nguoi_duyet
                    FROM phieu_xuat_kho px
                    LEFT JOIN kho k ON px.ma_kho = k.ma_kho
                    LEFT JOIN nguoi_dung nl ON px.nguoi_lap_phieu = nl.ma_nguoi_dung
                    LEFT JOIN nguoi_dung nd ON px.nguoi_duyet_phieu = nd.ma_nguoi_dung
                    WHERE 1=1";
            $params = [];

            if ($search !== '') {
                $sql .= " AND (px.ma_phieu_xuat LIKE ? OR px.ma_lenh LIKE ? OR px.ly_do_xuat LIKE ? OR k.ten_kho LIKE ?)";
                $kw = "%$search%";
                $params[] = $kw;
                $params[] = $kw;
                $params[] = $kw;
                $params[] = $kw;
            }
            if ($trang_thai !== '') {
                if ($trang_thai === 'Đã duyệt') {
                    $sql .= " AND (px.trang_thai = 'Đã duyệt' OR px.trang_thai = 'Da duyet')";
                } else {
                    $sql .= " AND px.trang_thai = ?";
                    $params[] = $trang_thai;
                }
            }
            if ($loai_xuat !== '') {
                $sql .= " AND px.loai_xuat = ?";
                $params[] = $loai_xuat;
            }

            $sql .= " ORDER BY px.ngay_lap DESC, px.ma_phieu_xuat DESC";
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

        // 3. Chi tiết phiếu xuất
        case 'detail':
            $ma = $_GET['ma_phieu_xuat'] ?? '';
            $stmt = $conn->prepare("SELECT px.*, k.ten_kho, nl.ho_ten AS ten_nguoi_lap, nd.ho_ten AS ten_nguoi_duyet
                                    FROM phieu_xuat_kho px
                                    LEFT JOIN kho k ON px.ma_kho = k.ma_kho
                                    LEFT JOIN nguoi_dung nl ON px.nguoi_lap_phieu = nl.ma_nguoi_dung
                                    LEFT JOIN nguoi_dung nd ON px.nguoi_duyet_phieu = nd.ma_nguoi_dung
                                    WHERE px.ma_phieu_xuat = ?");
            $stmt->execute([$ma]);
            $phieu = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$phieu) {
                echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy phiếu xuất!']);
                exit;
            }

            if ($phieu['loai_xuat'] === 'Xuat ban giao') {
                $stmtCt = $conn->prepare("SELECT ct.ma_sp AS ma_hang, sp.ten_sp AS ten_hang, sp.don_vi_tinh,
                                                 ct.so_luong_xuat AS so_luong, ct.so_luong_xuat AS so_luong_thuc, ct.ghi_chu
                                          FROM chi_tiet_phieu_xuat_san_pham ct
                                          LEFT JOIN san_pham sp ON ct.ma_sp = sp.ma_sp
                                          WHERE ct.ma_phieu_xuat = ?");
            } else {
                $stmtCt = $conn->prepare("SELECT ct.ma_vat_tu AS ma_hang, vt.ten_vat_tu AS ten_hang, vt.don_vi_tinh,
                                                 ct.so_luong_xuat AS so_luong, ct.so_luong_thuc_xuat AS so_luong_thuc, ct.ghi_chu
                                          FROM chi_tiet_phieu_xuat_vat_tu ct
                                          LEFT JOIN vat_tu vt ON ct.ma_vat_tu = vt.ma_vat_tu
                                          WHERE ct.ma_phieu_xuat = ?");
            }
            $stmtCt->execute([$ma]);
            $items = $stmtCt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['status' => 'success', 'phieu' => $phieu, 'items' => $items]);
            break;

        // 4. Lập phiếu xuất mới
        case 'create':
            if (($_SESSION['vai_tro'] ?? '') !== 'quandoc' || $currentUser === '') {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => 'Chỉ Quản đốc đã đăng nhập mới được lập phiếu xuất.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true);
            $ma_kho = $input['ma_kho'] ?? '';
            $ma_lenh = !empty($input['ma_lenh']) ? $input['ma_lenh'] : null;
            $loai_xuat = $input['loai_xuat'] ?? 'Xuat san xuat';
            $ngay_lap = !empty($input['ngay_lap']) ? str_replace('T', ' ', $input['ngay_lap']) : date('Y-m-d H:i:s');
            $ly_do_xuat = trim($input['ly_do_xuat'] ?? '');
            $items = $input['items'] ?? [];

            if (empty($ma_kho)) {
                echo json_encode(['status' => 'error', 'message' => 'Vui lòng chọn kho xuất!']);
                exit;
            }
            if (empty($items)) {
                echo json_encode(['status' => 'error', 'message' => 'Vui lòng chọn ít nhất 1 mặt hàng xuất kho!']);
                exit;
            }

            $conn->beginTransaction();

            // Sinh mã PX018...
            $last = $conn->query("SELECT ma_phieu_xuat FROM phieu_xuat_kho ORDER BY CAST(SUBSTRING(ma_phieu_xuat, 3) AS UNSIGNED) DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            $nextNum = $last ? ((int)preg_replace('/\D/', '', $last['ma_phieu_xuat']) + 1) : 1;
            $ma_phieu_xuat = 'PX' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

            if ($ly_do_xuat === '') {
                $ly_do_xuat = ($loai_xuat === 'Xuat ban giao')
                    ? "Bàn giao thành phẩm cho bộ phận sử dụng."
                    : "Cấp vật tư cho sản xuất.";
            }

            $sql = "INSERT INTO phieu_xuat_kho (ma_phieu_xuat, ngay_lap, loai_xuat, ly_do_xuat, trang_thai, ma_lenh, ma_kho, nguoi_lap_phieu, nguoi_duyet_phieu)
                    VALUES (?, ?, ?, ?, 'Chờ duyệt', ?, ?, ?, NULL)";
            $conn->prepare($sql)->execute([$ma_phieu_xuat, $ngay_lap, $loai_xuat, $ly_do_xuat, $ma_lenh, $ma_kho, $currentUser]);

            if ($loai_xuat === 'Xuat ban giao') {
                $stmtIns = $conn->prepare("INSERT INTO chi_tiet_phieu_xuat_san_pham (so_luong_xuat, ghi_chu, ma_sp, ma_phieu_xuat) VALUES (?, ?, ?, ?)");
                foreach ($items as $it) {
                    if (!empty($it['ma_hang']) && $it['so_luong'] > 0) {
                        $stmtIns->execute([$it['so_luong'], $it['ghi_chu'] ?? null, $it['ma_hang'], $ma_phieu_xuat]);
                    }
                }
            } else {
                $stmtIns = $conn->prepare("INSERT INTO chi_tiet_phieu_xuat_vat_tu (so_luong_xuat, so_luong_thuc_xuat, ghi_chu, ma_phieu_xuat, ma_vat_tu) VALUES (?, NULL, ?, ?, ?)");
                foreach ($items as $it) {
                    if (!empty($it['ma_hang']) && $it['so_luong'] > 0) {
                        $stmtIns->execute([$it['so_luong'], $it['ghi_chu'] ?? null, $ma_phieu_xuat, $it['ma_hang']]);
                    }
                }
            }

            $conn->commit();
            echo json_encode(['status' => 'success', 'message' => "Đã lập phiếu xuất $ma_phieu_xuat thành công!"]);
            break;

        // 5. Duyệt / Từ chối phiếu xuất
        case 'update_status':
            if (($_SESSION['vai_tro'] ?? '') !== 'admin') {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => 'Phiếu xuất do Admin phê duyệt trong trang Phê duyệt.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true);
            $ma = $input['ma_phieu_xuat'] ?? '';
            $trang_thai = $input['trang_thai'] ?? ''; // 'Đã duyệt' hoặc 'Từ chối'
            $reason = isset($input['reason']) && is_string($input['reason']) ? trim($input['reason']) : '';
            $reasonLength = function_exists('mb_strlen') ? mb_strlen($reason, 'UTF-8') : strlen($reason);
            if (!in_array($trang_thai, ['Đã duyệt', 'Từ chối'], true)
                || ($trang_thai === 'Từ chối' && ($reason === '' || $reasonLength > 2000))) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'message' => 'Trạng thái hoặc lý do từ chối không hợp lệ.']);
                exit;
            }

            $stmt = $conn->prepare("SELECT * FROM phieu_xuat_kho WHERE ma_phieu_xuat = ?");
            $stmt->execute([$ma]);
            $phieu = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$phieu) {
                echo json_encode(['status' => 'error', 'message' => 'Phiếu xuất không tồn tại!']);
                exit;
            }
            if ($phieu['trang_thai'] !== 'Chờ duyệt') {
                echo json_encode(['status' => 'error', 'message' => 'Phiếu này đã được xử lý trước đó!']);
                exit;
            }

            $conn->beginTransaction();

            // Nếu duyệt -> kiểm tra tồn kho và trừ tồn kho
            if ($trang_thai === 'Đã duyệt') {
                if ($phieu['loai_xuat'] === 'Xuat ban giao') {
                    $rows = $conn->prepare("SELECT ma_sp, so_luong_xuat FROM chi_tiet_phieu_xuat_san_pham WHERE ma_phieu_xuat = ?");
                    $rows->execute([$ma]);
                    $listItems = $rows->fetchAll(PDO::FETCH_ASSOC);

                    $chkTon = $conn->prepare("SELECT so_luong_ton FROM ton_kho_san_pham WHERE ma_kho = ? AND ma_sp = ?");
                    $updTon = $conn->prepare("UPDATE ton_kho_san_pham SET so_luong_ton = so_luong_ton - ? WHERE ma_kho = ? AND ma_sp = ?");

                    foreach ($listItems as $r) {
                        $chkTon->execute([$phieu['ma_kho'], $r['ma_sp']]);
                        $ton = (float)($chkTon->fetchColumn() ?? 0);
                        if ($ton < (float)$r['so_luong_xuat']) {
                            throw new Exception("Kho {$phieu['ma_kho']} không đủ tồn kho sản phẩm {$r['ma_sp']} (Tồn: $ton, Cần xuất: {$r['so_luong_xuat']})");
                        }
                        $updTon->execute([$r['so_luong_xuat'], $phieu['ma_kho'], $r['ma_sp']]);
                    }
                } else {
                    $rows = $conn->prepare("SELECT ma_vat_tu, so_luong_xuat FROM chi_tiet_phieu_xuat_vat_tu WHERE ma_phieu_xuat = ?");
                    $rows->execute([$ma]);
                    $listItems = $rows->fetchAll(PDO::FETCH_ASSOC);

                    $chkTon = $conn->prepare("SELECT so_luong_ton FROM ton_kho_vat_tu WHERE ma_kho = ? AND ma_vat_tu = ?");
                    $updTon = $conn->prepare("UPDATE ton_kho_vat_tu SET so_luong_ton = so_luong_ton - ? WHERE ma_kho = ? AND ma_vat_tu = ?");
                    $updCt = $conn->prepare("UPDATE chi_tiet_phieu_xuat_vat_tu SET so_luong_thuc_xuat = ? WHERE ma_phieu_xuat = ? AND ma_vat_tu = ?");

                    foreach ($listItems as $r) {
                        $chkTon->execute([$phieu['ma_kho'], $r['ma_vat_tu']]);
                        $ton = (float)($chkTon->fetchColumn() ?? 0);
                        if ($ton < (float)$r['so_luong_xuat']) {
                            throw new Exception("Kho {$phieu['ma_kho']} không đủ tồn kho vật tư {$r['ma_vat_tu']} (Tồn: $ton, Cần xuất: {$r['so_luong_xuat']})");
                        }
                        $updTon->execute([$r['so_luong_xuat'], $phieu['ma_kho'], $r['ma_vat_tu']]);
                        $updCt->execute([$r['so_luong_xuat'], $ma, $r['ma_vat_tu']]);
                    }
                }
            }

            $conn->prepare("UPDATE phieu_xuat_kho SET trang_thai = ?, nguoi_duyet_phieu = ?, ly_do_tu_choi = ? WHERE ma_phieu_xuat = ?")
                 ->execute([$trang_thai, $currentUser, $trang_thai === 'Từ chối' ? $reason : null, $ma]);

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