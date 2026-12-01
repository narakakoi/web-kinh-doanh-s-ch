# BookBot – chatbot tư vấn sách cho website PHP/MySQL

BookBot tìm sách thật trong bảng `products`, lọc đồng thời theo từ khóa và ngân sách, trả lời chính sách cửa hàng và gợi ý theo lịch sử tương tác. Không cần API key để dùng các chức năng này. Ollama là phần tùy chọn để diễn đạt câu trả lời từ các sách đã tìm được.

## Cài đặt trên XAMPP

Cấu trúc đúng sau khi clone repository:

```text
C:\xampp\htdocs\web-kinh-doanh-s-ch\
├── config\local.php
├── database\shop_db_install.sql
├── components\footer.php
├── pages\
└── bookstory-ai-chatbot\
    ├── config.php
    ├── config.local.php.example
    ├── widget.php
    ├── api\
    ├── assets\
    └── database\install.sql
```

1. Bật Apache và MySQL. Dùng PHP **8.1 trở lên**, có `mysqli`, `pdo_mysql`, `mbstring`. Bật thêm `curl` nếu dùng Ollama.
2. **Website mới:** import `database/shop_db_install.sql` trong phpMyAdmin. File này tạo cả bảng cửa hàng lẫn hai bảng chatbot.
3. **Website đã có dữ liệu:** chọn đúng database rồi chỉ chạy `bookstory-ai-chatbot/database/install.sql`. Script dùng `CREATE TABLE IF NOT EXISTS`, không cập nhật sản phẩm hay đơn hàng. Không cần chạy lại bộ SQL cài website.
4. Kiểm tra cấu hình database trong `config/local.php` của website. Chatbot đọc chung file này. Biến môi trường `DB_HOST`, `DB_USER`, `DB_PASSWORD`, `DB_NAME` được ưu tiên nếu có.
5. Mở `http://localhost/web-kinh-doanh-s-ch/`, đăng nhập tài khoản khách hàng và bấm **Hỏi BookBot** ở góc dưới bên phải. Trang đăng nhập/đăng ký hiện không có footer nên không hiển thị chatbot.

Giữ `bookstory-ai-chatbot` **bên trong** thư mục website. Không phải đổi tên thành `bookstore-ai-chatbot` hay chuyển ra cạnh website. Đường dẫn được tính từ trang PHP đang chạy, nên đổi tên thư mục website, dùng thư mục con hoặc phục vụ tại gốc tên miền đều được.

Nếu reverse proxy đổi URL công khai, đặt biến môi trường `BOOKBOT_SITE_PATH` (ví dụ `/cua-hang`, hoặc chuỗi rỗng ở gốc tên miền). Không thêm hostname vào giá trị này.

## Giao diện và trang hiển thị

Widget dùng tông tím pastel, font của cửa hàng, thẻ sách dạng hàng và các nút gợi ý tự xuống dòng. CSS nằm riêng trong `assets/chatbot.css`; các biến màu `--bb-*` ở đầu file là nơi đổi màu. Khoảng đệm của khung được đặt rõ để không bị CSS `section` chung làm lệch bố cục. Chỉ vùng tin nhắn/danh sách sách cuộn; ô nhập luôn ở dưới.

Mặc định **không xuất nút, khung chat, CSS hoặc JavaScript chatbot** trên `pages/cart.php`, `pages/checkout.php` và `pages/orders.php`. Trang checkout được ẩn trong mọi trạng thái: nhập thông tin, chờ QR, đặt hàng COD và thanh toán thành công. Khi quay về trang chủ/cửa hàng, nút xuất hiện lại và khung vẫn đóng cho đến khi khách bấm mở.

Danh sách này nằm trong `hidden_pages` của `config.php`. Có thể thêm trang bằng đường dẫn tương đối từ repository, hoặc cho hiện lại một trang bằng cấu hình riêng:

```php
'hidden_pages' => [
    'pages/orders.php' => false,
],
```

Không cần chỉnh các file xử lý giỏ hàng hay thanh toán để thay đổi quy tắc hiển thị.

## Đổi cấu hình mà không sửa logic

Mặc định nằm trong `bookstory-ai-chatbot/config.php`. Muốn giữ cấu hình riêng qua các lần cập nhật code, sao chép `config.local.php.example` thành **`config.local.php`** ngay cạnh nó. File riêng đã được bỏ qua bằng `.gitignore`; chỉ khai báo những mục muốn đổi:

```php
<?php
return [
    'store_faq' => [
        'shipping' => 'Nội dung giao hàng đã được cửa hàng xác nhận.',
        'payment' => 'Các phương thức thanh toán cửa hàng thực sự hỗ trợ.',
        'return' => 'Điều kiện đổi trả thực tế của cửa hàng.',
        'contact' => 'Thông tin liên hệ thực tế của cửa hàng.',
    ],
    'ollama' => [
        'model' => 'qwen3.5:4b',
    ],
];
```

Chỉ thay các câu mẫu bằng chính sách thật trước khi triển khai. Trong `config.php`:

| Mục | Khi nào cần sửa |
|---|---|
| `store_faq` | Nội dung trả lời giao hàng, thanh toán, đổi trả, liên hệ |
| `faq_keywords` | Từ/cụm từ nhận diện câu hỏi chính sách |
| `search.ignore_phrases`, `search.stop_words` | Bỏ từ dẫn nhập như “gợi ý”, “tôi muốn” khi tìm sách |
| `product_columns` | Website đổi tên cột sản phẩm |
| `product_url_template` | Trang chi tiết không còn là `pages/view_page.php?pid=...` |
| `image_base_url` | Ảnh không nằm trong `uploaded_img/` |
| `ollama` | Model, thời gian chờ và giới hạn đầu ra |

Mapping hiện tại là `id`, `name`, `details`, `category`, `price`, `image`; `stock=null` vì website chưa có cột tồn kho. Không khẳng định còn hàng khi không có dữ liệu. Nếu sau này có cột tồn kho, ánh xạ `stock` để loại sách hết hàng khỏi kết quả.

## Cách trả lời

- Câu hỏi chính sách được trả lời bằng `store_faq`, ưu tiên trước tìm sản phẩm. Không gọi Ollama cho những câu này.
- “Xin chào” nhận lời chào; không tìm sách có chữ “chào”.
- “Tìm sách Python dưới 200k” phải khớp **Python và giá tối đa 200.000đ**. Không có sách phù hợp thì báo chưa tìm thấy, không chèn sách khác.
- “Gợi ý sách hay” dùng danh sách gợi ý. Chỉ dùng gợi ý chung khi khách chưa nêu chủ đề cụ thể.
- Có thể hỏi nội dung/tóm tắt một cuốn sách, thể loại, hoặc nêu sở thích như “Tôi thích truyện tranh”. Câu hỏi nội dung cần có tên sách; câu hỏi thể loại chung liệt kê thể loại đang có trong danh mục.
- Syaoran Maid trò chuyện nhẹ nhàng, hơi ngượng khi được khen; lắng nghe cảm xúc, tuổi, công việc và sở thích khách tự chia sẻ. Không gán gu đọc theo giới tính/tuổi, không bịa số liệu nhân khẩu học. Từ chối tư vấn sản phẩm khác và chủ đề ngoài phạm vi.
- `persona_prompt` trong `config.php` chỉnh giọng AI: hầu gái ân cần, lời nói gần gũi, quan tâm hơi ngượng kiểu tsundere; hai hoặc ba câu ngắn, tối đa 240 ký tự trước biểu cảm. Không có bộ câu hỏi/đáp mẫu tâm sự hay ví dụ hội thoại cố định. Nội dung prompt được đưa vào fingerprint cache, nên sửa tính cách sẽ không tái dùng lời đáp cũ.
- PHP xử lý sách, chính sách website và riêng lời chào độc lập: bốn mẫu hầu gái tsundere luân phiên với GIF chào, hỗ trợ ký tự trang trí. Các lời nhắn khác (cảm ơn/tạm biệt, chuyện gia đình, câu chưa rõ hoặc chào kèm tâm sự) được gửi đến model cùng tối đa hai lượt trò chuyện gần nhất. Model tự nhận diện ý/cảm xúc, tạo lời đáp và chọn `emotion` trong danh sách GIF cho phép. Model đặt `understood=false` thì PHP trả đúng “Mình chưa hiểu, bạn có thể nói lại không?”; lỗi API vẫn báo đang bận. Không có regex phân loại tâm sự hay nhánh trả lời theo tâm trạng trong PHP.
- Gợi ý chính có đúng sáu nút chào hỏi, tâm sự, làm quen và hỏi về thanh toán/liên hệ trên website. “Thêm gợi ý” có đúng sáu nút về tìm sách, ngân sách, truyện tranh, thể loại, nội dung sách và giao hàng; tự thu lại khi chọn. Hai hàng trượt ngang để giữ diện tích hội thoại. Model được hướng dẫn dùng biểu cảm vừa phải; PHP chỉ thêm tối đa một dấu biểu cảm mỗi ba lượt có GIF vui phù hợp, không thêm vào báo lỗi, giá hay tồn kho.
- Giá/tồn kho được PHP đọc trực tiếp từ database, không để model diễn đạt lại số tiền. Thiếu dữ liệu thì nói rõ. Khi API lỗi hoặc không trả dữ liệu hợp lệ, trả thông báo đang bận và GIF xin lỗi; đợi 20 giây trước khi thử lại trong phiên đó.
- Hỗ trợ tìm không dấu và ngân sách như `200k`, `200.000 đồng`, `200,000 VND`, `1,5 triệu`. Bảng sản phẩm cần collation không phân biệt dấu, như `utf8mb4_unicode_ci` trong bộ SQL cài đặt.

Tìm sách vẫn dùng từ khóa SQL. Bộ nhớ theo phiên giữ cuốn vừa xem để hiểu “cuốn đó giá bao nhiêu?”, “thuộc thể loại gì?”, “nói lại cách khác”. Dữ liệu sách được đọc lại mỗi lượt. Phiên nhớ tối đa 4 lượt gần đây và tự xóa sau 30 phút không hoạt động hoặc khi đổi tài khoản.

Cache riêng từng phiên giữ hai cách diễn đạt trong 3 phút, tối đa 16 mục; fingerprint gồm mục đích hỏi, dữ kiện sản phẩm và thông tin khách tự chia sẻ. Câu hỏi tương tự có cùng dữ kiện sẽ đổi cách nói mà không gọi lại model. Khi dữ kiện thay đổi, cache không được tái sử dụng. Đây là bộ nhớ và cache, không phải huấn luyện lại model.

GIF nằm trong [assets/syaoran](./assets/syaoran/), sao chép từ bộ GIF người dùng cung cấp. Backend chọn cảm xúc từ ngữ cảnh; frontend chỉ nhận tên GIF trong danh sách cho phép. GIF hiển thị 60px, giữ ở mọi lượt trả lời khi cuộn lại lịch sử; tắt khi hệ thống yêu cầu giảm chuyển động. Mỗi chu kỳ dài 1,8 giây, chỉnh trực tiếp thời gian frame và giữ nguyên dữ liệu ảnh; URL có phiên bản để trình duyệt tải bản mới. Có thể chạy lại `php tests/retime-gifs.php` để đặt và kiểm tra thời gian toàn bộ GIF. Không thay header, màu hoặc tab widget. Hội thoại chỉ mở sẵn một thẻ sách nhỏ, có nút mở thêm; tab gợi ý giữ nguyên.

## Ollama local và ngrok

Chatbot mặc định dùng `qwen3.5:4b` qua `http://127.0.0.1:11434/api/chat`. Khởi động Ollama và tải model bằng `ollama pull qwen3.5:4b`. Continue không cần chạy để chatbot hoạt động.

Để thử qua ngrok, mở tunnel tới cổng 11434 với Traffic Policy yêu cầu bearer token và ghi đè Host thành `localhost`. Chỉ cho phép `POST /api/chat`. Xem [hướng dẫn ngrok](https://ngrok.com/docs/gateway/examples/ollama).

Trong `config.local.php` trên máy chủ, `ollama.endpoint` thành URL HTTPS ngrok cộng `/api/chat`, và `ollama.api_key` thành token gateway. File này được Git bỏ qua; token chỉ dùng ở backend. Có thể dùng biến môi trường `OLLAMA_CHAT_ENDPOINT` và `OLLAMA_GATEWAY_TOKEN` thay thế. Cấu hình local ghi đè biến môi trường.

PHP giữ kiểm tra chứng chỉ HTTPS. Ollama/ngrok phải chạy liên tục; nếu URL hoặc token đổi, cập nhật cấu hình local. Khi kết nối lỗi, chatbot báo đang bận với `ai_enabled: false`. `response_source` phân biệt `model`, `cache` (biến thể model đã tạo), `rules`, `catalog` và `catalog_cache` (diễn đạt dựa trên mô tả khi đầu ra model bị loại). `emotion`, `gif_position` và `service_status` phục vụ hiển thị.

## Cá nhân hóa và API

Widget ghi nhận click vào thẻ sách. Những thao tác khác chỉ được ghi nhận nếu website gọi `BookBot.track('view'|'cart'|'favorite'|'purchase', productId)` sau khi thao tác thành công. Chỉ gọi `purchase` khi thanh toán thực sự được xác nhận. Danh sách gợi ý dùng thể loại quan tâm và độ phổ biến; chưa phải mô hình học máy đã huấn luyện.

Các endpoint nằm tại `<đường-dẫn-website>/bookstory-ai-chatbot/api/`:

| Endpoint | Phương thức | Chức năng |
|---|---|---|
| `chat.php` | POST | JSON `{"message":"Jujutsu Kaisen"}` |
| `recommend.php?limit=8` | GET | Danh sách gợi ý |
| `track.php` | POST | JSON `{"event":"view","product_id":5}` |

POST phải gửi cookie phiên và header `X-CSRF-Token` do widget cấp. Chat giới hạn 40 tin nhắn/giờ/phiên; câu hỏi tối đa 1.500 ký tự. Không gửi thông tin thanh toán bí mật vào hội thoại.

## Kiểm tra và xử lý lỗi

Chạy `php bookstory-ai-chatbot/tests/conversation.php` từ thư mục dự án để kiểm tra quy tắc, đổi giá, hết hàng, giới hạn phiên và lỗi API. Test chỉ tạo bảng TEMPORARY, không sửa sản phẩm thật. Chạy [tests/live-chat.ps1](./tests/live-chat.ps1) để chat 16 tình huống với Qwen qua web và kiểm tra cache, cách diễn đạt, giá, chủ đề nối tiếp. Windows PowerShell cần đọc script bằng UTF-8 BOM; nếu chính sách máy chặn script, chỉ cho phép chạy tiến trình kiểm thử phù hợp.

Thử “Jujutsu Kaisen”, “Gợi ý sách dưới 200k”, “Tìm sách Python dưới 200k”, “Phí giao hàng bao nhiêu?” và tab **Dành cho bạn**. Kiểm tra ảnh và liên kết chi tiết sách.

- Không có nút: đăng nhập, kiểm tra trang có dùng `components/footer.php` và chatbot vẫn nằm trong repository.
- JavaScript/CSS 404: kiểm tra `data-base` trên `#bookbot-root`, cấu trúc thư mục và `BOOKBOT_SITE_PATH` nếu có proxy.
- API báo tạm thời chưa sẵn sàng: xem PHP/Apache error log. Lỗi thiếu bảng thường do chưa chạy script chatbot trên database website đang dùng. Không tạo bảng tự động trong mỗi request.
- `403`: tải lại trang để lấy token phiên mới. `429`: đã đạt giới hạn tin nhắn trong giờ.

Kiểm tra hồi quy với database thử nghiệm đã tạo riêng (không dùng database cửa hàng):

```sh
TEST_DB_NAME=bookbot_test DB_HOST=127.0.0.1 DB_USER=root DB_PASSWORD='' php tests/chatbot.php
php tests/chatbot_visibility.php
node tests/navigation.cjs
```

`tests/chatbot.php` chỉ tạo bảng `TEMPORARY` trong connection của bài kiểm tra và không gọi Ollama thật. Nếu XAMPP chưa thêm PHP vào PATH, dùng đường dẫn `C:\xampp\php\php.exe`; trên Windows đặt các biến môi trường trước khi chạy lệnh.
