<?php
// Gọi session để kiểm tra đăng nhập
require_once '../config/session.php';

// Kiểm tra bảo mật: Nếu chưa có session user_id thì đẩy về lại trang login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

if (strtolower((string) ($_SESSION['vai_tro'] ?? '')) !== 'kehoach') {
    http_response_code(403);
    exit('Trang này chỉ dành cho Nhân viên Kế hoạch.');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tổng quan hệ thống - MFGFlow</title>
    
    <!-- Import FontAwesome cho các icon trên Header -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Import CSS chung -->
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
</head>
<body>

    <!-- NHÚNG HEADER DÙNG CHUNG (Tự động đổi menu theo vai trò) -->
    <?php include '../includes/header.php'; ?>

    <!-- KHU VỰC NỘI DUNG CHÍNH CỦA TRANG (MAIN CONTENT) -->
    <main style="padding: 24px; max-width: 1440px; margin: 0 auto;">
        
        <!-- Khối card chứa nội dung -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">TỔNG QUAN</h2>
            </div>
            
            <div class="card-body" style="min-height: 500px; display: flex; align-items: center; justify-content: center; background-color: #F8FAFC; border: 2px dashed #CBD5E1; border-radius: 4px; margin: 24px;">
                
                <div style="text-align: center;">
                    <i class="fa-solid fa-chart-line text-muted" style="font-size: 40px; margin-bottom: 16px;"></i>
                    <h3 class="text-primary" style="margin-bottom: 8px;">Xin chào, <?php echo $_SESSION['ten_nguoi_dung']; ?>!</h3>
                    <p class="text-muted" style="font-size: 14px;">Bạn đang đăng nhập với vai trò: <strong><?php echo $_SESSION['vai_tro_name']; ?></strong></p>
                    <p class="text-muted" style="font-size: 13px; margin-top: 16px;">(Khu vực này dùng để tự code các biểu đồ, thống kê, bảng dữ liệu...)</p>
                </div>

            </div>
        </div>

    </main>

</body>
</html>