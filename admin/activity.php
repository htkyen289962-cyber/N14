<?php
require_once 'require_admin.php';

$activeAdminPage = 'activity';
$adminPageTitle = 'Nhật ký hoạt động';
$pageSize = 20;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = $page && $page > 0 ? $page : 1;
$roleId = (string) $adminAccess['ma_vai_tro'];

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

// Phân khu / nhóm hoạt động để lọc nhanh và gom nhóm
$actionGroups = [
    'all' => [
        'label' => 'Tất cả nhóm',
        'actions' => [],
    ],
    'approval' => [
        'label' => 'Phê duyệt & Từ chối',
        'actions' => ['APPROVE', 'REJECT'],
    ],
    'data_crud' => [
        'label' => 'Tạo mới & Cập nhật',
        'actions' => ['CREATE', 'UPDATE', 'UPSERT'],
    ],
    'access_labor' => [
        'label' => 'Phân quyền & Phân công',
        'actions' => ['UPDATE_PERMISSIONS', 'ASSIGN'],
    ],
    'reporting' => [
        'label' => 'Báo cáo & Xuất dữ liệu',
        'actions' => ['EXPORT'],
    ],
];

$selectedGroup = trim((string) ($_GET['group'] ?? 'all'));
if (!array_key_exists($selectedGroup, $actionGroups)) {
    $selectedGroup = 'all';
}

$selectedAction = strtoupper(trim((string) ($_GET['action'] ?? '')));
if ($selectedAction !== '' && !array_key_exists($selectedAction, $actionLabels)) {
    $selectedAction = '';
}

$selectedEntity = trim((string) ($_GET['entity'] ?? ''));
if ($selectedEntity !== '' && !array_key_exists($selectedEntity, $entityLabels)) {
    $selectedEntity = '';
}

$searchQuery = trim((string) ($_GET['q'] ?? ''));

function activity_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Xây dựng điều kiện lọc động
$whereClauses = ['log.ma_vai_tro = :role_id'];
$params = [':role_id' => $roleId];

if ($selectedAction !== '') {
    $whereClauses[] = 'log.hanh_dong = :action';
    $params[':action'] = $selectedAction;
} elseif ($selectedGroup !== 'all' && !empty($actionGroups[$selectedGroup]['actions'])) {
    $groupPlaceholders = [];
    foreach ($actionGroups[$selectedGroup]['actions'] as $idx => $actCode) {
        $ph = ':grp_act_' . $idx;
        $groupPlaceholders[] = $ph;
        $params[$ph] = $actCode;
    }
    $whereClauses[] = 'log.hanh_dong IN (' . implode(', ', $groupPlaceholders) . ')';
}

if ($selectedEntity !== '') {
    $whereClauses[] = 'log.loai_doi_tuong = :entity';
    $params[':entity'] = $selectedEntity;
}

if ($searchQuery !== '') {
    $whereClauses[] = '(log.chi_tiet LIKE :q OR log.ma_doi_tuong LIKE :q OR nd.ho_ten LIKE :q OR log.hanh_dong LIKE :q)';
    $params[':q'] = '%' . $searchQuery . '%';
}

$whereSql = implode(' AND ', $whereClauses);

try {
    $countSql = "SELECT COUNT(*)
                 FROM nhat_ky_hoat_dong log
                 LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = log.ma_nguoi_dung
                 WHERE $whereSql";
    $countStmt = $conn->prepare($countSql);
    $countStmt->execute($params);
    $totalRows = (int) $countStmt->fetchColumn();

    $totalPages = max(1, (int) ceil($totalRows / $pageSize));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $pageSize;

    $activitySql = "SELECT log.ma_nhat_ky, log.hanh_dong, log.loai_doi_tuong,
                           log.ma_doi_tuong, log.chi_tiet, log.thoi_gian, nd.ho_ten
                    FROM nhat_ky_hoat_dong log
                    LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = log.ma_nguoi_dung
                    WHERE $whereSql
                    ORDER BY log.thoi_gian DESC, log.ma_nhat_ky DESC
                    LIMIT :limit OFFSET :offset";
    $activityStmt = $conn->prepare($activitySql);
    foreach ($params as $key => $val) {
        $activityStmt->bindValue($key, $val);
    }
    $activityStmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
    $activityStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $activityStmt->execute();
    $activities = $activityStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Admin activity page error: ' . $exception->getMessage());
    http_response_code(500);
    exit('Không thể tải nhật ký Admin. Hãy kiểm tra migration và nhật ký PHP.');
}

// Gom nhóm kết quả trang hiện tại theo nhóm hoạt động (nếu muốn hiển thị phân khu ngay trên bảng)
$groupedActivities = [];
foreach ($activities as $item) {
    $matchedGroup = 'other';
    foreach ($actionGroups as $grpKey => $grpInfo) {
        if ($grpKey !== 'all' && in_array($item['hanh_dong'], $grpInfo['actions'], true)) {
            $matchedGroup = $grpKey;
            break;
        }
    }
    $groupedActivities[$matchedGroup][] = $item;
}

// Hàm tạo URL giữ nguyên bộ lọc hiện tại
function build_activity_url(array $overrides = []): string
{
    $base = [
        'group' => $_GET['group'] ?? 'all',
        'action' => $_GET['action'] ?? '',
        'entity' => $_GET['entity'] ?? '',
        'q' => $_GET['q'] ?? '',
        'page' => $_GET['page'] ?? 1,
    ];
    $merged = array_merge($base, $overrides);
    if (($merged['group'] ?? '') === 'all') {
        unset($merged['group']);
    }
    foreach ($merged as $k => $v) {
        if ($v === '' || $v === null) {
            unset($merged[$k]);
        }
    }
    $queryString = http_build_query($merged);
    return '?' . $queryString;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nhật ký Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
    <style>
        .activity-group-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
        .activity-group-tab { padding: 6px 14px; border-radius: 999px; border: 1px solid #d0d7de; text-decoration: none; color: #333; font-size: 14px; }
        .activity-group-tab.is-active { background: #1f6feb; color: #fff; border-color: #1f6feb; font-weight: 600; }
        .activity-filter-form { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 18px; align-items: center; }
        .activity-filter-form input,
        .activity-filter-form select { padding: 8px 12px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; }
        .activity-filter-form input[type="search"] { min-width: 240px; flex: 1; }
        .activity-zone-header td { background: #f6f8fa; font-weight: 600; color: #1f2328; padding: 10px 12px; }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <main class="dashboard admin-dashboard">
        <section class="admin-page-heading">
            <div>
                <h1 style="font-size: 24px; font-weight: 700; color: #333;">Nhật ký hoạt động Admin</h1>
            </div>
            <span class="connection-badge"><?= number_format($totalRows, 0, ',', '.') ?> hoạt động</span>
        </section>

        <section class="panel activity-page-panel">
            <div class="panel-heading">
                <div><h2 style="font-size: 18px; font-weight: 600;">Hoạt động gần đây</h2></div>
            </div>

            <!-- Phân khu nhanh theo nhóm hoạt động -->
            <nav class="activity-group-tabs" aria-label="Phân khu nhóm hoạt động">
                <?php foreach ($actionGroups as $grpKey => $grpInfo): ?>
                    <?php $isActive = ($selectedGroup === $grpKey && $selectedAction === ''); ?>
                    <a
                        class="activity-group-tab <?= $isActive ? 'is-active' : '' ?>"
                        href="<?= activity_escape(build_activity_url(['group' => $grpKey, 'action' => '', 'page' => 1])) ?>"
                    >
                        <?= activity_escape($grpInfo['label']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <!-- Form tìm kiếm và lọc chi tiết -->
            <form method="GET" class="activity-filter-form">
                <?php if ($selectedGroup !== 'all'): ?>
                    <input type="hidden" name="group" value="<?= activity_escape($selectedGroup) ?>">
                <?php endif; ?>

                <input
                    type="search"
                    name="q"
                    value="<?= activity_escape($searchQuery) ?>"
                    placeholder="Tìm chi tiết, mã đối tượng, người thực hiện..."
                    aria-label="Tìm kiếm nhật ký"
                >

                <select name="action" aria-label="Lọc theo hành động">
                    <option value="">-- Tất cả hành động --</option>
                    <?php foreach ($actionLabels as $actCode => $actLabel): ?>
                        <option value="<?= activity_escape($actCode) ?>" <?= $selectedAction === $actCode ? 'selected' : '' ?>>
                            <?= activity_escape($actLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="entity" aria-label="Lọc theo đối tượng">
                    <option value="">-- Tất cả đối tượng --</option>
                    <?php foreach ($entityLabels as $entCode => $entLabel): ?>
                        <option value="<?= activity_escape($entCode) ?>" <?= $selectedEntity === $entCode ? 'selected' : '' ?>>
                            <?= activity_escape($entLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="button button-small">Lọc kết quả</button>
                <a href="activity.php" class="button button-outline button-small">Đặt lại</a>
            </form>

            <?php if (!$activities): ?>
                <div class="empty-state">Không tìm thấy hoạt động nào khớp với bộ lọc hiện tại.</div>
            <?php else: ?>
                <div class="activity-table-scroll">
                    <table class="activity-table">
                        <thead>
                            <tr>
                                <th>THỜI GIAN</th>
                                <th>HOẠT ĐỘNG</th>
                                <th>ĐỐI TƯỢNG</th>
                                <th>NGƯỜI THỰC HIỆN</th>
                                <th>CHI TIẾT</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($groupedActivities as $grpKey => $rowsInGroup): ?>
                                <?php
                                $zoneTitle = $actionGroups[$grpKey]['label'] ?? 'Nhóm hoạt động khác';
                                ?>
                                <tr class="activity-zone-header">
                                    <td colspan="5">Phân khu: <?= activity_escape($zoneTitle) ?> (<?= count($rowsInGroup) ?> mục trên trang này)</td>
                                </tr>
                                <?php foreach ($rowsInGroup as $activity): ?>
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
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <nav class="pagination activity-pagination" aria-label="Phân trang nhật ký">
                    <?php if ($page > 1): ?>
                        <a class="button button-outline button-small" href="<?= activity_escape(build_activity_url(['page' => $page - 1])) ?>">Trang trước</a>
                    <?php endif; ?>
                    <span>Trang <?= $page ?> / <?= $totalPages ?></span>
                    <?php if ($page < $totalPages): ?>
                        <a class="button button-outline button-small" href="<?= activity_escape(build_activity_url(['page' => $page + 1])) ?>">Trang sau</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>