# TaskFlow - Hệ thống Quản lý Công việc & Dự án Nội bộ

Ứng dụng PHP thuần + MySQL, thiết kế để chạy local bằng WampServer.

## 1. Yêu cầu
- WampServer có PHP 8.0 trở lên và MySQL/MariaDB.
- Trình duyệt web.
- Bật extension `pdo_mysql` trong PHP nếu chưa bật.

## 2. Cài đặt trên WampServer
1. Giải nén thư mục `task-project-management` vào `C:\wamp64\www\`.
2. Mở phpMyAdmin tại `http://localhost/phpmyadmin`.
3. Chọn tab **Import**, chọn file `database.sql`, sau đó nhấn **Import/Go**.
4. Mở `config/config.php`. Mặc định cấu hình là host `localhost`, user `root`, mật khẩu để trống. Sửa lại nếu MySQL máy bạn có mật khẩu.
5. Truy cập `http://localhost/task-project-management/`.
6. Đăng ký tài khoản đầu tiên. Người tạo workspace sẽ tự động là chủ workspace.
7. Để làm việc nhóm, thành viên cần đăng ký tài khoản trước; chủ workspace thêm họ bằng email tại trang workspace.

## 3. Chức năng đã có
- Đăng ký, đăng nhập, đăng xuất; mật khẩu được mã hóa bằng `password_hash`.
- Tạo workspace và thêm thành viên bằng email.
- Tạo dự án trong workspace.
- Quản lý công việc theo bảng Kanban 4 trạng thái và dạng danh sách.
- Phân công người phụ trách, đặt deadline và mức ưu tiên.
- Trang chi tiết công việc: chỉnh sửa, bình luận và tải tệp đính kèm.
- Thông báo khi được giao việc, có thay đổi trạng thái hoặc có bình luận trong workspace.
- Báo cáo phần trăm hoàn thành dự án.
- Thông báo được cập nhật bằng AJAX polling mỗi 7 giây khi người dùng đang mở website.

## 4. Cấu trúc thư mục
- `config/`: cấu hình và kết nối database.
- `includes/`: hàm dùng chung, header và footer.
- `assets/`: CSS và JavaScript.
- `api/`: endpoint trả số thông báo chưa đọc.
- `uploads/`: nơi lưu file đính kèm.
- `database.sql`: cấu trúc các bảng dữ liệu.

## 5. Gợi ý kịch bản demo
1. Tạo hai tài khoản bằng hai email khác nhau.
2. Đăng nhập tài khoản thứ nhất, tạo workspace và thêm email tài khoản thứ hai.
3. Tạo dự án trong workspace.
4. Tạo công việc, giao cho tài khoản thứ hai, đặt deadline và mức ưu tiên.
5. Đăng nhập tài khoản thứ hai để xem thông báo được giao việc.
6. Mở công việc, thêm bình luận và đính kèm một file PDF hoặc ảnh.
7. Đổi trạng thái công việc sang Hoàn thành.
8. Mở Báo cáo để xem tỷ lệ hoàn thành dự án.

## 6. Lưu ý
- Đây là bản đồ án học tập chạy local, chưa có quy trình quên mật khẩu, xác minh email, phân quyền quản trị chi tiết hoặc triển khai production.
- File đính kèm giới hạn 5MB và một số định dạng phổ biến.
- Thông báo cập nhật theo chu kỳ polling 7 giây, không phải WebSocket push tuyệt đối tức thời.
- Không xóa file `uploads/.htaccess`; file này giúp hạn chế chạy mã PHP trong thư mục lưu tệp tải lên.


## Giao diện CSS
- `assets/css/style.css`: kiểu dáng nền hiện có.
- `assets/css/taskflow-enhancements.css`: lớp CSS bổ sung cho giao diện dark theme, Kanban, biểu mẫu, báo cáo và responsive.
- Nếu trình duyệt vẫn giữ giao diện cũ, nhấn `Ctrl + F5` để tải lại CSS.
