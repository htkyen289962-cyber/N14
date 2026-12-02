<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false]); exit;
}

require_once '../../config/database.php';

try {
    // Chỉ lấy kế hoạch 'Đã duyệt'
    $stmtPlans = $conn->query("SELECT ma_ke_hoach, ma_yeu_cau FROM ke_hoach_san_xuat WHERE trang_thai = 'Đã duyệt' ORDER BY ngay_lap DESC");
    $plans = $stmtPlans->fetchAll(PDO::FETCH_ASSOC);

    // Chỉ trả các dòng còn số lượng được phép lập lệnh.
    $stmtDetails = $conn->query("
        SELECT ct.ma_ke_hoach, ct.ma_sp, sp.ten_sp, ct.ma_bom,
            ct.so_luong_du_kien,
            COALESCE((
                SELECT SUM(ct_total.so_luong_du_kien)
                FROM chi_tiet_ke_hoach_san_xuat ct_total
                WHERE ct_total.ma_ke_hoach = ct.ma_ke_hoach
                  AND ct_total.ma_sp = ct.ma_sp
                  AND ct_total.ma_bom = ct.ma_bom
            ), 0) AS planned_quantity,
            COALESCE((
                SELECT SUM(lsx.so_luong_xuat)
                FROM lenh_san_xuat lsx
                WHERE lsx.ma_ke_hoach = ct.ma_ke_hoach
                  AND lsx.ma_bom = ct.ma_bom
                  AND LOWER(REPLACE(REPLACE(lsx.trang_thai, ' ', ''), '_', ''))
                      NOT IN ('hủy', 'huy', 'từchối', 'tuchoi')
            ), 0) AS plan_ordered_quantity,
            COALESCE((
                SELECT SUM(ct_request.so_luong_xuat)
                FROM chi_tiet_phieu_yeu_cau_san_xuat ct_request
                WHERE ct_request.ma_yeu_cau = kh.ma_yeu_cau
                  AND ct_request.ma_sp = ct.ma_sp
            ), 0) AS request_quantity,
            COALESCE((
                SELECT SUM(lsx_request.so_luong_xuat)
                FROM lenh_san_xuat lsx_request
                INNER JOIN bom bom_request ON bom_request.ma_bom = lsx_request.ma_bom
                WHERE lsx_request.ma_yeu_cau = kh.ma_yeu_cau
                  AND bom_request.ma_sp = ct.ma_sp
                  AND LOWER(REPLACE(REPLACE(lsx_request.trang_thai, ' ', ''), '_', ''))
                      NOT IN ('hủy', 'huy', 'từchối', 'tuchoi')
            ), 0) AS request_ordered_quantity
        FROM chi_tiet_ke_hoach_san_xuat ct
        JOIN san_pham sp ON ct.ma_sp = sp.ma_sp
        JOIN ke_hoach_san_xuat kh ON ct.ma_ke_hoach = kh.ma_ke_hoach
        JOIN phieu_yeu_cau_san_xuat yc
            ON yc.ma_yeu_cau = kh.ma_yeu_cau AND yc.trang_thai = 'Đã duyệt'
        WHERE kh.trang_thai = 'Đã duyệt'
    ");
    $details = [];
    $availablePlanIds = [];
    foreach ($stmtDetails->fetchAll(PDO::FETCH_ASSOC) as $detail) {
        $planRemaining = max(
            0,
            (float) $detail['planned_quantity'] - (float) $detail['plan_ordered_quantity']
        );
        $requestRemaining = max(
            0,
            (float) $detail['request_quantity'] - (float) $detail['request_ordered_quantity']
        );
        $availableQuantity = round(min($planRemaining, $requestRemaining), 3);
        if ($availableQuantity <= 0) {
            continue;
        }

        $detail['so_luong_con_lai'] = number_format($availableQuantity, 3, '.', '');
        unset(
            $detail['planned_quantity'],
            $detail['plan_ordered_quantity'],
            $detail['request_quantity'],
            $detail['request_ordered_quantity']
        );
        $details[] = $detail;
        $availablePlanIds[$detail['ma_ke_hoach']] = true;
    }

    $plans = array_values(array_filter($plans, function ($plan) use ($availablePlanIds) {
        return isset($availablePlanIds[$plan['ma_ke_hoach']]);
    }));

    echo json_encode(['success' => true, 'plans' => $plans, 'details' => $details]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>