# Đưa BookStory lên hosting và thêm khóa ngoại

## 1. Nâng cấp cơ sở dữ liệu đang dùng

1. Sao lưu cả database trên hosting trước khi chạy migration. Chọn đúng database trong phpMyAdmin.
2. Chạy [`check_foreign_keys.sql`](../database/check_foreign_keys.sql). Mỗi `orphan_count` phải bằng 0. Nếu chưa cài chatbot, bỏ qua truy vấn thứ hai trong file vì các bảng `ai_book_*` chưa tồn tại.
3. Xử lý dữ liệu mồ côi dựa trên bản sao lưu và dữ liệu thực tế; không tắt `FOREIGN_KEY_CHECKS` để bỏ qua lỗi.
4. Chạy [`add_foreign_keys.sql`](../database/add_foreign_keys.sql) một lần. Nếu đã cài bảng chatbot, chạy thêm [`add_chatbot_foreign_keys.sql`](../database/add_chatbot_foreign_keys.sql) một lần.
5. Kiểm tra tại phpMyAdmin > Structure > Relation view hoặc chạy:

```sql
SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL;
```

Các migration trên áp dụng cho database đã tồn tại. Với database mới, import [`shop_db_install.sql`](../database/shop_db_install.sql), trong đó khóa ngoại đã có sẵn. `CREATE TABLE IF NOT EXISTS` không bổ sung khóa ngoại cho bảng cũ.

Trên ZCloudViet, [`migrate.php`](../deployment/migrate.php) chạy khi ứng dụng khởi động: kiểm tra bảng và dữ liệu mồ côi, đổi kiểu cột BookBot cũ, rồi thêm các khóa ngoại còn thiếu. Nếu phát hiện dữ liệu mồ côi, quá trình triển khai dừng và ghi rõ bảng/cột cần xử lý trong log. Không cần chạy lại các file `add_*_foreign_keys.sql` sau khi script này đã thành công.

Xóa một người dùng đã có đơn hàng sẽ bị từ chối để giữ lịch sử đơn hàng. Xóa người dùng khác sẽ xóa giỏ hàng, yêu thích và tin nhắn; lịch sử BookBot giữ lại nhưng bỏ mã người dùng. Xóa sách sẽ xóa mục giỏ hàng, yêu thích và tương tác BookBot của sách đó.

## 2. Triển khai trên hosting PHP/MySQL

1. Hosting cần PHP 8.1 trở lên, `mysqli`, `pdo_mysql`, `mbstring`; `curl` cần cho BookBot gọi Ollama qua gateway. MySQL/MariaDB cần hỗ trợ InnoDB và khóa ngoại.
2. Upload mã nguồn vào thư mục web root hoặc thư mục con tương ứng. Giữ nguyên cấu trúc thư mục của dự án, gồm `index.php`, `pages`, `admin`, `config`, `database`, `bookstory-ai-chatbot` và các tài nguyên tĩnh.
3. Tạo database và tài khoản MySQL trên hosting. Với site mới, import [`shop_db_install.sql`](../database/shop_db_install.sql). Với site đã có dữ liệu, import bản sao lưu rồi chạy các bước ở mục 1.
4. Sao chép [`local.example.php`](../config/local.example.php) thành `config/local.php` ngay trên hosting, điền hostname, tên database, user và mật khẩu do hosting cấp. Nhiều hosting dùng hostname khác `localhost` và tên database có tiền tố tài khoản. Có thể dùng các biến môi trường `DB_HOST`, `DB_USER`, `DB_PASSWORD`, `DB_NAME` thay cho file này.
5. Bảo đảm `config/local.php` không thể tải qua web; [`config/.htaccess`](../config/.htaccess) đã chặn truy cập trên Apache. Đừng upload thư mục `.git` hoặc file cấu hình chứa bí mật cũ. Tài khoản database chỉ cần quyền cho các thao tác của ứng dụng sau khi import/migration.
6. Truy cập trang chủ qua HTTPS, kiểm tra đăng nhập, sách, giỏ hàng, đặt hàng, BookBot và trang quản trị. Nếu gặp lỗi 500, xem error log của hosting; nếu báo không kết nối MySQL, kiểm tra bốn giá trị DB ở bước 4.
7. Nếu dùng SePay, đặt khóa webhook **mới** theo [`sepay-setup.md`](./sepay-setup.md), cấu hình webhook URL công khai và thử giao dịch. Khóa webhook từng xuất hiện trong lịch sử Git không được dùng lại.

Repo chỉ chứa mã nguồn. Để triển khai trực tiếp cần URL hosting, phương thức truy cập (cPanel/FTP/Git) và thông tin database của môi trường đó. Không gửi mật khẩu hoặc API key trong chat; nhập chúng vào cấu hình riêng trên hosting.

## 3. Bản cập nhật danh mục tháng 12/2026

`deployment/catalog-release.php` kiểm tra `database/catalog_release_20261202.json`, sao lưu toàn bộ bảng vào `/data/backups/*.sql.gz`, rồi cập nhật riêng danh mục theo ảnh/tên sách. Script giữ nguyên ID sách, không nhập tài khoản/đơn hàng từ local và không xóa sản phẩm chỉ có trên host. Marker theo hash dữ liệu bảo đảm khởi động lại không áp lại bản cập nhật lên chỉnh sửa sau đó của quản trị viên. Có thể kiểm tra file và ảnh trước khi triển khai bằng `php deployment/catalog-release.php --check`.

Ảnh có trong bản triển khai được bổ sung vào `/data/uploaded_img` mỗi lần khởi động, không ghi đè ảnh đã có. Gói upload phải loại `.git`, các file cấu hình local, `.env`, `database/backups`, thư mục test và gói triển khai tạm. Các biến `OLLAMA_CHAT_ENDPOINT`, `OLLAMA_GATEWAY_TOKEN`, `OLLAMA_MODEL=qwen3.5:4b` đặt qua môi trường hosting; không đưa token gateway vào zip. Ollama/ngrok trên máy local cần tiếp tục hoạt động để chatbot trên host gọi được AI.
