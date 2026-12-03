# Ghi chú cập nhật source code MFGFlow

## 1. Quy ước vai trò được áp dụng

Đồ án giữ nguyên 4 vai trò. `VT01 - Quản trị viên` đại diện Giám đốc trong phạm vi đồ án và có quyền phê duyệt/từ chối kế hoạch sản xuất. Vai trò này đồng thời quản trị tài khoản, phân quyền và cấu hình hệ thống.

- `VT01` / `admin`: Quản trị viên (đại diện Giám đốc).
- `VT02` / `quandoc`: Quản đốc, điều phối sản xuất và quản lý kho.
- `VT03` / `kehoach`: Nhân viên kế hoạch, lập và điều chỉnh kế hoạch.
- `VT04` / `congnhan`: Công nhân, cập nhật thực hiện sản xuất.

## 2. Các điểm đã cập nhật

- Chuyển quyền duyệt/từ chối kế hoạch sang tài khoản Quản trị viên thông qua `admin/api.php`.
- Yêu cầu sản xuất do Quản trị viên lập được chuyển thẳng sang phòng kế hoạch; không còn bước Admin phê duyệt. Nhân viên kế hoạch tiếp nhận yêu cầu rồi mới được lập kế hoạch.
- Chặn API lập kế hoạch của Nhân viên kế hoạch khỏi các thao tác duyệt/từ chối.
- Gỡ nút duyệt/từ chối khỏi màn hình theo dõi kế hoạch của Quản đốc; màn hình này chỉ còn xem chi tiết và theo dõi trạng thái.
- Loại phiếu nhập/xuất kho khỏi hàng đợi phê duyệt của Quản trị viên. Các API xử lý phiếu kho vẫn được giới hạn cho Quản đốc.
- Điều chỉnh dashboard Quản đốc để đếm và cảnh báo các kế hoạch đã được duyệt, phù hợp với nhiệm vụ tiếp nhận và triển khai kế hoạch.
- Chuyển chức năng phân công ca kíp sang Quản đốc; công nhân không còn tự nhận lệnh và chỉ xem các lệnh được phân công.
- Cho phép Nhân viên kế hoạch sửa kế hoạch bị từ chối và gửi duyệt lại; cảnh báo vật tư thiếu khi lập/sửa kế hoạch.
- Hàng đợi tạo lệnh chỉ hiển thị phần kế hoạch đã duyệt còn chưa được lập lệnh. Lệnh được tạo ở trạng thái chờ thực hiện; bắt đầu/mở lại yêu cầu đã xuất đủ vật tư.
- Bổ sung hao hụt trong ghi nhận tiến độ, báo cáo sự cố và luồng Quản đốc ghi hướng xử lý; hỗ trợ tạm dừng/mở lại lệnh.
- Bổ sung báo cáo đối chiếu kế hoạch–thực tế và đánh giá kỳ theo sản lượng đạt, hạn kế hoạch, tình trạng hoàn thành.
- Hiển thị rõ vai trò Quản trị viên (đại diện Giám đốc) trên giao diện.
- Sửa tên cơ sở dữ liệu trong `config/database.php` thành `htql_sanxuat`, khớp với tên database trong file SQL đi kèm.
- Bỏ lưu mật khẩu dạng văn bản thuần trong cookie ghi nhớ; chỉ còn ghi nhớ tên đăng nhập và xác thực bằng `password_verify()`.

## 3. Cách kiểm tra

1. Sao lưu thư mục source và database hiện tại trước khi thay thế.
2. Import `sql/20261120_062311_htql_sanxuat.sql` vào MariaDB/MySQL với tên database `htql_sanxuat` nếu đang dựng mới. Với database hiện có, chạy các migration vai trò/lao động chưa áp dụng và chạy thêm `sql/20261202_000001_production_incidents_waste.sql`.
3. Kiểm tra thông tin kết nối trong `config/database.php` theo môi trường XAMPP/Laragon.
4. Đăng nhập bằng tài khoản thuộc vai trò `VT01`; vào **Phê duyệt** và thử duyệt/từ chối một kế hoạch đang ở trạng thái `Chờ duyệt`. Khi từ chối kế hoạch, nhập lý do để người lập biết nội dung cần sửa.
5. Đăng nhập bằng `VT02`; tạo lệnh từ phần kế hoạch đã duyệt còn lại, thử bắt đầu trước/sau khi xuất đủ vật tư, phân công ca kíp, báo/xử lý sự cố và tạm dừng/mở lại lệnh.
6. Đăng nhập bằng `VT03`; tiếp nhận yêu cầu đang chờ rồi lập kế hoạch từ yêu cầu đã tiếp nhận, kiểm tra cảnh báo thiếu vật tư; thử sửa kế hoạch bị từ chối và gửi duyệt lại.
7. Đăng nhập bằng `VT04`; xác nhận chỉ thấy lệnh được Quản đốc phân công, sau đó ghi nhận đạt/phế phẩm/hao hụt và báo sự cố.
8. Đăng nhập bằng `VT02`; đối chiếu báo cáo tổng hợp, kế hoạch–thực tế và đánh giá kỳ theo khoảng ngày.

## 4. Phạm vi kiểm thử đã thực hiện

Đã chạy `php -l` thành công trên 19 tệp PHP có liên quan đến các thay đổi. Chưa kiểm tra cú pháp JavaScript vì Node.js không có trong môi trường hiện tại; chưa xác nhận tích hợp trên máy chủ web và database thực tế. Cần thực hiện các bước kiểm tra nghiệp vụ ở mục 3 trong môi trường của người dùng.
