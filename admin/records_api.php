<?php
require_once '../config/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function records_respond($statusCode, $payload)
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

if (empty($_SESSION['user_id'])) {
    records_respond(401, ['error' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.']);
}

require_once '../config/database.php';

try {
    $accessStmt = $conn->prepare(
        'SELECT trang_thai, ma_vai_tro FROM nguoi_dung WHERE ma_nguoi_dung = :user_id'
    );
    $accessStmt->execute([':user_id' => (string) $_SESSION['user_id']]);
    $access = $accessStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Admin records authorization error: ' . $exception->getMessage());
    records_respond(500, ['error' => 'Không thể xác thực quyền quản trị.']);
}

$status = strtoupper(str_replace([' ', '_'], '', (string) ($access['trang_thai'] ?? '')));
if (!$access || strtoupper((string) $access['ma_vai_tro']) !== 'VT01'
    || !in_array($status, ['ACTIVE', 'HOATDONG', 'HOẠTĐỘNG', 'ĐANGHOẠTĐỘNG'], true)) {
    records_respond(403, ['error' => 'Chức năng này chỉ dành cho quản trị viên đang hoạt động.']);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    records_respond(405, ['error' => 'API danh sách chỉ hỗ trợ xem dữ liệu.']);
}

if (empty($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}

$resource = isset($_GET['resource']) && is_string($_GET['resource']) ? $_GET['resource'] : '';
$detailId = isset($_GET['detail']) && is_string($_GET['detail']) ? trim($_GET['detail']) : '';
$pageSize = 10;
$requestedPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = $requestedPage && $requestedPage > 0 ? $requestedPage : 1;
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$search = function_exists('mb_substr') ? mb_substr($search, 0, 100, 'UTF-8') : substr($search, 0, 100);
$month = isset($_GET['month']) && is_string($_GET['month']) ? $_GET['month'] : '';
$month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : '';
$filterStatus = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';

function records_status_group($status)
{
    $groups = [
        'pending' => ['choduyet', 'pending', 'chờduyệt', 'chuaduyet', 'chưaduyệt'],
        'approved' => ['daduyet', 'approved'],
        'ready' => ['chothuchien', 'chờthựchiện'],
        'active' => ['dangthuchien', 'đangthựchiện', 'inprogress'],
        'completed' => ['hoanthanh', 'completed'],
        'rejected' => ['tuchoi', 'rejected'],
        'cancelled' => ['huy', 'cancelled', 'canceled'],
    ];
    return isset($groups[$status]) ? $groups[$status] : [];
}

function records_pending_status($status)
{
    $normalized = strtolower(str_replace([' ', '_'], '', (string) $status));
    return in_array($normalized, ['choduyet', 'pending', 'chờduyệt', 'chuaduyet', 'chưaduyệt'], true);
}

function records_detail_field($label, $value)
{
    return ['label' => $label, 'value' => $value === null || $value === '' ? '—' : (string) $value];
}

try {
    if ($detailId !== '') {
        $fields = [];
        $items = [];
        $document = ['title' => '', 'can_review' => false, 'review_type' => null, 'review_id' => $detailId];

        if ($resource === 'requests') {
            $stmt = $conn->prepare(
                'SELECT yc.ma_yeu_cau, yc.ngay_yeu_cau, yc.ngay_can_hoan_thanh,
                        yc.muc_dich, yc.trang_thai, yc.ly_do_tu_choi,
                        creator.ho_ten AS creator_name, reviewer.ho_ten AS reviewer_name
                 FROM phieu_yeu_cau_san_xuat yc
                 LEFT JOIN nguoi_dung creator ON creator.ma_nguoi_dung = yc.nguoi_lap_phieu
                 LEFT JOIN nguoi_dung reviewer ON reviewer.ma_nguoi_dung = yc.nguoi_duyet_phieu
                 WHERE yc.ma_yeu_cau = :record_id'
            );
            $stmt->execute([':record_id' => $detailId]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$record) {
                records_respond(404, ['error' => 'Không tìm thấy yêu cầu sản xuất.']);
            }
            $itemStmt = $conn->prepare(
                'SELECT sp.ma_sp AS item_id, sp.ten_sp AS item_name,
                        ct.so_luong_xuat AS quantity, sp.don_vi_tinh AS unit, ct.ghi_chu AS note
                 FROM chi_tiet_phieu_yeu_cau_san_xuat ct
                 INNER JOIN san_pham sp ON sp.ma_sp = ct.ma_sp
                 WHERE ct.ma_yeu_cau = :record_id
                 ORDER BY sp.ten_sp'
            );
            $itemStmt->execute([':record_id' => $detailId]);
            $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
            $fields = [
                records_detail_field('Mã yêu cầu', $record['ma_yeu_cau']),
                records_detail_field('Ngày yêu cầu', $record['ngay_yeu_cau']),
                records_detail_field('Ngày cần hoàn thành', $record['ngay_can_hoan_thanh']),
                records_detail_field('Trạng thái', $record['trang_thai']),
                records_detail_field('Người lập', $record['creator_name']),
                records_detail_field('Người duyệt', $record['reviewer_name']),
                records_detail_field('Lý do từ chối', $record['ly_do_tu_choi']),
                records_detail_field('Mục đích', $record['muc_dich']),
            ];
            $document['title'] = 'Chi tiết yêu cầu sản xuất ' . $detailId;
            $document['can_review'] = records_pending_status($record['trang_thai']);
            $document['review_type'] = 'request';
        } elseif ($resource === 'plans') {
            $stmt = $conn->prepare(
                'SELECT kh.ma_ke_hoach, kh.ma_yeu_cau, kh.ngay_lap,
                        kh.thoi_gian_du_kien, kh.ghi_chu, kh.trang_thai, kh.ly_do_tu_choi,
                        yc.ngay_can_hoan_thanh, yc.muc_dich,
                        creator.ho_ten AS creator_name, reviewer.ho_ten AS reviewer_name
                 FROM ke_hoach_san_xuat kh
                 LEFT JOIN phieu_yeu_cau_san_xuat yc ON yc.ma_yeu_cau = kh.ma_yeu_cau
                 LEFT JOIN nguoi_dung creator ON creator.ma_nguoi_dung = kh.nguoi_lap
                 LEFT JOIN nguoi_dung reviewer ON reviewer.ma_nguoi_dung = kh.nguoi_xu_ly
                 WHERE kh.ma_ke_hoach = :record_id'
            );
            $stmt->execute([':record_id' => $detailId]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$record) {
                records_respond(404, ['error' => 'Không tìm thấy kế hoạch sản xuất.']);
            }
            $itemStmt = $conn->prepare(
                'SELECT sp.ma_sp AS item_id, sp.ten_sp AS item_name,
                        ct.so_luong_du_kien AS quantity, sp.don_vi_tinh AS unit, ct.ma_bom AS note
                 FROM chi_tiet_ke_hoach_san_xuat ct
                 INNER JOIN san_pham sp ON sp.ma_sp = ct.ma_sp
                 WHERE ct.ma_ke_hoach = :record_id
                 ORDER BY sp.ten_sp'
            );
            $itemStmt->execute([':record_id' => $detailId]);
            $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
            $fields = [
                records_detail_field('Mã kế hoạch', $record['ma_ke_hoach']),
                records_detail_field('Mã yêu cầu nguồn', $record['ma_yeu_cau']),
                records_detail_field('Ngày lập', $record['ngay_lap']),
                records_detail_field('Ngày cần hoàn thành', $record['ngay_can_hoan_thanh']),
                records_detail_field('Trạng thái', $record['trang_thai']),
                records_detail_field('Người lập', $record['creator_name']),
                records_detail_field('Người duyệt', $record['reviewer_name']),
                records_detail_field('Lý do từ chối', $record['ly_do_tu_choi']),
                records_detail_field('Mục đích', $record['muc_dich']),
                records_detail_field('Ghi chú kế hoạch', $record['ghi_chu']),
            ];
            $document['title'] = 'Chi tiết kế hoạch ' . $detailId;
            $document['can_review'] = false;
            $document['review_type'] = 'plan';
        } elseif ($resource === 'orders') {
            $stmt = $conn->prepare(
                'SELECT lsx.ma_lenh, lsx.so_luong_xuat, lsx.ngay_bat_dau, lsx.han_hoan_thanh,
                        lsx.ngay_tao, lsx.trang_thai, lsx.ly_do_tu_choi, lsx.ma_yeu_cau, yc.muc_dich,
                        lsx.ma_bom, bom.version AS bom_version, sp.ma_sp, sp.ten_sp,
                        creator.ho_ten AS creator_name
                 FROM lenh_san_xuat lsx
                 LEFT JOIN phieu_yeu_cau_san_xuat yc ON yc.ma_yeu_cau = lsx.ma_yeu_cau
                 LEFT JOIN bom ON bom.ma_bom = lsx.ma_bom
                 LEFT JOIN san_pham sp ON sp.ma_sp = bom.ma_sp
                 LEFT JOIN nguoi_dung creator ON creator.ma_nguoi_dung = lsx.ma_nguoi_dung
                 WHERE lsx.ma_lenh = :record_id'
            );
            $stmt->execute([':record_id' => $detailId]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$record) {
                records_respond(404, ['error' => 'Không tìm thấy lệnh sản xuất.']);
            }
            $progressStmt = $conn->prepare(
                'SELECT COALESCE(SUM(so_luong_dat), 0) AS good_units,
                        COALESCE(SUM(so_luong_phe_pham), 0) AS scrap_units
                 FROM tien_do_san_xuat
                 WHERE ma_lenh = :record_id'
            );
            $progressStmt->execute([':record_id' => $detailId]);
            $progress = $progressStmt->fetch(PDO::FETCH_ASSOC);
            $itemStmt = $conn->prepare(
                'SELECT vt.ma_vat_tu AS item_id, vt.ten_vat_tu AS item_name,
                        ct.so_luong_can_cap AS quantity, vt.don_vi_tinh AS unit, ct.ghi_chu AS note
                 FROM chi_tiet_lenh_san_xuat ct
                 INNER JOIN vat_tu vt ON vt.ma_vat_tu = ct.ma_vat_tu
                 WHERE ct.ma_lenh = :record_id
                 ORDER BY vt.ten_vat_tu'
            );
            $itemStmt->execute([':record_id' => $detailId]);
            $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$items && $record['ma_bom']) {
                $bomItemsStmt = $conn->prepare(
                    'SELECT vt.ma_vat_tu AS item_id, vt.ten_vat_tu AS item_name,
                            (ctb.dinh_luong * :quantity) AS quantity,
                            vt.don_vi_tinh AS unit, NULL AS note
                     FROM chi_tiet_bom ctb
                     INNER JOIN vat_tu vt ON vt.ma_vat_tu = ctb.ma_vat_tu
                     WHERE ctb.ma_bom = :bom_id
                     ORDER BY vt.ten_vat_tu'
                );
                $bomItemsStmt->execute([
                    ':quantity' => $record['so_luong_xuat'],
                    ':bom_id' => $record['ma_bom'],
                ]);
                $items = $bomItemsStmt->fetchAll(PDO::FETCH_ASSOC);
            }
            $fields = [
                records_detail_field('Mã lệnh', $record['ma_lenh']),
                records_detail_field('Sản phẩm', $record['ten_sp']),
                records_detail_field('Số lượng', $record['so_luong_xuat']),
                records_detail_field('Sản lượng đạt', $progress['good_units']),
                records_detail_field('Phế phẩm', $progress['scrap_units']),
                records_detail_field('Ngày bắt đầu', $record['ngay_bat_dau']),
                records_detail_field('Hạn hoàn thành', $record['han_hoan_thanh']),
                records_detail_field('Trạng thái', $record['trang_thai']),
                records_detail_field('Lý do từ chối', $record['ly_do_tu_choi']),
                records_detail_field('Kế hoạch nguồn', $record['ma_yeu_cau']),
                records_detail_field('BOM', $record['ma_bom'] . ($record['bom_version'] ? ' · phiên bản ' . $record['bom_version'] : '')),
                records_detail_field('Người lập', $record['creator_name']),
                records_detail_field('Mục đích kế hoạch', $record['muc_dich']),
            ];
            $document['title'] = 'Chi tiết lệnh ' . $detailId;
            $document['can_review'] = records_pending_status($record['trang_thai']);
            $document['review_type'] = 'order';
        } elseif ($resource === 'bom') {
            $stmt = $conn->prepare(
                'SELECT b.ma_bom, b.version, b.ngay_tao, b.ngay_het_hieu_luc, b.trang_thai, b.ly_do_tu_choi,
                        b.ghi_chu, sp.ma_sp, sp.ten_sp, creator.ho_ten AS creator_name,
                        reviewer.ho_ten AS reviewer_name
                 FROM bom b
                 LEFT JOIN san_pham sp ON sp.ma_sp = b.ma_sp
                 LEFT JOIN nguoi_dung creator ON creator.ma_nguoi_dung = b.nguoi_lap_bom
                 LEFT JOIN nguoi_dung reviewer ON reviewer.ma_nguoi_dung = b.nguoi_duyet_bom
                 WHERE b.ma_bom = :record_id'
            );
            $stmt->execute([':record_id' => $detailId]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$record) {
                records_respond(404, ['error' => 'Không tìm thấy BOM.']);
            }
            $itemStmt = $conn->prepare(
                'SELECT vt.ma_vat_tu AS item_id, vt.ten_vat_tu AS item_name,
                        ctb.dinh_luong AS quantity, vt.don_vi_tinh AS unit, NULL AS note
                 FROM chi_tiet_bom ctb
                 INNER JOIN vat_tu vt ON vt.ma_vat_tu = ctb.ma_vat_tu
                 WHERE ctb.ma_bom = :record_id
                 ORDER BY vt.ten_vat_tu'
            );
            $itemStmt->execute([':record_id' => $detailId]);
            $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
            $fields = [
                records_detail_field('Mã BOM', $record['ma_bom']),
                records_detail_field('Sản phẩm', $record['ten_sp']),
                records_detail_field('Phiên bản', $record['version']),
                records_detail_field('Ngày tạo', $record['ngay_tao']),
                records_detail_field('Ngày hết hiệu lực', $record['ngay_het_hieu_luc']),
                records_detail_field('Trạng thái', $record['trang_thai']),
                records_detail_field('Người lập', $record['creator_name']),
                records_detail_field('Người duyệt', $record['reviewer_name']),
                records_detail_field('Lý do từ chối', $record['ly_do_tu_choi']),
                records_detail_field('Ghi chú', $record['ghi_chu']),
            ];
            $document['title'] = 'Chi tiết BOM ' . $detailId;
            $document['can_review'] = records_pending_status($record['trang_thai']);
            $document['review_type'] = 'bom';
        } elseif ($resource === 'receipts' || $resource === 'issues') {
            $isReceipt = $resource === 'receipts';
            $table = $isReceipt ? 'phieu_nhap_kho' : 'phieu_xuat_kho';
            $idColumn = $isReceipt ? 'ma_phieu_nhap' : 'ma_phieu_xuat';
            $kindColumn = $isReceipt ? 'loai_nhap' : 'loai_xuat';
            $reasonColumn = $isReceipt ? 'ly_do_nhap' : 'ly_do_xuat';
            $fieldType = $isReceipt ? 'Phiếu nhập kho' : 'Phiếu xuất kho';
            $reviewType = $isReceipt ? 'receipt' : 'issue';
            $stmt = $conn->prepare(
                "SELECT doc.`$idColumn` AS document_id, doc.ngay_lap, doc.`$kindColumn` AS document_kind,
                        doc.`$reasonColumn` AS reason, doc.trang_thai, doc.ly_do_tu_choi AS rejection_reason, doc.ma_lenh,
                        k.ma_kho, k.ten_kho, creator.ho_ten AS creator_name,
                        reviewer.ho_ten AS reviewer_name
                 FROM `$table` doc
                 LEFT JOIN kho k ON k.ma_kho = doc.ma_kho
                 LEFT JOIN nguoi_dung creator ON creator.ma_nguoi_dung = doc.nguoi_lap_phieu
                 LEFT JOIN nguoi_dung reviewer ON reviewer.ma_nguoi_dung = doc.nguoi_duyet_phieu
                 WHERE doc.`$idColumn` = :record_id"
            );
            $stmt->execute([':record_id' => $detailId]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$record) {
                records_respond(404, ['error' => 'Không tìm thấy phiếu kho.']);
            }
            if ($isReceipt) {
                $itemSql = "SELECT 'Vật tư' AS item_type, vt.ma_vat_tu AS item_id,
                                   vt.ten_vat_tu AS item_name, ct.so_luong_thuc_xuat AS quantity,
                                   vt.don_vi_tinh AS unit, ct.ghi_chu AS note
                            FROM chi_tiet_phieu_nhap_vat_tu ct
                            INNER JOIN vat_tu vt ON vt.ma_vat_tu = ct.ma_vat_tu
                            WHERE ct.ma_phieu_nhap = :record_id_material
                            UNION ALL
                            SELECT 'Thành phẩm', sp.ma_sp, sp.ten_sp, ct.so_luong_thuc_xuat,
                                   sp.don_vi_tinh, ct.ghi_chu
                            FROM chi_tiet_phieu_nhap_san_pham ct
                            INNER JOIN san_pham sp ON sp.ma_sp = ct.ma_sp
                            WHERE ct.ma_phieu_nhap = :record_id_product";
            } else {
                $itemSql = "SELECT 'Vật tư' AS item_type, vt.ma_vat_tu AS item_id,
                                   vt.ten_vat_tu AS item_name,
                                   COALESCE(ct.so_luong_thuc_xuat, ct.so_luong_xuat) AS quantity,
                                   vt.don_vi_tinh AS unit, ct.ghi_chu AS note
                            FROM chi_tiet_phieu_xuat_vat_tu ct
                            INNER JOIN vat_tu vt ON vt.ma_vat_tu = ct.ma_vat_tu
                            WHERE ct.ma_phieu_xuat = :record_id_material
                            UNION ALL
                            SELECT 'Thành phẩm', sp.ma_sp, sp.ten_sp, ct.so_luong_xuat,
                                   sp.don_vi_tinh, ct.ghi_chu
                            FROM chi_tiet_phieu_xuat_san_pham ct
                            INNER JOIN san_pham sp ON sp.ma_sp = ct.ma_sp
                            WHERE ct.ma_phieu_xuat = :record_id_product";
            }
            $itemStmt = $conn->prepare($itemSql);
            $itemStmt->execute([
                ':record_id_material' => $detailId,
                ':record_id_product' => $detailId,
            ]);
            $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
            $fields = [
                records_detail_field($fieldType, $record['document_id']),
                records_detail_field('Ngày lập', $record['ngay_lap']),
                records_detail_field('Loại phiếu', $record['document_kind']),
                records_detail_field('Kho', $record['ten_kho'] . ' · ' . $record['ma_kho']),
                records_detail_field('Lệnh liên quan', $record['ma_lenh']),
                records_detail_field('Trạng thái', $record['trang_thai']),
                records_detail_field('Người lập', $record['creator_name']),
                records_detail_field('Người duyệt', $record['reviewer_name']),
                records_detail_field('Lý do', $record['reason']),
                records_detail_field('Lý do từ chối', $record['rejection_reason']),
            ];
            $document['title'] = $fieldType . ' ' . $detailId;
            $document['can_review'] = records_pending_status($record['trang_thai']);
            $document['review_type'] = $reviewType;
        } elseif ($resource === 'inventory') {
            $itemType = isset($_GET['item_type']) && is_string($_GET['item_type']) ? $_GET['item_type'] : '';
            $warehouseId = isset($_GET['warehouse_id']) && is_string($_GET['warehouse_id']) ? $_GET['warehouse_id'] : '';
            if ($itemType === 'material') {
                $stmt = $conn->prepare(
                    'SELECT tv.ma_vat_tu AS item_id, vt.ten_vat_tu AS item_name,
                            lv.ten_loai_vt AS category_name, vt.don_vi_tinh AS unit,
                            tv.so_luong_ton AS quantity, tv.ngay_cap_nhat AS updated_at,
                            k.ma_kho, k.ten_kho, k.dia_chi, lk.ten_loai_kho AS warehouse_type
                     FROM ton_kho_vat_tu tv
                     INNER JOIN vat_tu vt ON vt.ma_vat_tu = tv.ma_vat_tu
                     INNER JOIN loai_vat_tu lv ON lv.ma_loai_vt = vt.ma_loai_vt
                     INNER JOIN kho k ON k.ma_kho = tv.ma_kho
                     INNER JOIN loai_kho lk ON lk.ma_loai_kho = k.ma_loai_kho
                     WHERE tv.ma_vat_tu = :item_id AND tv.ma_kho = :warehouse_id'
                );
            } elseif ($itemType === 'product') {
                $stmt = $conn->prepare(
                    'SELECT tp.ma_sp AS item_id, sp.ten_sp AS item_name,
                            lsp.ten_loai_sp AS category_name, sp.don_vi_tinh AS unit,
                            tp.so_luong_ton AS quantity, tp.ngay_cap_nhat AS updated_at,
                            k.ma_kho, k.ten_kho, k.dia_chi, lk.ten_loai_kho AS warehouse_type
                     FROM ton_kho_san_pham tp
                     INNER JOIN san_pham sp ON sp.ma_sp = tp.ma_sp
                     INNER JOIN loai_san_pham lsp ON lsp.ma_loai_sp = sp.ma_loai_sp
                     INNER JOIN kho k ON k.ma_kho = tp.ma_kho
                     INNER JOIN loai_kho lk ON lk.ma_loai_kho = k.ma_loai_kho
                     WHERE tp.ma_sp = :item_id AND tp.ma_kho = :warehouse_id'
                );
            } else {
                records_respond(422, ['error' => 'Loại tồn kho không hợp lệ.']);
            }
            $stmt->execute([':item_id' => $detailId, ':warehouse_id' => $warehouseId]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$record) {
                records_respond(404, ['error' => 'Không tìm thấy mặt hàng trong kho.']);
            }
            $fields = [
                records_detail_field('Mã mặt hàng', $record['item_id']),
                records_detail_field('Tên mặt hàng', $record['item_name']),
                records_detail_field('Loại mặt hàng', $record['category_name']),
                records_detail_field('Kho', $record['ten_kho'] . ' · ' . $record['ma_kho']),
                records_detail_field('Loại kho', $record['warehouse_type']),
                records_detail_field('Địa chỉ kho', $record['dia_chi']),
                records_detail_field('Số lượng tồn', $record['quantity'] . ' ' . $record['unit']),
                records_detail_field('Cập nhật lúc', $record['updated_at']),
            ];
            $document['title'] = 'Chi tiết tồn kho ' . $detailId;
        } else {
            records_respond(422, ['error' => 'Loại chi tiết không được hỗ trợ.']);
        }

        records_respond(200, [
            'csrf_token' => $_SESSION['admin_csrf_token'],
            'document' => $document,
            'fields' => $fields,
            'items' => $items,
        ]);
    }

    $where = [];
    $parameters = [];

    if ($resource === 'requests') {
        $from = ' FROM phieu_yeu_cau_san_xuat yc
                  LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = yc.nguoi_lap_phieu';
        if ($search !== '') {
            $where[] = '(yc.ma_yeu_cau LIKE :q_code OR yc.muc_dich LIKE :q_purpose
                         OR nd.ho_ten LIKE :q_creator)';
            $parameters[':q_code'] = '%' . $search . '%';
            $parameters[':q_purpose'] = '%' . $search . '%';
            $parameters[':q_creator'] = '%' . $search . '%';
        }
        if ($month !== '') {
            $where[] = "DATE_FORMAT(yc.ngay_yeu_cau, '%Y-%m') = :month";
            $parameters[':month'] = $month;
        }
        $statusValues = records_status_group($filterStatus);
        if ($statusValues) {
            $placeholders = [];
            foreach ($statusValues as $index => $value) {
                $key = ':status_' . $index;
                $placeholders[] = $key;
                $parameters[$key] = $value;
            }
            $where[] = "LOWER(REPLACE(REPLACE(yc.trang_thai, ' ', ''), '_', '')) IN (" . implode(', ', $placeholders) . ')';
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $countStmt = $conn->prepare('SELECT COUNT(*)' . $from . $whereSql);
        $countStmt->execute($parameters);
        $totalRows = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($totalRows / $pageSize));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $pageSize;
        $listStmt = $conn->prepare(
            "SELECT yc.ma_yeu_cau AS record_id, yc.ngay_yeu_cau AS record_date,
                    yc.ngay_can_hoan_thanh AS due_date, yc.trang_thai AS status,
                    yc.muc_dich AS purpose, nd.ho_ten AS creator_name
             $from $whereSql
             ORDER BY yc.ngay_yeu_cau DESC, yc.ma_yeu_cau DESC
             LIMIT $pageSize OFFSET $offset"
        );
        $listStmt->execute($parameters);
        $records = $listStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($records as &$record) {
            $record['can_review'] = records_pending_status($record['status']);
        }
        unset($record);
    } elseif ($resource === 'plans') {
        $from = ' FROM ke_hoach_san_xuat kh
                  LEFT JOIN phieu_yeu_cau_san_xuat yc ON yc.ma_yeu_cau = kh.ma_yeu_cau
                  LEFT JOIN chi_tiet_ke_hoach_san_xuat ct ON ct.ma_ke_hoach = kh.ma_ke_hoach
                  LEFT JOIN san_pham sp ON sp.ma_sp = ct.ma_sp
                  LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = kh.nguoi_lap';
        if ($search !== '') {
            $where[] = '(kh.ma_ke_hoach LIKE :q_code OR sp.ten_sp LIKE :q_name
                         OR kh.ma_yeu_cau LIKE :q_detail OR kh.ghi_chu LIKE :q_person
                         OR nd.ho_ten LIKE :q_creator)';
            $parameters[':q_code'] = '%' . $search . '%';
            $parameters[':q_name'] = '%' . $search . '%';
            $parameters[':q_detail'] = '%' . $search . '%';
            $parameters[':q_person'] = '%' . $search . '%';
            $parameters[':q_creator'] = '%' . $search . '%';
        }
        if ($month !== '') {
            $where[] = "DATE_FORMAT(kh.ngay_lap, '%Y-%m') = :month";
            $parameters[':month'] = $month;
        }
        $statusValues = records_status_group($filterStatus);
        if ($statusValues) {
            $placeholders = [];
            foreach ($statusValues as $index => $value) {
                $key = ':status_' . $index;
                $placeholders[] = $key;
                $parameters[$key] = $value;
            }
            $where[] = "LOWER(REPLACE(REPLACE(kh.trang_thai, ' ', ''), '_', '')) IN (" . implode(', ', $placeholders) . ')';
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $countStmt = $conn->prepare('SELECT COUNT(DISTINCT kh.ma_ke_hoach)' . $from . $whereSql);
        $countStmt->execute($parameters);
        $totalRows = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($totalRows / $pageSize));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $pageSize;
        $listStmt = $conn->prepare(
            "SELECT kh.ma_ke_hoach AS record_id, kh.ngay_lap AS record_date,
                    kh.thoi_gian_du_kien AS due_date, kh.trang_thai AS status,
                    kh.ghi_chu AS description, nd.ho_ten AS creator_name,
                    COALESCE(SUM(ct.so_luong_du_kien), 0) AS quantity,
                    GROUP_CONCAT(DISTINCT sp.ten_sp ORDER BY sp.ten_sp SEPARATOR ', ') AS products
             $from $whereSql
             GROUP BY kh.ma_ke_hoach, kh.ngay_lap, kh.thoi_gian_du_kien,
                      kh.trang_thai, kh.ghi_chu, nd.ho_ten
             ORDER BY kh.ngay_lap DESC, kh.ma_ke_hoach DESC
             LIMIT $pageSize OFFSET $offset"
        );
        $listStmt->execute($parameters);
        $records = $listStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($records as &$record) {
            $record['can_review'] = records_pending_status($record['status']);
        }
        unset($record);
    } elseif ($resource === 'orders') {
        $from = ' FROM lenh_san_xuat lsx
                  LEFT JOIN bom ON bom.ma_bom = lsx.ma_bom
                  LEFT JOIN san_pham sp ON sp.ma_sp = bom.ma_sp
                  LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = lsx.ma_nguoi_dung';
        if ($search !== '') {
            $where[] = '(lsx.ma_lenh LIKE :q_code OR sp.ten_sp LIKE :q_name
                         OR lsx.ma_yeu_cau LIKE :q_detail OR lsx.trang_thai LIKE :q_status
                         OR nd.ho_ten LIKE :q_person)';
            $parameters[':q_code'] = '%' . $search . '%';
            $parameters[':q_name'] = '%' . $search . '%';
            $parameters[':q_detail'] = '%' . $search . '%';
            $parameters[':q_status'] = '%' . $search . '%';
            $parameters[':q_person'] = '%' . $search . '%';
        }
        if ($month !== '') {
            $where[] = "DATE_FORMAT(lsx.ngay_bat_dau, '%Y-%m') = :month";
            $parameters[':month'] = $month;
        }
        $statusValues = records_status_group($filterStatus);
        if ($statusValues) {
            $placeholders = [];
            foreach ($statusValues as $index => $value) {
                $key = ':status_' . $index;
                $placeholders[] = $key;
                $parameters[$key] = $value;
            }
            $where[] = "LOWER(REPLACE(REPLACE(lsx.trang_thai, ' ', ''), '_', '')) IN (" . implode(', ', $placeholders) . ')';
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $countStmt = $conn->prepare('SELECT COUNT(*)' . $from . $whereSql);
        $countStmt->execute($parameters);
        $totalRows = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($totalRows / $pageSize));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $pageSize;
        $listStmt = $conn->prepare(
            "SELECT lsx.ma_lenh AS record_id, lsx.so_luong_xuat AS quantity,
                    lsx.ngay_bat_dau AS start_date, lsx.han_hoan_thanh AS due_date,
                    lsx.ngay_tao AS record_date, lsx.trang_thai AS status,
                    lsx.ma_yeu_cau AS request_id, sp.ten_sp AS product_name,
                    nd.ho_ten AS creator_name,
                    COALESCE(progress.good_units, 0) AS good_units,
                    COALESCE(progress.scrap_units, 0) AS scrap_units
             $from
             LEFT JOIN (
                 SELECT ma_lenh, SUM(so_luong_dat) AS good_units,
                        SUM(so_luong_phe_pham) AS scrap_units
                 FROM tien_do_san_xuat GROUP BY ma_lenh
             ) progress ON progress.ma_lenh = lsx.ma_lenh
             $whereSql
             ORDER BY lsx.ngay_tao DESC, lsx.ma_lenh DESC
             LIMIT $pageSize OFFSET $offset"
        );
        $listStmt->execute($parameters);
        $records = $listStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($records as &$record) {
            $record['can_review'] = records_pending_status($record['status']);
        }
        unset($record);
    } elseif ($resource === 'inventory') {
        $inventorySql = "SELECT 'material' AS item_type, tv.ma_vat_tu AS item_id,
                                vt.ten_vat_tu AS item_name, lv.ten_loai_vt AS category_name,
                                vt.don_vi_tinh AS unit, tv.so_luong_ton AS quantity,
                                tv.ngay_cap_nhat AS updated_at, k.ma_kho AS warehouse_id,
                                k.ten_kho AS warehouse_name, lk.ten_loai_kho AS warehouse_type,
                                k.dia_chi AS warehouse_address
                         FROM ton_kho_vat_tu tv
                         INNER JOIN vat_tu vt ON vt.ma_vat_tu = tv.ma_vat_tu
                         INNER JOIN loai_vat_tu lv ON lv.ma_loai_vt = vt.ma_loai_vt
                         INNER JOIN kho k ON k.ma_kho = tv.ma_kho
                         INNER JOIN loai_kho lk ON lk.ma_loai_kho = k.ma_loai_kho
                         UNION ALL
                         SELECT 'product', tp.ma_sp, sp.ten_sp, lsp.ten_loai_sp,
                                sp.don_vi_tinh, tp.so_luong_ton, tp.ngay_cap_nhat,
                                k.ma_kho, k.ten_kho, lk.ten_loai_kho, k.dia_chi
                         FROM ton_kho_san_pham tp
                         INNER JOIN san_pham sp ON sp.ma_sp = tp.ma_sp
                         INNER JOIN loai_san_pham lsp ON lsp.ma_loai_sp = sp.ma_loai_sp
                         INNER JOIN kho k ON k.ma_kho = tp.ma_kho
                         INNER JOIN loai_kho lk ON lk.ma_loai_kho = k.ma_loai_kho";
        $inventoryWhere = [];
        $inventoryParams = [];
        if ($search !== '') {
            $inventoryWhere[] = '(item_id LIKE :q_id OR item_name LIKE :q_name
                                  OR category_name LIKE :q_category OR warehouse_name LIKE :q_warehouse)';
            foreach (['id', 'name', 'category', 'warehouse'] as $key) {
                $inventoryParams[':q_' . $key] = '%' . $search . '%';
            }
        }
        $warehouseId = isset($_GET['warehouse']) && is_string($_GET['warehouse']) ? $_GET['warehouse'] : '';
        if ($warehouseId !== '') {
            $inventoryWhere[] = 'warehouse_id = :warehouse';
            $inventoryParams[':warehouse'] = $warehouseId;
        }
        $inventoryWhereSql = $inventoryWhere ? ' WHERE ' . implode(' AND ', $inventoryWhere) : '';
        $countStmt = $conn->prepare('SELECT COUNT(*) FROM (' . $inventorySql . ') inventory_rows' . $inventoryWhereSql);
        $countStmt->execute($inventoryParams);
        $totalRows = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($totalRows / $pageSize));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $pageSize;
        $listStmt = $conn->prepare(
            'SELECT * FROM (' . $inventorySql . ') inventory_rows' . $inventoryWhereSql .
            " ORDER BY warehouse_name, item_name LIMIT $pageSize OFFSET $offset"
        );
        $listStmt->execute($inventoryParams);
        $records = $listStmt->fetchAll(PDO::FETCH_ASSOC);
        $warehouses = $conn->query(
            'SELECT ma_kho AS warehouse_id, ten_kho AS warehouse_name
             FROM kho ORDER BY ten_kho'
        )->fetchAll(PDO::FETCH_ASSOC);
    } else {
        records_respond(422, ['error' => 'Loại danh sách không được hỗ trợ.']);
    }

    records_respond(200, [
        'csrf_token' => $_SESSION['admin_csrf_token'],
        'resource' => $resource,
        'records' => $records,
        'warehouses' => isset($warehouses) ? $warehouses : [],
        'pagination' => [
            'page' => $page,
            'total_pages' => $totalPages,
            'total' => $totalRows,
        ],
    ]);
} catch (PDOException $exception) {
    error_log('Admin records API error: ' . $exception->getMessage());
    records_respond(500, ['error' => 'Không thể tải dữ liệu. Hãy kiểm tra cấu trúc CSDL và nhật ký lỗi PHP.']);
}
