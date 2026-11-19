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
                        <span class="eyebrow"><span>QUẢN TRỊ · BẢO VỆ DỮ LIỆU</span></span>
                        <h1>Sao lưu cơ sở dữ liệu</h1>
                        <p>Tạo bản sao SQL để lưu trữ hoặc khôi phục dữ liệu hệ thống.</p>
                    </div>
                </section>

                <section class="panel backup-panel">
                    <span class="backup-icon" aria-hidden="true">▧</span>
                    <div>
                        <h2>Tải bản sao lưu hiện tại</h2>
                        <p>Tệp bao gồm cấu trúc bảng và dữ liệu trong cơ sở dữ liệu đang kết nối. Hãy lưu tệp ở nơi an toàn và chỉ chia sẻ với người được phép.</p>
                        <a class="button button-primary" href="backup.php">Tạo và tải tệp .SQL</a>
                    </div>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
