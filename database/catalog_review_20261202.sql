-- Đối chiếu tên, phiên bản và mô tả ngày 2026-12-02.
-- Không thay giá của sách đang có. Không suy ra tồn kho BookStory từ tồn kho NXB.
-- Mô tả diễn đạt lại, không sao chép toàn bộ giới thiệu của nhà xuất bản.
START TRANSACTION;

-- https://nxbkimdong.com.vn/products/bach-tuyet-toc-do-tap-16
UPDATE products SET name = 'Bạch tuyết tóc đỏ - Tập 16'
WHERE image = 'bachtuyettocdo.png';

-- https://nxbkimdong.com.vn/products/ban-giao-huong-cua-nuoc
UPDATE products SET name = 'Bản giao hưởng của nước'
WHERE image = 'bangiaohuongcuanuoc.png';

-- Manga, không phải light novel. Nội dung riêng tập 6 đối chiếu thêm:
-- https://adcbook.net.vn/duoc-su-tu-su-tap-6-manga
-- https://nhanvan.vn/products/duoc-su-tu-su-tap-6
UPDATE products SET name = 'Dược sư tự sự (Manga) - Tập 6',
details = 'Miêu Miêu làm việc dưới trướng Nhâm Thị và nhận nhiệm vụ trang điểm, hóa trang để cùng chàng xuống phố. Tập 6 hé lộ thêm chuyện cha mẹ cô, đồng thời nối những bí ẩn đã được giải trước đó vào một sự kiện quan trọng. Đây là bản truyện tranh chuyển thể, không phải tập 6 của tiểu thuyết.'
WHERE image = 'duocsutusu.png';

-- Bìa Akumi Agitogi/Wings Books đã kiểm tra trực tiếp, thuộc bản tiểu thuyết.
-- https://nxbkimdong.com.vn/products/hon-nhan-hanh-phuc-cua-toi-light-novel-tap-1-tang-02-clipsheet-01-card-nhua-trong
UPDATE products SET name = 'Hôn nhân hạnh phúc của tôi (Light Novel) - Tập 1', category = 'Tiểu thuyết'
WHERE image = 'honnhanhahphuc.png';

-- Giữ tên Jujutsu Kaisen để tìm kiếm tương thích, thêm tên phát hành Việt Nam.
-- https://nxbkimdong.com.vn/tap-le-chu-thuat-hoi-chien
-- Nội dung riêng tập 23: https://hikaru.vn/products/chu-thuat-hoi-chien-tap-23
UPDATE products SET name = 'Chú thuật hồi chiến (Jujutsu Kaisen) - Tập 23',
details = 'Lời Sukuna tự nhận là Thiên thần sa ngã khiến nhóm Itadori phải tìm hiểu mục tiêu của Thiên thần. Trong lúc Tử Diệt Hồi Du tiếp tục hỗn loạn vì kế hoạch của Kenjaku, hắn tiến tới Hoằng Tinh Cung, nơi Tengen đang ẩn náu. Đây là diễn biến của tập 23, không phải phần mở đầu cả bộ.'
WHERE image = 'jujustukaisen23.png';

-- https://nhasachtienphong.vn/son-goal-tap-3
-- https://hikaru.vn/products/son-goal-tap-3
UPDATE products SET name = 'Sơn, Goal! - Tập 3'
WHERE image = 'SonGoal.png';

-- https://nxbkimdong.com.vn/products/su-gia-bon-mua-vu-dieu-mua-xuan-quyen-2-ban-gioi-han-tang-postcard-clear-bookmark
UPDATE products SET name = 'Sứ giả bốn mùa - Vũ điệu mùa xuân - Quyển 2',
details = 'Hinagiku là sứ giả mùa xuân, còn Sakura là hộ vệ đã thề bảo vệ cô. Sau biến cố bắt cóc, Sakura quyết tâm đối mặt với những người gây tổn thương cho chủ nhân. Quyển 2 khép lại thiên truyện Vũ điệu mùa xuân với lựa chọn giữa nhiệm vụ, tình cảm và lời hẹn của các nhân vật.'
WHERE image = 'sugia4mua.png';

-- https://www.fahasa.com/catalog/product/view/id/467800/s/thien-su-nha-ben-tap-8-tang-kem-bookmark/seriesbook-index-series-id-71668.html
UPDATE products SET name = 'Thiên sứ nhà bên (Light Novel) - Tập 8',
details = 'Sau lễ hội trường, Amane và Mahiru trở lại nhịp sống thường ngày, cùng nghĩ về một tương lai bên nhau. Amane bắt đầu đi làm thêm để chuẩn bị món quà cho lời hứa với Mahiru; trong lúc chờ cậu, cô cũng âm thầm làm một điều để bày tỏ tình cảm. Đây là nội dung tập 8 của bản tiểu thuyết.'
WHERE image = 'thien-su-nha-ben-tap-8.jpg';

-- Nội dung riêng tập 2: https://bookmall.vn/thien-su-nha-ben-tap-2-ban-gioi-han-tang-kem-bookmark-clipsheet-clearfile
UPDATE products SET name = 'Thiên sứ nhà bên (Light Novel) - Tập 2',
details = 'Amane và Mahiru dần gần gũi hơn khi cùng đón năm mới, đi chùa đầu năm và trải qua những tình huống ngày Valentine. Sự quan tâm vụng về của Amane cùng những cuộc gặp với người thân, bạn bè cậu giúp Mahiru từng bước mở lòng. Đây là bản tiểu thuyết, không phải manga hay tập phim hoạt hình.'
WHERE image = 'thiesunhaben.png';

-- https://nxbkimdong.com.vn/tokyo-aliens-tap-9-tang-kem-set-card
-- Nạn nhân là người Trái Đất, không phải người ngoài hành tinh.
UPDATE products SET details = 'Người Trái Đất liên tiếp bị người ngoài hành tinh bắt cóc và giam giữ để phục vụ một tổ chức đấu giá chợ đen. Khi Gunji trở thành nạn nhân, Tenkubashi tìm đến hai người buôn thông tin Uvêm và Minh Minh để tìm đường giải cứu. Tập 9 đưa cuộc điều tra tiến gần hơn tới bí mật trong cơ thể Gunji.'
WHERE image = 'kd-book-02.jpg';

-- https://nxbkimdong.com.vn/con-trai-toi-hinh-nhu-la-gay-tap-5
-- Không xác nhận quà tặng/bìa màu khi thông tin sản phẩm không chứng minh được.
UPDATE products SET details = 'Tomoko quan sát những đổi thay của con trai Hiroki trong tình bạn với Daigo và mối quan hệ với cô bé Asumi. Khi người chồng làm xa trở về, gia đình lại sống đủ bốn người, còn Tomoko tự hỏi nên hỗ trợ các con ra sao. Tập 5 khép lại câu chuyện về sự thấu hiểu và tình yêu thương của một người mẹ dành cho con.'
WHERE id = 39 AND name = 'Con trai tôi hình như là gay - Tập 5';

-- Bổ sung ba tập cùng bộ, có bìa đúng tập và mô tả riêng.
-- Giá tham chiếu công khai NXB: 27.000đ/tập; không áp quà tặng bản in đầu.
-- https://nxbkimdong.com.vn/products/bach-tuyet-toc-do-tap-17-tang-kem-pvc-card
INSERT INTO products (name, category, details, price, image)
SELECT 'Bạch tuyết tóc đỏ - Tập 17', 'Truyện tranh', 'Những người cầu thân Kiki liên tiếp bị tấn công, còn Mitsuhide bị bắt vì nghi là kẻ chủ mưu. Hisame đề nghị dựng một lời cầu hôn để thăm dò thủ phạm thật sự. Tập 17 tập trung vào cuộc điều tra và những âm mưu trong vương quốc.', 27000, 'bach-tuyet-toc-do-tap-17.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'bach-tuyet-toc-do-tap-17.jpg' OR name = 'Bạch tuyết tóc đỏ - Tập 17');

-- https://nxbkimdong.com.vn/products/bach-tuyet-toc-do-tap-18
INSERT INTO products (name, category, details, price, image)
SELECT 'Bạch tuyết tóc đỏ - Tập 18', 'Truyện tranh', 'Touka tấn công căn cứ kị sĩ đoàn Sereg nhằm giành lại quyền lực ở phương Bắc và trực tiếp đối đầu với Zen. Sau khi cứu Tsuruba, Kiki và Obi khẩn trương trở về căn cứ. Tập 18 đẩy xung đột giữa tham vọng và lòng trung thành lên cao.', 27000, 'bach-tuyet-toc-do-tap-18.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'bach-tuyet-toc-do-tap-18.jpg' OR name = 'Bạch tuyết tóc đỏ - Tập 18');

-- https://nxbkimdong.com.vn/products/bach-tuyet-toc-do-tap-19-tang-kem-pvc-card
INSERT INTO products (name, category, details, price, image)
SELECT 'Bạch tuyết tóc đỏ - Tập 19', 'Truyện tranh', 'Sau cuộc chiến với nhà Bergat, Zen cùng Shirayuki và các bạn lên đường tới Lilias trong kì nghỉ. Kiki trở về quê nhà, nơi Mitsuhide đến gặp để bày tỏ những tâm tư của mình. Tập 19 dành nhiều không gian cho tình cảm, lựa chọn và niềm kiêu hãnh của người kị sĩ.', 27000, 'bach-tuyet-toc-do-tap-19.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'bach-tuyet-toc-do-tap-19.jpg' OR name = 'Bạch tuyết tóc đỏ - Tập 19');

COMMIT;
