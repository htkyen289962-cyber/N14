<?php
$activeAdminPage = 'orders';
$recordResource = 'orders';
$recordPageTitle = 'Đơn hàng sản xuất';
$recordEyebrow = 'ĐIỀU HÀNH · LỆNH SẢN XUẤT';
// $recordDescription = 'Theo dõi lệnh sản xuất; Admin không tạo lệnh, chỉ xem chi tiết và xử lý lệnh chờ duyệt.';
$recordStatuses = [
    'pending' => 'Chờ duyệt',
    'ready' => 'Chờ thực hiện',
    'active' => 'Đang thực hiện',
    'completed' => 'Hoàn thành',
    'rejected' => 'Từ chối',
];
$recordColumns = ['MÃ LỆNH', 'SẢN PHẨM', 'SỐ LƯỢNG', 'NGÀY BẮT ĐẦU', 'NGÀY KẾT THÚC', 'TIẾN ĐỘ', 'TRẠNG THÁI'];
require 'record_list_view.php';
