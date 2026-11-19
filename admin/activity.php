<?php
require_once 'require_admin.php';

$activeAdminPage = 'activity';
$adminPageTitle = 'Nhật ký hoạt động';
$pageSize = 20;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = $page && $page > 0 ? $page : 1;
$roleId = (string) $adminAccess['ma_vai_tro'];

try {
    $countStmt = $conn->prepare(
        'SELECT COUNT(*) FROM nhat_ky_hoat_dong WHERE ma_vai_tro = :role_id'
    );
    $countStmt->execute([':role_id' => $roleId]);
    $totalRows = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRows / $pageSize));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $pageSize;
    $activityStmt = $conn->prepare(
        "SELECT log.ma_nhat_ky, log.hanh_dong, log.loai_doi_tuong,
                log.ma_doi_tuong, log.chi_tiet, log.thoi_gian, nd.ho_ten
         FROM nhat_ky_hoat_dong log
         LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = log.ma_nguoi_dung
         WHERE log.ma_vai_tro = :role_id
         ORDER BY log.thoi_gian DESC, log.ma_nhat_ky DESC
         LIMIT $pageSize OFFSET $offset"
    );
    $activityStmt->execute([':role_id' => $roleId]);
    $activities = $activityStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Admin activity page error: ' . $exception->getMessage());
    http_response_code(500);
    exit('Không thể tải nhật ký Admin. Hãy kiểm tra migration và nhật ký PHP.');
}

$actionLabels = [
    'APPROVE' => 'Phê duyệt',
    'REJECT' => 'Từ chối',
    'CREATE' => 'Tạo mới',
    'UPDATE' => 'Cập nhật',
    'UPDATE_PERMISSIONS' => 'Cập nhật phân quyền',
    'UPSERT' => 'Cập nhật',
    'EXPORT' => 'Xuất báo cáo',
    'ASSIGN' => 'Phân công lao động',
];
$entityLabels = [
    'request' => 'Kế hoạch sản xuất',
    'receipt' => 'Phiếu nhập kho',
    'issue' => 'Phiếu xuất kho',
    'bom' => 'Kế hoạch/BOM',
    'order' => 'Lệnh sản xuất',
    'account' => 'Tài khoản',
    'role' => 'Vai trò',
    'production_report' => 'Báo cáo sản xuất',
    'labor_assignment' => 'Phân công lao động',
];
function activity_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nhật ký Admin | MFGFlow</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
</head>
<body>
    <div class="app-shell">
        <?php include 'sidebar.php'; ?>
        <div class="workspace">
            <?php include 'topbar.php'; ?>
            <main class="dashboard admin-dashboard">
                <section class="admin-page-heading">
                    <div>
                        <span class="eyebrow"><span>QUẢN TRỊ · KIỂM TOÁN</span></span>
                        <h1>Nhật ký hoạt động Admin</h1>
                        <p>Lịch sử phê duyệt, thay đổi tài khoản, phân quyền và xuất báo cáo.</p>
                    </div>
                    <span class="connection-badge"><?= number_format($totalRows, 0, ',', '.') ?> hoạt động</span>
                </section>

                <section class="panel activity-page-panel">
                    <div class="panel-heading">
                        <div><h2>Hoạt động gần đây</h2><p>Chỉ hiển thị nhật ký thuộc vai trò quản trị viên.</p></div>
                    </div>
                    <?php if (!$activities): ?>
                        <div class="empty-state">Chưa có hoạt động Admin được ghi nhận.</div>
                    <?php else: ?>
                        <div class="activity-table-scroll">
                            <table class="activity-table">
                                <thead>
                                    <tr><th>THỜI GIAN</th><th>HOẠT ĐỘNG</th><th>ĐỐI TƯỢNG</th><th>NGƯỜI THỰC HIỆN</th><th>CHI TIẾT</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($activities as $activity): ?>
                                        <?php
                                        $action = $actionLabels[$activity['hanh_dong']] ?? $activity['hanh_dong'];
                                        $entity = $entityLabels[$activity['loai_doi_tuong']] ?? $activity['loai_doi_tuong'];
                                        ?>
                                        <tr>
                                            <td><?= activity_escape(date('d/m/Y H:i', strtotime($activity['thoi_gian']))) ?></td>
                                            <td><strong><?= activity_escape($action) ?></strong></td>
                                            <td><?= activity_escape($entity) ?><?= $activity['ma_doi_tuong'] ? ' · ' . activity_escape($activity['ma_doi_tuong']) : '' ?></td>
                                            <td><?= activity_escape($activity['ho_ten'] ?: 'Tài khoản đã xóa') ?></td>
                                            <td><?= activity_escape($activity['chi_tiet'] ?: '—') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <nav class="pagination activity-pagination" aria-label="Phân trang nhật ký">
                            <?php if ($page > 1): ?>
                                <a class="button button-outline button-small" href="?page=<?= $page - 1 ?>">Trang trước</a>
                            <?php endif; ?>
                            <span>Trang <?= $page ?> / <?= $totalPages ?></span>
                            <?php if ($page < $totalPages): ?>
                                <a class="button button-outline button-small" href="?page=<?= $page + 1 ?>">Trang sau</a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
