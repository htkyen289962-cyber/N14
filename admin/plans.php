<?php
$activeAdminPage = 'requests';
$recordResource = 'requests';
$recordPageTitle = 'Yêu cầu sản xuất';
// $recordEyebrow = 'ĐIỀU HÀNH · KẾ HOẠCH SẢN XUẤT';
$recordDescription = '';
$recordStatuses = [
    'pending' => 'Chờ duyệt',
    'approved' => 'Đã duyệt',
    'rejected' => 'Từ chối',
];
$recordColumns = ['MÃ YÊU CẦU', 'NGÀY YÊU CẦU', 'HẠN HOÀN THÀNH', 'NGƯỜI LẬP', 'MỤC ĐÍCH', 'TRẠNG THÁI'];
require 'record_list_view.php';
