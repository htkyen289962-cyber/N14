<?php
require_once 'require_admin.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['backup_csrf_token'])) {
    $_SESSION['backup_csrf_token'] = bin2hex(random_bytes(32));
}

$activeAdminPage = 'backup';
$adminPageTitle = 'Sao lưu dữ liệu';

$dbName = 'Không xác định';
$tableCount = null;
$totalEstimatedRows = null;

try {
    if (isset($conn) && $conn instanceof PDO) {
        $dbName = (string) ($conn->query('SELECT DATABASE()')->fetchColumn() ?: $dbName);
        $statsStmt = $conn->query(
            'SELECT COUNT(*) AS table_count, COALESCE(SUM(TABLE_ROWS), 0) AS est_rows
             FROM information_schema.tables
             WHERE TABLE_SCHEMA = DATABASE()'
        );
        $stats = $statsStmt ? $statsStmt->fetch(PDO::FETCH_ASSOC) : null;
        if ($stats) {
            $tableCount = (int) $stats['table_count'];
            $totalEstimatedRows = (int) $stats['est_rows'];
        }
    }
} catch (Throwable $e) {
    error_log('Backup info query error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sao lưu dữ liệu</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
    <style>
        .backup-meta-list { margin: 12px 0 18px; padding-left: 18px; color: #4b5563; line-height: 1.6; }
        .backup-note { margin-top: 16px; padding: 12px 14px; background: #f8fafc; border-left: 3px solid #2563eb; font-size: 14px; color: #334155; }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <main class="dashboard admin-dashboard">
        <section class="admin-page-heading">
            <div>
                <h1 style="font-size: 24px; font-weight: 700; color: #333;">Sao lưu cơ sở dữ liệu</h1>
            </div>
        </section>

        <section class="panel backup-panel">
            <span class="backup-icon" aria-hidden="true">▧</span>
            <div>
                <h2 style="font-size: 18px; font-weight: 600;">Tải bản sao lưu hiện tại</h2>

                <ul class="backup-meta-list">
                    <li><strong>Cơ sở dữ liệu:</strong> <?= htmlspecialchars($dbName, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php if ($tableCount !== null): ?>
                        <li><strong>Số bảng:</strong> <?= number_format($tableCount, 0, ',', '.') ?> bảng (ước tính ~<?= number_format((int) $totalEstimatedRows, 0, ',', '.') ?> dòng)</li>
                    <?php endif; ?>
                    <li><strong>Thời điểm máy chủ:</strong> <?= htmlspecialchars(date('d/m/Y H:i:s'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><strong>Định dạng xuất:</strong> Tệp <code>.sql</code></li>
                </ul>

                <form action="backup.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['backup_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="button button-primary">Tạo và tải tệp .SQL</button>
                </form>

                <div class="backup-note">
                    <strong>Lưu ý bảo mật:</strong> Tệp sao lưu chứa toàn bộ dữ liệu hệ thống. Hãy lưu trữ ở nơi an toàn, tránh chia sẻ qua kênh không mã hóa và kiểm tra dung lượng trước khi thao tác trên dữ liệu lớn.
                </div>
            </div>
        </section>
    </main>
</body>
</html>