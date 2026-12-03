<?php
declare(strict_types=1);

/** Chỉ dẫn tới chức năng thật của website; không tạo đường dẫn chính sách chưa tồn tại. */
function bb_faq_context(string $message, ?string $previousTopic = null): array
{
    global $config;
    $normalized = bb_normalize_text($message);
    $text = ' ' . $normalized . ' ';
    $topic = null;
    $unsupported = [
        'installment' => ['tra gop', 'vi dien tu', 'the tin dung'],
        'gift_wrap' => ['goi qua', 'goi qua tang'],
        'preorder' => ['dat truoc', 'preorder'],
    ];
    foreach ($unsupported as $key => $keywords) {
        foreach ($keywords as $keyword) {
            if (str_contains($text, ' ' . $keyword . ' ')) { $topic = $key; break 2; }
        }
    }
    foreach ($config['faq_keywords'] ?? [] as $key => $keywords) {
        if ($topic !== null) break;
        foreach ($keywords as $keyword) {
            if (str_contains($text, ' ' . bb_normalize_text($keyword) . ' ')) {
                $topic = $key;
                break;
            }
        }
    }
    if ($topic === null && $previousTopic !== null && mb_strlen($normalized) <= 45
        && preg_match('/^(?:o dau|cho nao|trang nao|link|duong dan|mo o dau|xem o dau|vao dau|bam dau|cho minh link|gui link|co link khong)(?: .*)?$/', $normalized)) {
        $topic = $previousTopic;
    }
    if ($topic === null && $previousTopic === 'password_recovery' && (
        preg_match('/^(?:vay gio lam sao|gio lam sao|lam sao bay gio|phai lam sao|gio sao|gui chua|gui di|giup minh|oke|ok|duoc roi)$/', $normalized)
        || filter_var(trim($message), FILTER_VALIDATE_EMAIL)
    )) {
        $topic = 'password_recovery';
    }
    if ($topic === null) return [];

    $answer = match ($topic) {
        'installment' => 'Website hiện chưa hỗ trợ trả góp, ví điện tử hoặc thanh toán thẻ. Bạn có thể chọn COD hoặc QR SePay khi phương thức này hiện ở trang Thanh toán.',
        'gift_wrap' => 'Website hiện chưa hỗ trợ dịch vụ gói quà.',
        'preorder' => 'Website hiện chưa hỗ trợ đặt trước sách.',
        default => trim((string)($config['store_faq'][$topic] ?? '')),
    };
    if ($topic === 'contact' && preg_match('/hotline|so dien thoai|dia chi cua hang|email cua hang/', $normalized)) {
        $answer = 'Website chưa công bố số hotline, địa chỉ hay email liên hệ trực tiếp. Bạn có thể gửi lời nhắn qua trang Liên hệ để được hỗ trợ.';
    }
    if ($topic === 'password_recovery' && $previousTopic === 'password_recovery') {
        if (filter_var(trim($message), FILTER_VALIDATE_EMAIL)) {
            $answer = 'Mình không thể xác minh hay đặt lại mật khẩu ngay trong chat. Bạn đừng gửi thêm thông tin tài khoản ở đây; hãy mở trang Liên hệ để gửi yêu cầu hỗ trợ nhé.';
        } elseif (preg_match('/^(?:gui chua|gui di|giup minh|oke|ok|duoc roi)$/', $normalized)) {
            $answer = 'Mình không thể gửi yêu cầu thay bạn. Website chưa hỗ trợ tự đặt lại mật khẩu; bạn hãy bấm Trang Liên hệ bên dưới để gửi yêu cầu hỗ trợ nhé.';
        }
    }
    if ($answer === '') return [];

    $pageLinks = [
        'shipping' => [['Trang thanh toán', 'pages/checkout.php'], ['Hỏi về giao hàng', 'pages/contact.php']],
        'payment' => [['Trang thanh toán', 'pages/checkout.php']],
        'return' => [['Trang Liên hệ', 'pages/contact.php']],
        'contact' => [['Trang Liên hệ', 'pages/contact.php']],
        'orders' => [['Đơn hàng của tôi', 'pages/orders.php']],
        'cart' => [['Giỏ hàng', 'pages/cart.php']],
        'purchase' => [['Cửa hàng', 'pages/shop.php'], ['Giỏ hàng', 'pages/cart.php'], ['Trang thanh toán', 'pages/checkout.php']],
        'browse' => [['Cửa hàng', 'pages/shop.php'], ['Tìm kiếm sách', 'pages/search_page.php']],
        'wishlist' => [['Sách yêu thích', 'pages/wishlist.php']],
        'coupon' => [['Ưu đãi hiện có', 'index.php#bs-offers-title'], ['Trang thanh toán', 'pages/checkout.php']],
        'password_recovery' => [['Trang Liên hệ', 'pages/contact.php']],
        'account' => [['Đăng nhập', 'pages/login.php'], ['Đăng ký', 'pages/register.php']],
        'warranty' => [['Trang Liên hệ', 'pages/contact.php']],
        'installment' => [['Trang thanh toán', 'pages/checkout.php']],
    ];
    $base = rtrim((string)($config['site_base_path'] ?? ''), '/');
    $links = array_map(static fn($item) => ['label' => $item[0], 'url' => $base . '/' . $item[1]], $pageLinks[$topic] ?? []);
    return ['topic' => $topic, 'answer' => $answer, 'links' => $links];
}

function bb_matches_configured_keyword(string $message, string $configKey): bool
{
    global $config;
    $text = ' ' . bb_normalize_text($message) . ' ';
    foreach ($config[$configKey] ?? [] as $keyword) {
        $keyword = bb_normalize_text((string)$keyword);
        if ($keyword !== '' && str_contains($text, ' ' . $keyword . ' ')) return true;
    }
    return false;
}

function bb_is_book_related(string $message): bool
{
    return bb_matches_configured_keyword($message, 'book_topic_keywords');
}

/** Chỉ chặn yêu cầu giao dịch rõ ràng về mặt hàng ngoài sách, không chặn lời tâm sự. */
function bb_nonbook_product_request(string $message): bool
{
    if (bb_is_book_related($message)) return false;
    $text = ' ' . bb_normalize_text($message) . ' ';
    if (!bb_matches_configured_keyword($message, 'nonbook_product_keywords')) return false;
    $storeRequest = preg_match('/\b(?:shop|cua hang|bookstory|bao gia|gia bao nhieu|con hang|dat hang|ship|giao hang|co ban|ban cho|ban giay|ban doi|ban hang)\b/', $text) === 1;
    $buyRequest = preg_match('/\b(?:mua|dat mua|tu van|goi y)\b/', $text) === 1;
    $personalStory = preg_match('/\b(?:nhung|ma|vi|me|bo|ba|gia dinh|buon|tam su|phan van)\b/', $text) === 1;
    return $storeRequest || ($buyRequest && !$personalStory);
}

function bb_is_book_content_question(string $message): bool
{
    return bb_matches_configured_keyword($message, 'book_content_keywords');
}

function bb_is_book_genre_question(string $message): bool
{
    return bb_matches_configured_keyword($message, 'book_genre_keywords');
}

require_once __DIR__ . '/conversation.php';
