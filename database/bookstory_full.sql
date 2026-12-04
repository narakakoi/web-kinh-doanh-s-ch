-- BookStory: select an empty database in phpMyAdmin, then import this file once.
-- Includes website and chatbot schema plus the reviewed book catalog.
-- Does not contain real users, orders, chats or other live database records.
-- Back up an existing database before import. This file does not migrate old schemas.
-- UTF-8; no CREATE DATABASE or USE, to support custom database names on hosting.

-- ===== Website schema =====
SET NAMES utf8mb4;

-- Core application tables
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `user_type` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `category` VARCHAR(100) NOT NULL DEFAULT 'Khác',
  `details` TEXT NOT NULL,
  `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `image` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_products_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cart` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `pid` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `image` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cart_user_id` (`user_id`),
  KEY `idx_cart_pid` (`pid`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_product` FOREIGN KEY (`pid`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `wishlist` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `pid` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `image` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_wishlist_user_id` (`user_id`),
  KEY `idx_wishlist_pid` (`pid`),
  CONSTRAINT `fk_wishlist_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wishlist_product` FOREIGN KEY (`pid`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `number` VARCHAR(30) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `method` VARCHAR(50) NOT NULL,
  `address` TEXT NOT NULL,
  `total_products` TEXT NOT NULL,
  `total_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `coupon_code` VARCHAR(50) DEFAULT NULL,
  `placed_on` VARCHAR(50) NOT NULL,
  `payment_status` VARCHAR(50) NOT NULL DEFAULT 'pending',
  `payment_reference` VARCHAR(100) DEFAULT NULL,
  `paid_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_orders_user_id` (`user_id`),
  KEY `idx_orders_payment_status` (`payment_status`),
  UNIQUE KEY `uq_orders_payment_reference` (`payment_reference`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `coupons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL,
  `discount_type` ENUM('percent', 'fixed') NOT NULL,
  `discount_value` DECIMAL(12,2) NOT NULL,
  `min_order_value` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `usage_limit` INT UNSIGNED DEFAULT NULL,
  `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `starts_at` DATETIME DEFAULT NULL,
  `ends_at` DATETIME DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_coupons_code` (`code`),
  KEY `idx_coupons_active_dates` (`is_active`, `starts_at`, `ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `message` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `number` VARCHAR(30) NOT NULL,
  `message` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_message_user_id` (`user_id`),
  CONSTRAINT `fk_message_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== BookBot schema =====
CREATE TABLE IF NOT EXISTS ai_book_interactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visitor_key CHAR(64) NOT NULL,
    user_id INT UNSIGNED NULL,
    product_id INT UNSIGNED NOT NULL,
    event_type ENUM('view','click','cart','purchase','favorite','search') NOT NULL DEFAULT 'view',
    query_text VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ai_interactions_visitor_time (visitor_key, created_at),
    KEY idx_ai_interactions_user_time (user_id, created_at),
    KEY idx_ai_interactions_product (product_id),
    KEY idx_ai_interactions_event_time (event_type, created_at),
    CONSTRAINT fk_ai_interactions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_ai_interactions_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_book_chat_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visitor_key CHAR(64) NOT NULL,
    user_id INT UNSIGNED NULL,
    role ENUM('user','assistant') NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ai_chat_visitor_time (visitor_key, created_at),
    KEY idx_ai_chat_user_time (user_id, created_at),
    CONSTRAINT fk_ai_chat_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== Reviewed books (2026-12-02) =====
START TRANSACTION;
INSERT INTO products (name, category, details, price, image) SELECT 'Bạch tuyết tóc đỏ - Tập 16', 'Truyện tranh', 'Tại Lilias, dịch cúm khiến công việc nghiên cứu của Shirayuki và Ryu thêm phần căng thẳng. Cả hai tiếp tục trưởng thành qua trải nghiệm ấy, trong khi Zen nhận một mệnh lệnh mới từ Izana.', 27000.00, 'bachtuyettocdo.png' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'bachtuyettocdo.png' OR name = 'Bạch tuyết tóc đỏ - Tập 16');
INSERT INTO products (name, category, details, price, image) SELECT 'Bản giao hưởng của nước', 'Khác', 'Tác phẩm khám phá vai trò của nước đối với sự sống, văn hóa và lịch sử qua nhiều góc nhìn. Nội dung cũng gợi mở suy nghĩ về việc trân trọng và bảo vệ nguồn nước.', 58500.00, 'bangiaohuongcuanuoc.png' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'bangiaohuongcuanuoc.png' OR name = 'Bản giao hưởng của nước');
INSERT INTO products (name, category, details, price, image) SELECT 'Dược sư tự sự (Manga) - Tập 6', 'Truyện tranh', 'Miêu Miêu làm việc dưới trướng Nhâm Thị và nhận nhiệm vụ trang điểm, hóa trang để cùng chàng xuống phố. Tập 6 hé lộ thêm chuyện cha mẹ cô, đồng thời nối những bí ẩn đã được giải trước đó vào một sự kiện quan trọng. Đây là bản truyện tranh chuyển thể, không phải tập 6 của tiểu thuyết.', 42300.00, 'duocsutusu.png' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'duocsutusu.png' OR name = 'Dược sư tự sự (Manga) - Tập 6');
INSERT INTO products (name, category, details, price, image) SELECT 'Hôn nhân hạnh phúc của tôi (Light Novel) - Tập 1', 'Tiểu thuyết', 'Miyo lớn lên trong sự ghẻ lạnh của gia đình và bị sắp đặt kết hôn với Kiyoka, một quân nhân mang tiếng lạnh lùng. Cuộc gặp gỡ ban đầu đầy dè dặt mở ra cơ hội để cả hai dần hiểu nhau và tìm kiếm một mái ấm.', 20000.00, 'honnhanhahphuc.png' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'honnhanhahphuc.png' OR name = 'Hôn nhân hạnh phúc của tôi (Light Novel) - Tập 1');
INSERT INTO products (name, category, details, price, image) SELECT 'Chú thuật hồi chiến (Jujutsu Kaisen) - Tập 23', 'Truyện tranh', 'Lời Sukuna tự nhận là Thiên thần sa ngã khiến nhóm Itadori phải tìm hiểu mục tiêu của Thiên thần. Trong lúc Tử Diệt Hồi Du tiếp tục hỗn loạn vì kế hoạch của Kenjaku, hắn tiến tới Hoằng Tinh Cung, nơi Tengen đang ẩn náu. Đây là diễn biến của tập 23, không phải phần mở đầu cả bộ.', 27000.00, 'jujustukaisen23.png' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'jujustukaisen23.png' OR name = 'Chú thuật hồi chiến (Jujutsu Kaisen) - Tập 23');
INSERT INTO products (name, category, details, price, image) SELECT 'Lời chào từ Moskva', 'Tiểu thuyết', 'Điệp viên James Bond trở thành mục tiêu của SMERSH trong một kế hoạch gài bẫy được chuẩn bị kỹ lưỡng. Sự xuất hiện của nữ điệp viên Tatiana Romanova khiến nhiệm vụ và lòng tin của Bond thêm phức tạp.', 10000.00, 'moskva.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'moskva.jpg' OR name = 'Lời chào từ Moskva');
INSERT INTO products (name, category, details, price, image) SELECT 'Sơn, Goal! - Tập 3', 'Truyện tranh', 'Sơn và Phong được gọi lên trại huấn luyện để chuẩn bị cho giải U15 châu Á. Trong lúc Phong quyết tâm giành suất thi đấu, Sơn tìm hiểu thêm về mẹ mình qua những câu chuyện của người thân. Cả hai phải đối mặt với thử thách để có cơ hội góp mặt trong đội tuyển.', 45000.00, 'SonGoal.png' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'SonGoal.png' OR name = 'Sơn, Goal! - Tập 3');
INSERT INTO products (name, category, details, price, image) SELECT 'Sứ giả bốn mùa - Vũ điệu mùa xuân - Quyển 2', 'Tiểu thuyết', 'Hinagiku là sứ giả mùa xuân, còn Sakura là hộ vệ đã thề bảo vệ cô. Sau biến cố bắt cóc, Sakura quyết tâm đối mặt với những người gây tổn thương cho chủ nhân. Quyển 2 khép lại thiên truyện Vũ điệu mùa xuân với lựa chọn giữa nhiệm vụ, tình cảm và lời hẹn của các nhân vật.', 126000.00, 'sugia4mua.png' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'sugia4mua.png' OR name = 'Sứ giả bốn mùa - Vũ điệu mùa xuân - Quyển 2');
INSERT INTO products (name, category, details, price, image) SELECT 'Thiên sứ nhà bên (Light Novel) - Tập 8', 'Tiểu thuyết', 'Sau lễ hội trường, Amane và Mahiru trở lại nhịp sống thường ngày, cùng nghĩ về một tương lai bên nhau. Amane bắt đầu đi làm thêm để chuẩn bị món quà cho lời hứa với Mahiru; trong lúc chờ cậu, cô cũng âm thầm làm một điều để bày tỏ tình cảm. Đây là nội dung tập 8 của bản tiểu thuyết.', 85500.00, 'thien-su-nha-ben-tap-8.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'thien-su-nha-ben-tap-8.jpg' OR name = 'Thiên sứ nhà bên (Light Novel) - Tập 8');
INSERT INTO products (name, category, details, price, image) SELECT 'Thiên sứ nhà bên (Light Novel) - Tập 2', 'Tiểu thuyết', 'Amane và Mahiru dần gần gũi hơn khi cùng đón năm mới, đi chùa đầu năm và trải qua những tình huống ngày Valentine. Sự quan tâm vụng về của Amane cùng những cuộc gặp với người thân, bạn bè cậu giúp Mahiru từng bước mở lòng. Đây là bản tiểu thuyết, không phải manga hay tập phim hoạt hình.', 85500.00, 'thiesunhaben.png' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'thiesunhaben.png' OR name = 'Thiên sứ nhà bên (Light Novel) - Tập 2');
INSERT INTO products (name, category, details, price, image) SELECT 'Đạo làm chồng đảm - Tập 15', 'Truyện tranh', 'Tatsu và những người thân cận đưa bé Anzu đi đào nghêu, nơi một cuộc gặp gỡ giữa hai đứa trẻ dẫn đến màn đối đầu bất ngờ giữa các gia đình yakuza. Bộ truyện khai thác sự tương phản hài hước giữa thế giới giang hồ và cuộc sống nội trợ.', 31500.00, 'kd-book-01.png' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-01.png' OR name = 'Đạo làm chồng đảm - Tập 15');
INSERT INTO products (name, category, details, price, image) SELECT 'Tokyo Aliens - Tập 9 (Tặng kèm Set Card)', 'Truyện tranh', 'Người Trái Đất liên tiếp bị người ngoài hành tinh bắt cóc và giam giữ để phục vụ một tổ chức đấu giá chợ đen. Khi Gunji trở thành nạn nhân, Tenkubashi tìm đến hai người buôn thông tin Uvêm và Minh Minh để tìm đường giải cứu. Tập 9 đưa cuộc điều tra tiến gần hơn tới bí mật trong cơ thể Gunji.', 36000.00, 'kd-book-02.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-02.jpg' OR name = 'Tokyo Aliens - Tập 9 (Tặng kèm Set Card)');
INSERT INTO products (name, category, details, price, image) SELECT '45 chương mở đầu bộ truyện ngắn Doraemon - Tập 2', 'Truyện tranh', 'Tập sách tuyển chọn những truyện ngắn Doraemon do chính Fujiko F Fujio lựa chọn từ kho truyện của mình. Các câu chuyện kết hợp phát minh kỳ thú, tình bạn và những tình huống dí dỏm quen thuộc.', 49500.00, 'kd-book-03.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-03.jpg' OR name = '45 chương mở đầu bộ truyện ngắn Doraemon - Tập 2');
INSERT INTO products (name, category, details, price, image) SELECT 'Về chuyện tôi chuyển sinh thành Slime - Tập 3 (Tặng kèm Quà độc quyền)', 'Truyện tranh', 'Rimuru đang tập kiểm soát sức mạnh mới thì nhận được tín hiệu cầu cứu từ những người đồng đội ở làng Goblin. Cuộc đối đầu với nhóm đối thủ bí ẩn mở ra thử thách lớn cho cậu và cộng đồng.', 40500.00, 'kd-book-04.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-04.jpg' OR name = 'Về chuyện tôi chuyển sinh thành Slime - Tập 3 (Tặng kèm Quà độc quyền)');
INSERT INTO products (name, category, details, price, image) SELECT 'Thế giới xe cộ - Xe buýt trường - School bus', 'Sách tham khảo', 'Cuốn sách tranh song ngữ Việt - Anh giới thiệu xe buýt trường học qua hình ảnh và từ vựng đơn giản. Nội dung phù hợp để trẻ nhỏ vừa làm quen với phương tiện giao thông vừa học thêm tiếng Anh.', 22500.00, 'kd-book-05.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-05.jpg' OR name = 'Thế giới xe cộ - Xe buýt trường - School bus');
INSERT INTO products (name, category, details, price, image) SELECT 'Ở đây có niềm vui - Tiệm hoa diệu kì', 'Khác', 'Chú Sói mở một tiệm hoa trong rừng và có thể hiểu ngôn ngữ của các loài hoa. Một chuyến giao hoa nhỏ trở thành câu chuyện dịu dàng về sự quan tâm và niềm vui được sẻ chia.', 40500.00, 'kd-book-06.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-06.jpg' OR name = 'Ở đây có niềm vui - Tiệm hoa diệu kì');
INSERT INTO products (name, category, details, price, image) SELECT 'Khác biệt tuyệt vời - Cú nhỏ tìm bạn', 'Khác', 'Cú Nhỏ muốn thức ban ngày, trái với nếp sinh hoạt của cả họ nhà Cú. Câu chuyện theo chân bạn nhỏ trong hành trình tìm bạn và khơi gợi cách nhìn tích cực về những nét riêng của mỗi người.', 27000.00, 'kd-book-07.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-07.jpg' OR name = 'Khác biệt tuyệt vời - Cú nhỏ tìm bạn');
INSERT INTO products (name, category, details, price, image) SELECT 'Thủ thỉ cùng con - Nơi trái tim thuộc về (2025)', 'Khác', 'Cuốn sách tranh dùng những vần thơ ngắn và hình ảnh ấm áp để cùng trẻ trò chuyện về cảm giác thân thuộc của mái ấm gia đình. Nội dung hướng tới những khoảnh khắc gần gũi giữa cha mẹ và con.', 31500.00, 'kd-book-08.png' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-08.png' OR name = 'Thủ thỉ cùng con - Nơi trái tim thuộc về (2025)');
INSERT INTO products (name, category, details, price, image) SELECT 'Hà Nội băm sáu phố phường', 'Khác', 'Qua những trang ký giàu quan sát, Thạch Lam gợi lại vẻ duyên dáng của Hà Nội trong nếp sống và những điều bình dị thường ngày. Tác phẩm cũng dành nhiều sự chú ý đến món ăn và nét văn hóa phố phường.', 27000.00, 'kd-book-09.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-09.jpg' OR name = 'Hà Nội băm sáu phố phường');
INSERT INTO products (name, category, details, price, image) SELECT 'Tôi đã trở thành nhà văn như thế nào', 'Khác', 'Cuốn sách nhìn lại hành trình Phùng Quán đến với nghề viết, từ tuổi trẻ nhiều trải nghiệm đến những năm tháng gắn bó với văn chương. Giọng kể chân thành giúp người đọc hiểu thêm về con người và sức bền sáng tạo của ông.', 49500.00, 'kd-book-10.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-10.jpg' OR name = 'Tôi đã trở thành nhà văn như thế nào');
INSERT INTO products (name, category, details, price, image) SELECT 'Cỏ lưu lạc', 'Tiểu thuyết', 'Sau biến cố khiến mình lạc mất cha mẹ, cô vịt nhỏ Bông Cỏ tìm đến một làng biển và kết bạn với những cư dân mới. Những chuyến khám phá và thử thách ở vùng đất ấy giúp cô dần trưởng thành, đồng thời tìm hiểu văn hóa địa phương.', 58500.00, 'kd-book-11.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-11.jpg' OR name = 'Cỏ lưu lạc');
INSERT INTO products (name, category, details, price, image) SELECT 'Charlie và nhà máy sôcôla', 'Tiểu thuyết', 'Charlie Bucket giành được tấm Vé Vàng để thăm nhà máy sôcôla kỳ lạ của Willy Wonka. Chuyến tham quan mở ra hàng loạt điều bất ngờ trong thế giới sáng tạo của nhà văn Roald Dahl.', 54000.00, 'kd-book-12.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-12.jpg' OR name = 'Charlie và nhà máy sôcôla');
INSERT INTO products (name, category, details, price, image) SELECT 'Hai vạn dặm dưới biển', 'Tiểu thuyết', 'Một đoàn thám hiểm ra khơi truy tìm sinh vật bí ẩn đang khiến tàu thuyền gặp nguy hiểm. Cuộc hành trình đưa họ lên chiếc tàu ngầm của thuyền trưởng Nemo và khám phá những bí mật dưới đại dương.', 89100.00, 'kd-book-13.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-13.jpg' OR name = 'Hai vạn dặm dưới biển');
INSERT INTO products (name, category, details, price, image) SELECT 'Bà ngoại trên cây táo', 'Tiểu thuyết', 'Andi buồn vì nghĩ rằng mình là đứa trẻ duy nhất không có bà, cho đến khi một người bà bất ngờ xuất hiện trên cây táo. Những chuyến phiêu lưu cùng bà giúp cậu khám phá nhiều miền đất và mở lòng với những mối quan hệ mới.', 45000.00, 'kd-book-14.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-14.jpg' OR name = 'Bà ngoại trên cây táo');
INSERT INTO products (name, category, details, price, image) SELECT 'Kĩ năng vàng cho học sinh trung học - Học cách trưởng thành', 'Sách tham khảo', 'Cuốn sách đồng hành cùng tuổi mới lớn khi các em đối diện thay đổi tâm lý, việc học và các mối quan hệ. Nội dung gợi ý cách hiểu bản thân và ứng phó với những vướng mắc thường gặp trên hành trình trưởng thành.', 41400.00, 'kd-book-15.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-15.jpg' OR name = 'Kĩ năng vàng cho học sinh trung học - Học cách trưởng thành');
INSERT INTO products (name, category, details, price, image) SELECT 'Khéo khôn với tiền - Tránh những ưu phiền - Tập 1 - Hiểu về Tiền', 'Sách tham khảo', 'Tập truyện tranh giới thiệu những khái niệm tài chính căn bản bằng tình huống gần gũi với gia đình Việt. Người đọc được làm quen với tiền và cách suy nghĩ có trách nhiệm khi sử dụng tiền.', 106200.00, 'kd-book-16.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-16.jpg' OR name = 'Khéo khôn với tiền - Tránh những ưu phiền - Tập 1 - Hiểu về Tiền');
INSERT INTO products (name, category, details, price, image) SELECT 'Bí ẩn thế giới loài vật - Cá', 'Sách tham khảo', 'Cuốn sách tranh tập hợp thông tin thú vị về các loài cá và những đặc điểm ít người biết trong thế giới tự nhiên. Hình thức trình bày hướng tới bạn đọc nhỏ tuổi yêu thích khám phá động vật.', 45000.00, 'kd-book-17.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-17.jpg' OR name = 'Bí ẩn thế giới loài vật - Cá');
INSERT INTO products (name, category, details, price, image) SELECT 'Các triều đại Việt Nam', 'Sách tham khảo', 'Tác phẩm lần theo sự tiếp nối của các triều đại và vua chúa Việt Nam từ thời dựng nước đến cuối chế độ quân chủ. Cách sắp xếp theo dòng triều đại giúp người đọc có cái nhìn khái quát về lịch sử chính trị của đất nước.', 108000.00, 'kd-book-18.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-18.jpg' OR name = 'Các triều đại Việt Nam');
INSERT INTO products (name, category, details, price, image) SELECT 'Lược sử nước Việt bằng tranh', 'Sách tham khảo', 'Cuốn sách kể lại những chặng đường lớn của lịch sử Việt Nam bằng hình ảnh và lời dẫn cô đọng. Tác phẩm kết nối các dấu mốc từ buổi đầu dựng nước với những biến chuyển về sau.', 126000.00, 'kd-book-19.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-19.jpg' OR name = 'Lược sử nước Việt bằng tranh');
INSERT INTO products (name, category, details, price, image) SELECT 'Tranh truyện lịch sử Việt Nam - Lê Quý Đôn', 'Sách tham khảo', 'Tập truyện tranh giới thiệu cuộc đời và dấu ấn học thuật của Lê Quý Đôn qua lối kể dành cho bạn đọc nhỏ tuổi. Đây là một đầu sách trong bộ tranh truyện về các nhân vật lịch sử Việt Nam.', 18000.00, 'kd-book-20.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'kd-book-20.jpg' OR name = 'Tranh truyện lịch sử Việt Nam - Lê Quý Đôn');
INSERT INTO products (name, category, details, price, image) SELECT 'Con trai tôi hình như là gay - Tập 5', 'Truyện tranh', 'Tomoko quan sát những đổi thay của con trai Hiroki trong tình bạn với Daigo và mối quan hệ với cô bé Asumi. Khi người chồng làm xa trở về, gia đình lại sống đủ bốn người, còn Tomoko tự hỏi nên hỗ trợ các con ra sao. Tập 5 khép lại câu chuyện về sự thấu hiểu và tình yêu thương của một người mẹ dành cho con.', 32000.00, '5-3a48cc8653544d1789bc6e841c714c8f.webp' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = '5-3a48cc8653544d1789bc6e841c714c8f.webp' OR name = 'Con trai tôi hình như là gay - Tập 5');
INSERT INTO products (name, category, details, price, image) SELECT 'Bạch tuyết tóc đỏ - Tập 17', 'Truyện tranh', 'Những người cầu thân Kiki liên tiếp bị tấn công, còn Mitsuhide bị bắt vì nghi là kẻ chủ mưu. Hisame đề nghị dựng một lời cầu hôn để thăm dò thủ phạm thật sự. Tập 17 tập trung vào cuộc điều tra và những âm mưu trong vương quốc.', 27000.00, 'bach-tuyet-toc-do-tap-17.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'bach-tuyet-toc-do-tap-17.jpg' OR name = 'Bạch tuyết tóc đỏ - Tập 17');
INSERT INTO products (name, category, details, price, image) SELECT 'Bạch tuyết tóc đỏ - Tập 18', 'Truyện tranh', 'Touka tấn công căn cứ kị sĩ đoàn Sereg nhằm giành lại quyền lực ở phương Bắc và trực tiếp đối đầu với Zen. Sau khi cứu Tsuruba, Kiki và Obi khẩn trương trở về căn cứ. Tập 18 đẩy xung đột giữa tham vọng và lòng trung thành lên cao.', 27000.00, 'bach-tuyet-toc-do-tap-18.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'bach-tuyet-toc-do-tap-18.jpg' OR name = 'Bạch tuyết tóc đỏ - Tập 18');
INSERT INTO products (name, category, details, price, image) SELECT 'Bạch tuyết tóc đỏ - Tập 19', 'Truyện tranh', 'Sau cuộc chiến với nhà Bergat, Zen cùng Shirayuki và các bạn lên đường tới Lilias trong kì nghỉ. Kiki trở về quê nhà, nơi Mitsuhide đến gặp để bày tỏ những tâm tư của mình. Tập 19 dành nhiều không gian cho tình cảm, lựa chọn và niềm kiêu hãnh của người kị sĩ.', 27000.00, 'bach-tuyet-toc-do-tap-19.jpg' WHERE NOT EXISTS (SELECT 1 FROM products WHERE image = 'bach-tuyet-toc-do-tap-19.jpg' OR name = 'Bạch tuyết tóc đỏ - Tập 19');
COMMIT;
