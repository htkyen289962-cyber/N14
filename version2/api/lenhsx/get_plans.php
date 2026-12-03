<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false]); exit;
}

require_once '../../config/database.php';

try {
    // Chỉ lấy kế hoạch 'Đã duyệt'
    $stmtPlans = $conn->query("
        SELECT kh.ma_ke_hoach, kh.ma_yeu_cau
        FROM ke_hoach_san_xuat kh
        WHERE kh.trang_thai = 'Đã duyệt'
          AND EXISTS (
              SELECT 1 FROM chi_tiet_ke_hoach_san_xuat ct
              WHERE ct.ma_ke_hoach = kh.ma_ke_hoach
                AND ct.so_luong_du_kien > COALESCE((
                    SELECT SUM(lsx.so_luong_xuat)
                    FROM lenh_san_xuat lsx
                    WHERE lsx.ma_ke_hoach = ct.ma_ke_hoach AND lsx.ma_bom = ct.ma_bom
                      AND LOWER(REPLACE(REPLACE(lsx.trang_thai, ' ', ''), '_', ''))
                          NOT IN ('hủy', 'huy', 'từchối', 'tuchoi')
                ), 0)
          )
        ORDER BY kh.ngay_lap DESC
    ");
    $plans = $stmtPlans->fetchAll(PDO::FETCH_ASSOC);

    // Lấy chi tiết sản phẩm của các kế hoạch này để JS map tự động
    $stmtDetails = $conn->query("
        SELECT ct.ma_ke_hoach, ct.ma_sp, sp.ten_sp, ct.ma_bom, ct.so_luong_du_kien,
               GREATEST(ct.so_luong_du_kien - COALESCE(SUM(lsx.so_luong_xuat), 0), 0) AS so_luong_con_lai
        FROM chi_tiet_ke_hoach_san_xuat ct
        JOIN san_pham sp ON ct.ma_sp = sp.ma_sp
        JOIN ke_hoach_san_xuat kh ON ct.ma_ke_hoach = kh.ma_ke_hoach
        LEFT JOIN lenh_san_xuat lsx ON lsx.ma_ke_hoach = ct.ma_ke_hoach AND lsx.ma_bom = ct.ma_bom
          AND LOWER(REPLACE(REPLACE(lsx.trang_thai, ' ', ''), '_', ''))
              NOT IN ('hủy', 'huy', 'từchối', 'tuchoi')
        WHERE kh.trang_thai = 'Đã duyệt'
        GROUP BY ct.ma_ke_hoach, ct.ma_sp, sp.ten_sp, ct.ma_bom, ct.so_luong_du_kien
        HAVING so_luong_con_lai > 0
    ");
    $details = $stmtDetails->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'plans' => $plans, 'details' => $details]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>