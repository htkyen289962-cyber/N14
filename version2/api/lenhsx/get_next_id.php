<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'quandoc') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../config/database.php';
$sys_host = $db_host ?? $servername ?? $host ?? '127.0.0.1';
$sys_db   = $db_name ?? $dbname ?? $database ?? 'htql_sanxuat';
$sys_user = $db_user ?? $username ?? $user ?? 'root';
$sys_pass = $db_pass ?? $password ?? $pass ?? '';

try {
    if (isset($conn)) {
        $pdo = $conn;
    } else {
        $pdo = new PDO("mysql:host=$sys_host;dbname=$sys_db;charset=utf8", $sys_user, $sys_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    // Lấy số thứ tự lớn nhất của mã lệnh bắt đầu bằng 'LSX'
    $stmtMax = $pdo->query("SELECT MAX(CAST(SUBSTRING(ma_lenh, 4) AS UNSIGNED)) FROM lenh_san_xuat WHERE ma_lenh LIKE 'LSX%'");
    $max_id = $stmtMax->fetchColumn();
    $next_id = $max_id ? (int)$max_id + 1 : 1;
    
    // Format mã mới: LSX + 3 số (VD: LSX001, LSX015)
    $ma_lenh = 'LSX' . str_pad($next_id, 3, '0', STR_PAD_LEFT);

    echo json_encode(['success' => true, 'next_id' => $ma_lenh]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi CSDL: ' . $e->getMessage()]);
}
?>