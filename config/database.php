<?php
$host = 'localhost';
$dbname = 'he_thong_quan_ly_san_xuat'; 
$username = 'root';               
$password = '';                   

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // echo "Kết nối CSDL thành công!"; 
} catch(PDOException $e) {
    die("Lỗi kết nối CSDL: " . $e->getMessage());
}
?>