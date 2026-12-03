<?php
$activeAdminPage = 'plans';
$recordResource = 'plans';
$recordPageTitle = 'Kế hoạch sản xuất';
// $recordEyebrow = 'ĐIỀU HÀNH · KẾ HOẠCH SẢN XUẤT';
// $recordDescription = 'Theo dõi kế hoạch do Nhân viên Kế hoạch gửi; Admin chỉ xem chi tiết và duyệt hoặc từ chối.';
$recordStatuses = [
    'pending' => 'Chờ duyệt',
    'approved' => 'Đã duyệt',
    'rejected' => 'Từ chối',
];
$recordColumns = ['MÃ KẾ HOẠCH', 'SẢN PHẨM', 'SỐ LƯỢNG DỰ KIẾN', 'NGÀY LẬP', 'HẠN HOÀN THÀNH', 'TRẠNG THÁI'];
require 'record_list_view.php';
