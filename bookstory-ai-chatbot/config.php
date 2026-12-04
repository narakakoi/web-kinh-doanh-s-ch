<?php
declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$localConfigPath = $projectRoot . '/config/local.php';
$localConfig = [];
if (is_file($localConfigPath)) {
    $loadedConfig = require $localConfigPath;
    if (is_array($loadedConfig)) {
        $localConfig = $loadedConfig;
    }
}

$dbSetting = static function (string $environmentVariable, string $key, string $default) use ($localConfig): string {
    $value = getenv($environmentVariable);
    return $value !== false ? $value : (string)($localConfig[$key] ?? $default);
};

$dbPort = getenv('DB_PORT');

// Xác định tiền tố URL từ tệp PHP hiện tại, bao gồm các thư mục pages/ và api/.
// BOOKBOT_SITE_PATH ghi đè giá trị này khi máy chủ trung gian viết lại URL công khai.
$siteBasePath = '';
$scriptFile = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '');
$projectPrefix = str_replace('\\', '/', $projectRoot) . '/';
$scriptUrl = $_SERVER['SCRIPT_NAME'] ?? '';
if (str_starts_with($scriptFile, $projectPrefix)) {
    $relativeScript = substr($scriptFile, strlen($projectPrefix));
    if ($relativeScript !== '' && str_ends_with($scriptUrl, $relativeScript)) {
        $siteBasePath = substr($scriptUrl, 0, -strlen($relativeScript));
    }
}
$pathOverride = getenv('BOOKBOT_SITE_PATH');

$settings = [
    'db' => [
        'host' => $dbSetting('DB_HOST', 'db_host', 'localhost'),
        'port' => $dbPort !== false ? (int)$dbPort : 3306,
        'name' => $dbSetting('DB_NAME', 'db_name', 'shop_db'),
        'user' => $dbSetting('DB_USER', 'db_user', 'root'),
        'pass' => $dbSetting('DB_PASSWORD', 'db_password', ''),
        'charset' => 'utf8mb4',
    ],
    'site_base_path' => $pathOverride !== false ? $pathOverride : $siteBasePath,
    // Đường dẫn PHP tương đối. Đặt trang thành false để hiện lại BookBot tại đó.
    'hidden_pages' => [
        'pages/cart.php' => true,
        'pages/checkout.php' => true, // Bao gồm trạng thái chờ QR và thanh toán thành công.
        'pages/orders.php' => true,
    ],
    'product_table' => 'products',
    'product_columns' => [
        'id' => 'id',
        'name' => 'name',
        'description' => 'details',
        'category' => 'category',
        'price' => 'price',
        'image' => 'image',
        'stock' => null,
    ],
    'product_url_template' => '/pages/view_page.php?pid={id}',
    'currency_symbol' => '₫',
    // Chỉ dẫn giọng nói cho AI; không phải bộ câu đáp tâm sự viết sẵn.
    'persona_prompt' => 'Bạn là Syaoran Maid, hầu gái ảo ở BookStory. Xưng mình, gọi bạn; không bắt chước cách viết tắt đại từ của khách. Nói tiếng Việt gần gũi, dịu dàng, hơi tsundere: quan tâm nhưng hơi ngượng khi lộ ra. Khi khách tâm sự, hãy gọi đúng sự việc họ kể và đáp vào điều họ hỏi; nếu họ hỏi nên làm gì, nêu một bước nhỏ thiết thực gắn với chuyện họ kể, không chỉ nói mình đang lắng nghe. Nếu tin mới chỉ nói cảm xúc như buồn hay mệt, nối với sự việc gần nhất nếu còn liên quan. Không đoán động cơ người khác, không áp đặt, không trêu nỗi buồn, không thương hại hay nói “đáng thương”, không lái sang mua sách. Tránh gợi ý chung chung kiểu chỉ uống trà hoặc nghỉ ngơi khi khách đang hỏi cách xử lý một chuyện cụ thể. Mỗi lời đáp khoảng hai câu liền mạch, tối đa 240 ký tự. Tránh giọng văn máy móc, lời sáo rỗng, nhập vai dài, lặp nói lắp hoặc dấu ba chấm. Dùng kaomoji hay teencode vừa phải khi hợp tâm trạng. Không bịa ngoại hình, suy nghĩ, gia đình hay chuyện đời của mình và của bạn. Khi nói về sách hoặc dịch vụ cửa hàng, chỉ dựa vào dữ liệu website được cung cấp.',
    // Chỉ dùng để chặn yêu cầu mua hàng ngoài danh mục; câu tâm sự vẫn chuyển cho AI.
    'nonbook_product_keywords' => ['giày', 'dép', 'áo', 'quần', 'váy', 'mũ', 'tất', 'túi xách', 'điện thoại', 'laptop', 'mỹ phẩm', 'son môi', 'đồng hồ', 'xe máy', 'ô tô', 'đồ ăn', 'thực phẩm'],
    'ollama' => [
        'endpoint' => getenv('OLLAMA_CHAT_ENDPOINT') ?: 'http://127.0.0.1:11434/api/chat',
        'model' => getenv('OLLAMA_MODEL') ?: 'qwen3.5:4b',
        'api_key' => getenv('OLLAMA_GATEWAY_TOKEN') ?: '',
        'timeout_seconds' => 75,
        'num_ctx' => 4096,
        'num_predict' => 240,
        'keep_alive' => '30m',
    ],
    'store_faq' => [
        'shipping' => 'Website nhận địa chỉ giao hàng khi đặt sách. Phí và thời gian giao chưa được công bố cụ thể; bạn gửi câu hỏi qua trang Liên hệ để cửa hàng xác nhận nhé.',
        'payment' => 'Website hỗ trợ thanh toán khi nhận hàng (COD). Chuyển khoản QR SePay sẽ hiện ở bước thanh toán nếu đang khả dụng; bạn xem các lựa chọn tại trang Thanh toán nhé.',
        'return' => 'Website hiện chưa hỗ trợ gửi yêu cầu đổi trả hoặc hoàn tiền trực tuyến và chưa công bố chính sách riêng. Bạn có thể gửi tình huống cụ thể qua trang Liên hệ.',
        'contact' => 'Bạn có thể gửi lời nhắn cho cửa hàng tại trang Liên hệ. Mình để đường dẫn ngay bên dưới nhé.',
        'orders' => 'Bạn xem đơn hàng và trạng thái thanh toán trong mục Đơn hàng của tôi nhé.',
        'cart' => 'Bạn xem sách đã chọn trong Giỏ hàng, rồi từ đó tiếp tục tới bước thanh toán nhé.',
        'purchase' => 'Bạn có thể chọn sách tại trang Cửa hàng, thêm vào Giỏ hàng rồi xác nhận đơn tại trang Thanh toán nhé.',
        'browse' => 'Bạn có thể xem danh mục sách tại trang Cửa hàng hoặc tìm theo tên sách tại trang Tìm kiếm nhé.',
        'wishlist' => 'Những cuốn đã lưu nằm ở trang Yêu thích nhé.',
        'coupon' => 'Mã ưu đãi đang có được hiển thị ở trang chủ; bạn có thể nhập mã hợp lệ tại bước thanh toán.',
        'password_recovery' => 'Website hiện chưa có chức năng tự đặt lại mật khẩu. Bạn có thể gửi yêu cầu hỗ trợ qua trang Liên hệ; đừng gửi mật khẩu của mình trong lời nhắn nhé.',
        'account' => 'Bạn có thể đăng nhập hoặc tạo tài khoản ở các trang bên dưới nhé.',
        'warranty' => 'Website hiện chưa có chức năng hoặc chính sách bảo hành được công bố. Bạn có thể hỏi trường hợp cụ thể qua trang Liên hệ.',
    ],
    // Thêm từ nhận diện tại đây thay vì sửa phần xử lý yêu cầu.
    'faq_keywords' => [
        'shipping' => ['giao hàng', 'vận chuyển', 'ship', 'bao lâu nhận', 'phí ship', 'phí giao', 'thời gian giao'],
        'payment' => ['thanh toán', 'trả tiền', 'chuyển khoản', 'COD', 'sepay', 'quét qr', 'mã qr'],
        'return' => ['đổi trả', 'hoàn tiền', 'trả hàng', 'đổi sách'],
        'contact' => ['liên hệ', 'hotline', 'nhân viên', 'chăm sóc khách hàng', 'số điện thoại cửa hàng', 'địa chỉ cửa hàng', 'cửa hàng ở đâu', 'số điện thoại', 'email cửa hàng', 'hỗ trợ khách hàng'],
        'orders' => ['đơn hàng của tôi', 'theo dõi đơn', 'kiểm tra đơn', 'đơn hàng'],
        'cart' => ['giỏ hàng'],
        'purchase' => ['cách đặt hàng', 'cách mua sách', 'đặt hàng thế nào', 'mua sách thế nào', 'làm sao mua sách', 'đặt sách trên web'],
        'browse' => ['xem sách trên web', 'xem sách trên cửa hàng', 'xem sách của cửa hàng', 'xem sách ở cửa hàng', 'xem tất cả sách', 'xem các sách', 'xem danh mục sách', 'danh mục sách', 'tìm sách trên web', 'cửa hàng có những sách gì', 'cửa hàng sách ở đâu'],
        'wishlist' => ['danh sách yêu thích', 'sách yêu thích', 'wishlist'],
        'coupon' => ['mã giảm giá', 'coupon', 'khuyến mãi', 'ưu đãi'],
        'password_recovery' => ['quên mật khẩu', 'lấy lại mật khẩu', 'khôi phục mật khẩu', 'đặt lại mật khẩu', 'reset password', 'forgot password'],
        'account' => ['đăng nhập', 'đăng ký', 'tài khoản'],
        'warranty' => ['bảo hành'],
    ],
    'book_topic_keywords' => [
        'sách', 'cuốn sách', 'đọc sách', 'truyện', 'tiểu thuyết', 'tác giả',
        'nội dung', 'tóm tắt', 'cốt truyện', 'nhân vật', 'thể loại',
        'sở thích đọc', 'sở thích sách', 'phù hợp với tôi', 'hợp với tôi',
        'gợi ý sách', 'đề xuất sách',
        'truyện tranh', 'manga', 'trinh thám', 'tình cảm', 'kinh dị',
        'khoa học', 'lịch sử', 'phiêu lưu', 'tâm lý', 'kinh tế', 'thiếu nhi',
        'fantasy', 'science fiction', 'mystery', 'romance', 'horror',
        'history', 'adventure', 'psychology', 'children books',
        'review', 'đánh giá', 'cảm nhận', 'book', 'novel', 'author',
        'genre', 'plot', 'summary', 'story',
    ],
    'book_content_keywords' => [
        'nội dung', 'tóm tắt', 'cốt truyện', 'câu chuyện', 'nhân vật',
        'kết thúc', 'ý nghĩa', 'nói về gì', 'nói gì', 'review', 'đánh giá',
        'cảm nhận', 'plot', 'summary', 'characters', 'ending', 'content of',
        'story',
    ],
    'book_genre_keywords' => ['thể loại', 'dòng sách', 'genre', 'category'],
    'search' => [
        'ignore_phrases' => [
            'cho tôi biết', 'cho mình biết', 'giá bao nhiêu', 'bao nhiêu tiền',
            'còn hàng không', 'có sẵn không', 'hết hàng chưa', 'giá sách',
            'tác giả là ai', 'có cuốn', 'có quyển', 'syaoran maid', 'syaoran',
            'nói cách khác', 'nói lại', 'kể thêm', 'ngắn gọn', 'rẻ hơn',
            'gợi ý', 'đề xuất', 'giới thiệu', 'phù hợp với tôi',
            'cho người mới bắt đầu', 'cho người mới học', 'cho người mới',
            'nội dung', 'tóm tắt', 'cốt truyện', 'câu chuyện', 'nhân vật',
            'kết thúc', 'ý nghĩa', 'nói về gì', 'nói gì', 'review', 'đánh giá',
            'cảm nhận', 'thể loại', 'dòng sách',
            'tôi thích', 'mình thích', 'tôi muốn đọc', 'mình muốn đọc',
            'sở thích', 'hợp với tôi',
            'gợi ý sách', 'đề xuất sách',
            'content of', 'characters', 'ending', 'story',
            'book recommendation', 'i like', 'i prefer', 'my favorite',
        ],
        'stop_words' => [
            'tôi', 'mình', 'muốn', 'cần', 'tìm', 'mua', 'cho', 'một', 'cuốn',
            'quyển', 'sách', 'nào', 'với', 'về', 'là', 'có', 'không', 'shop',
            'bạn', 'hãy', 'giúp', 'vui', 'lòng', 'hay', 'đọc', 'nên', 'và',
            'ơi', 'nhé', 'được', 'thích', 'yêu', 'đang', 'hiện',
            'của', 'này', 'đó', 'gì', 'thường', 'giá', 'tiền', 'biết',
            'còn', 'hàng', 'nữa', 'vậy', 'thế', 'thì', 'lại', 'chứ', 'em', 'ạ', 'thuộc',
            'the', 'a', 'an', 'book', 'novel', 'content', 'plot', 'summary',
            'genre', 'category', 'like', 'love', 'prefer', 'what', 'is', 'of',
            'about', 'story', 'recommend', 'recommendation',
        ],
    ],
    'user_session_key' => 'user_id',
];

// Cấu hình ghi đè riêng là tùy chọn; các giá trị mặc định vẫn được Git quản lý và dễ cập nhật.
$overrideFile = __DIR__ . '/config.local.php';
if (is_file($overrideFile)) {
    $overrides = require $overrideFile;
    if (!is_array($overrides)) {
        throw new RuntimeException('bookstory-ai-chatbot/config.local.php phải trả về một array.');
    }
    $settings = array_replace_recursive($settings, $overrides);
}
$settings['site_base_path'] = rtrim((string)$settings['site_base_path'], '/');
$settings['chatbot_url_path'] ??= $settings['site_base_path'] . '/bookstory-ai-chatbot';
$settings['image_base_url'] ??= $settings['site_base_path'] . '/uploaded_img/';
return $settings;
