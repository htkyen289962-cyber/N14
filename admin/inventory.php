<?php
$activeAdminPage = 'inventory';
$recordResource = 'inventory';
$recordPageTitle = 'Quản lý kho';
$recordEyebrow = 'QUẢN TRỊ · TỒN KHO';
// $recordDescription = 'Tra cứu tồn kho nguyên vật liệu và thành phẩm. Admin chỉ xem, không thay đổi số liệu kho.';
$recordStatuses = [];
$recordColumns = ['MÃ MẶT HÀNG', 'TÊN MẶT HÀNG', 'LOẠI', 'KHO', 'SỐ LƯỢNG TỒN', 'CẬP NHẬT'];
require 'record_list_view.php';
