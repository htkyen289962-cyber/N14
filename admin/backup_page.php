<?php
require_once 'require_admin.php';
$activeAdminPage = 'backup';
$adminPageTitle = 'Sao lưu dữ liệu';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sao lưu dữ liệu | MFGFlow</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
</head>
<body>
    <?php include '../includes/header.php'; ?>
            <main class="dashboard admin-dashboard">
                <section class="admin-page-heading">
                    <div>
                        <h1 style="font-size: 24px; font-weight: 700; color: #333;" >Sao lưu cơ sở dữ liệu</h1>
                    </div>
                </section>

                <section class="panel backup-panel">
                    <span class="backup-icon" aria-hidden="true">▧</span>
                    <div>
                        <h2 style="font-size: 18px; font-weight: 600;">Tải bản sao lưu hiện tại</h2>
    
                        <a class="button button-primary" href="backup.php">Tạo và tải tệp .SQL</a>
                    </div>
                </section>
            </main>
</body>
</html>
