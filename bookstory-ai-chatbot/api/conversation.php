<?php
declare(strict_types=1);

const BB_BUSY_MESSAGE = 'Hiện mình đang bận, chưa thể nói chuyện với bạn được. Bạn đợi mình một chút rồi nhắn lại nhé.';
const BB_CLARIFY_MESSAGE = 'Mình chưa hiểu, bạn có thể nói lại không?';

/** Bộ nhớ/cache chỉ thuộc phiên và tài khoản hiện tại, tự hết hạn sau 30 phút. */
function &bb_conversation(): array
{
    $owner = bb_user_id();
    if (($_SESSION['syaoran']['owner'] ?? null) !== $owner || time() - ($_SESSION['syaoran']['updated'] ?? 0) > 1800) {
        $_SESSION['syaoran'] = ['owner' => $owner, 'turns' => [], 'cache' => [], 'choices' => []];
    }
    $_SESSION['syaoran']['updated'] = time();
    return $_SESSION['syaoran'];
}

function bb_phrase(string $key, array $phrases): string
{
    $state = &bb_conversation();
    $index = $state['choices'][$key] ?? 0;
    $state['choices'][$key] = $index + 1;
    return $phrases[$index % count($phrases)];
}

function bb_short_reply(string $text, int $limit = 280): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
    if (mb_strlen($text) <= $limit) return $text;
    $part = mb_substr($text, 0, $limit - 1);
    $end = mb_strrpos($part, ' ');
    return rtrim($end === false ? $part : mb_substr($part, 0, $end), ',;: ') . '…';
}

/** Bỏ token trang trí riêng lẻ trong lời nhắn tiếng Việt, giữ nguyên bản trên UI. */
function bb_model_text(string $text): string
{
    $tokens = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $words = array_filter($tokens, fn($token) => preg_match('/[a-zA-Z0-9\x{00C0}-\x{024F}\x{1E00}-\x{1EFF}]/u', $token));
    // Nội dung ngôn ngữ khác không có từ Latin vẫn được chuyển nguyên vẹn.
    return $words ? implode(' ', $words) : $text;
}

/** Mở rộng đại từ viết tắt của khách trong ngữ cảnh tâm sự, không đổi tin nhắn hiển thị. */
function bb_social_model_text(string $text): string
{
    $clean = bb_model_text($text);
    return preg_replace('/(?<![\p{L}\p{N}])t(?![\p{L}\p{N}])/iu', 'tôi', $clean) ?? $clean;
}

/** Sửa đại từ model lỡ gán cảm xúc hoặc lời khuyên của khách cho chính trợ lý. */
function bb_social_reply_perspective(string $reply): string
{
    $reply = preg_replace('/\b(khiến|làm) mình (?=cảm thấy\b|buồn\b|mệt\b|đau lòng\b|tổn thương\b|cô đơn\b)/iu', '$1 bạn ', $reply) ?? $reply;
    $reply = preg_replace('/([.!?]\s+)mình có thể thử\b/iu', '$1Bạn có thể thử', $reply) ?? $reply;
    $reply = preg_replace('/([.!?]\s+)mình (nên|cần|hãy|thử)\b/iu', '$1Bạn $2', $reply) ?? $reply;
    $reply = preg_replace('/([.!?]\s+)mình\b/u', '$1Mình', $reply) ?? $reply;
    return $reply;
}

/** Nhận lời khen hướng tới Syaoran, không nhầm với lời khen sách hay câu hỏi về bản thân khách. */
function bb_is_maid_compliment(string $message): bool
{
    $text = bb_normalize_text($message);
    return preg_match('/\b(?:ban|syaoran|maid|bookbot)\b.{0,35}\b(?:dep|xinh|de thuong|dang yeu|cute|gioi|tot bung)\b/', $text) === 1
        || preg_match('/\b(?:thich|yeu|quy|men)\s+(?:ban|syaoran|maid|bookbot)\b/', $text) === 1;
}

/** Lời khen nên có nét ngượng đáng yêu; các câu khác chỉ điểm xuyết khi phù hợp. */
function bb_expressive_reply(string $message, string $answer, string $emotion, string $status, bool $hasProducts = false): string
{
    $answer = bb_short_reply($answer);
    if ($status === 'ready' && !$hasProducts && $answer !== BB_CLARIFY_MESSAGE && bb_is_maid_compliment($message)) {
        $state = &bb_conversation();
        $turn = (int)($state['choices']['compliment_turn'] ?? 0);
        $state['choices']['compliment_turn'] = $turn + 1;
        // Không giữ câu AI tự nhận mình đẹp/giỏi; nhận lời khen khiêm tốn và hơi tsundere.
        $normalizedAnswer = bb_normalize_text($answer);
        if (preg_match('/^(?:dung vay|chinh xac|tat nhien|syaoran biet|minh biet)/', $normalizedAnswer)
            || preg_match('/\bsyaoran\b/', $normalizedAnswer)) {
            $answer = [
                'N-nói thế làm mình ngượng đấy. Cảm ơn bạn nha.',
                'Hông có đâu... nhưng bạn khen vậy, mình vui lắm đó.',
                'Khen mình nữa là mình đỏ mặt thật đấy. Cảm ơn bạn nhé.',
            ][$turn % 3];
        }
        $marks = ['(⁄ ⁄•⁄ω⁄•⁄ ⁄)', '♡', '(｡•ᴗ•｡)'];
        $mark = $marks[$turn % count($marks)];
        if (preg_match('/[♡♥❥ღᥫᩣᰔᩚ]|[（(][^()（）]{1,32}[)）]/u', $answer)) return $answer;
        // Một lượt dùng TeenCode nhẹ, không chèn vào mọi câu trả lời.
        if ($turn % 3 === 1) {
            $normalizedAnswer = bb_normalize_text($answer);
            if (preg_match('/\b(?:hong|nha)\b/', $normalizedAnswer)) $mark = '♡';
            elseif (preg_match('/\bnhe\b/', $normalizedAnswer)) {
                $answer = preg_replace('/nhé/u', 'nha', $answer, 1) ?? $answer;
                $mark = '♡';
            } else $mark = 'Mình ngại đó nha ♡';
        }
        return bb_short_reply($answer, 280 - mb_strlen($mark) - 1) . ' ' . $mark;
    }
    if ($status !== 'ready' || !in_array($emotion, ['welcome', 'happy', 'shy', 'thank_you', 'goodbye'], true)) return $answer;
    // Không thêm vào giá/tồn kho, hoặc câu đã có biểu cảm do model viết.
    if (preg_match('/\d|giá|tồn kho|hết hàng|[♡♥❥ღᥫᩣᰔᩚ✧]|[（(][^()（）]{1,32}[)）]/u', $answer)) return $answer;
    $state = &bb_conversation();
    $turn = $state['choices']['expression_turn'] ?? 0;
    $state['choices']['expression_turn'] = $turn + 1;
    if ($turn % 3 !== 0) return $answer;
    $marks = match ($emotion) {
        'welcome' => ['(｡•ᴗ•｡)', 'ღ'],
        'shy' => ['(⁄ ⁄•⁄ω⁄•⁄ ⁄)', '♡'],
        'thank_you' => ['♡', '(´｡• ᵕ •｡`)'],
        'goodbye' => ['(｡•ᴗ•｡)ﾉ', '♡'],
        default => ['(｡•̀ᴗ-)✧', '♡'],
    };
    $mark = bb_phrase('expression_' . $emotion, $marks);
    return bb_short_reply($answer, 280 - mb_strlen($mark) - 1) . ' ' . $mark;
}

function bb_maid_reply(string $message, string $answer, array $products = [], string $emotion = 'talking', string $source = 'rules', string $status = 'ready'): array
{
    $state = &bb_conversation();
    $answer = bb_expressive_reply($message, $answer, $emotion, $status, $products !== []);
    $state['turns'][] = ['user' => mb_substr($message, 0, 180), 'assistant' => $answer, 'mode' => $products ? 'books' : ($state['mode'] ?? 'rules')];
    $state['turns'] = array_slice($state['turns'], -4);
    return [
        'ok' => true,
        'answer' => $answer,
        'products' => array_map(fn($row) => bb_format_product($row, $row['_reason'] ?? null), $products),
        'ai_enabled' => in_array($source, ['model', 'cache'], true),
        'response_source' => $source,
        'service_status' => $status,
        'retry_after' => $status === 'busy' ? max(1, ($state['busy_until'] ?? time() + 20) - time()) : 0,
        'emotion' => $emotion,
        'gif_position' => in_array($emotion, ['welcome', 'listening', 'apology', 'confused'], true) ? 'before' : 'after',
    ];
}

/** Chỉ nối chủ đề khi khách dùng đại từ/câu hỏi nối tiếp, không áp sang chủ đề mới. */
function bb_resolve_subject(string $message): array
{
    $state = &bb_conversation();
    $text = bb_normalize_text($message);
    // Bỏ ngân sách trước khi chuẩn hóa: 200.000 không được biến thành "200 000"
    // rồi để sót "000" thành từ khóa tìm tên sách.
    $withoutBudget = bb_normalize_text(preg_replace(bb_budget_pattern(), ' ', bb_fold_text($message)) ?? $message);
    $searchMessage = preg_replace('/\b(?:(?:toi|minh|em|be)\s+)?\d+\s*tuoi\b|\b(?:toi|minh|em) la (?:sinh vien|hoc sinh|nhan vien|nguoi di lam)\b/', ' ', $withoutBudget) ?? $withoutBudget;
    $terms = bb_search_terms($searchMessage);
    $referent = preg_match('/cuon (nay|do|kia)|quyen (nay|do)|sach (nay|do)|truyen (nay|do)|con (nay|do)|noi (lai|cach khac)|ke them/', $text) === 1;
    $shortFollowup = !$terms && (bb_parse_budget($message) !== null || preg_match('/gia|bao nhieu|con hang|ton kho|re hon|noi dung|tom tat|the loai/', $text));
    if (!empty($state['subject']) && ($referent || $shortFollowup)) {
        $clean = preg_replace('/\b(?:cuon|quyen|sach|truyen|con) (?:nay|do|kia)\b/', '', $text) ?? $text;
        // Có từ khóa chủ đề mới thì không dùng chủ đề cũ, kể cả khi có chữ “cuốn này”.
        if ($referent && bb_search_terms($clean) && !preg_match('/noi (lai|cach khac)|ke them/', $text)) return [$message, false];
        return [$state['subject'], true];
    }
    return [implode(' ', $terms), false];
}

function bb_remembered_products(?float $budget, bool $includeUnavailable = false): array
{
    $state = &bb_conversation();
    $id = (int)($state['product_ids'][0] ?? 0);
    if ($id <= 0) return [];
    $where = bb_col('id', 'p') . ' = :id';
    $params = [':id' => $id];
    if ($budget !== null) { $where .= ' AND ' . bb_col('price', 'p') . ' <= :budget'; $params[':budget'] = $budget; }
    $stock = bb_col('stock', 'p');
    if ($stock !== null && !$includeUnavailable) $where .= ' AND (' . $stock . ' > 0 OR ' . $stock . ' IS NULL)';
    $stmt = bb_db()->prepare('SELECT ' . bb_product_select('p') . ' FROM ' . bb_table('product_table') . ' p WHERE ' . $where);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Không có từ chỉ sách: chỉ nhận tên sách rõ ràng, tránh "ai" khớp "Kaisen". */
function bb_named_books(array $products, string $subject): array
{
    $nameQuery = bb_normalize_text($subject);
    return array_values(array_filter($products, function ($product) use ($nameQuery) {
        $name = bb_normalize_text((string)$product['name']);
        return $nameQuery !== '' && ($nameQuery === $name || (count(explode(' ', $nameQuery)) >= 2 && str_starts_with($name, $nameQuery . ' ')));
    }));
}

function bb_chat_reply(string $message): array
{
    $state = &bb_conversation();
    $text = bb_normalize_text($message);
    $state['mode'] = 'rules';
    unset($state['social_kind'], $state['profile']); // Xóa phân loại tâm sự cũ trong phiên.
    $nonbookRequest = bb_nonbook_product_request($message);
    if (!$nonbookRequest) unset($state['nonbook_request_count']);
    // Chỉ lời chào độc lập dùng mẫu nhanh; không phân loại hay soạn mẫu tâm sự.
    $greeting = bb_normalize_text(bb_model_text($message));
    if (preg_match('/^(?:(?:xin )?chao(?: ban| syaoran| maid| bookbot)?|hi|hello|hey)(?: (?:uwu|owo))*$/', $greeting)) {
        $state['mode'] = 'social';
        return bb_maid_reply($message, bb_phrase('maid_greeting', [
            'Bạn đến rồi à? Mình chừa sẵn một chỗ cho bạn rồi… tình cờ thôi đấy. Ngồi xuống nghỉ một chút nhé.',
            'Chào bạn, Syaoran Maid đây. Thấy bạn ghé thì mình cũng hơi vui… một chút thôi nhé. Hôm nay bạn thế nào?',
            'M-mình đang đợi bạn ghé đấy… À, chào bạn! Muốn tìm sách hay ngồi kể chuyện một chút, mình đều nghe nhé.',
            'Bạn ghé đúng lúc thật. Mình vừa chuẩn bị một góc yên tĩnh… cũng có nghĩ đến bạn một chút. Chào mừng bạn nhé!',
        ]), [], 'welcome');
    }
    if ($nonbookRequest) {
        unset($state['service_topic'], $state['subject'], $state['product_ids']);
        $state['mode'] = 'nonbook';
        $state['nonbook_request_count'] = min(2, (int)($state['nonbook_request_count'] ?? 0) + 1);
        if ($state['nonbook_request_count'] === 1) {
            $reply = bb_maid_reply($message, 'BookStory là cửa hàng sách, hiện không bán mặt hàng này. Bạn có thể xem các đầu sách ở trang Cửa hàng nhé.', [], 'apology');
        } else {
            $generated = bb_persona_answer($message, [], 'nonbook_repeat');
            $answer = $generated['answer'] ?? 'Bạn lại hỏi món đó nữa à? Mình chỉ bán sách thôi, hông có món ấy đâu nhé. Hay để mình cùng bạn chọn một cuốn sách ở Cửa hàng nha?';
            $reply = bb_maid_reply($message, $answer, [], $generated['emotion'] ?? 'shy', $generated['source'] ?? 'rules');
        }
        global $config;
        $reply['links'] = [['label' => 'Cửa hàng sách', 'url' => rtrim((string)($config['site_base_path'] ?? ''), '/') . '/pages/shop.php']];
        return $reply;
    }
    $faq = bb_faq_context($message, $state['service_topic'] ?? null);
    if ($faq) {
        $state['service_topic'] = $faq['topic'];
        $state['mode'] = 'service';
        $reply = bb_maid_reply($message, $faq['answer'], [], 'bow');
        $reply['links'] = $faq['links'];
        return $reply;
    }
    unset($state['service_topic']);
    $recommendRequest = preg_match('/goi y|de xuat|nen doc|nen mua|gioi thieu|\b(?:recommend(?:ation|ations)?|suggest(?:ion|ions)?)\b|\b(?:sach|cuon|quyen|truyen) khac\b/', $text) === 1;
    $explicitBook = bb_is_book_related($message) || preg_match('/cuon|quyen|ngan sach/', $text) || $recommendRequest;
    if ($explicitBook && preg_match('/cho (be|tre|con)|thieu nhi/', $text) && preg_match('/\d+ tuoi/', $text) && !preg_match('/tranh|lich su|dong vat|khoa hoc|co tich/', $text)) {
        return bb_maid_reply($message, 'Bạn nhỏ thích chủ đề nào: động vật, truyện tranh hay lịch sử? Danh mục chưa có độ tuổi khuyến nghị, nên mình sẽ hỏi kỹ trước khi gợi ý nhé.', [], 'listening');
    }

    [$subject, $followup] = bb_resolve_subject($message);
    if ($recommendRequest) {
        $subject = implode(' ', bb_search_terms($message));
        $followup = false;
    }
    $budget = bb_parse_budget($message);
    $intent = bb_is_book_content_question($message) ? 'content' : 'recommend';
    if (!$recommendRequest && preg_match('/\bgia\b|bao nhieu|\btien\b/', $text)) $intent = 'price';
    if (preg_match('/con hang|het hang|ton kho|co san/', $text)) $intent = 'stock';
    if (preg_match('/tac gia|ai viet/', $text)) $intent = 'author';
    if (bb_is_book_genre_question($message)) $intent = 'genre';
    if ($followup && preg_match('/noi (lai|cach khac)|ke them/', $text)) $intent = $state['intent'] ?? 'content';
    $generic = $subject === '' && ($explicitBook || preg_match('/goi y|de xuat|nen doc|nen mua|gioi thieu/', $text));
    if ($intent === 'genre' && $subject === '') return bb_maid_reply($message, 'Góc sách hiện có: ' . implode(', ', bb_product_categories()) . '. Bạn thích thể loại nào để mình chọn cùng nhé?', [], 'happy');
    if ($intent === 'content' && $subject === '') return bb_maid_reply($message, 'Bạn muốn nghe về cuốn nào? Cho mình tên sách nhé, mình sẽ xem mô tả trong danh mục cho bạn.', [], 'thinking');

    $products = $followup ? bb_remembered_products($budget) : ($subject !== '' || $budget !== null || $generic ? bb_search_products($subject, 3, $budget, false, $intent === 'recommend') : []);
    if (!$explicitBook && $budget === null && !$followup) $products = bb_named_books($products, $subject);
    if (!$products) {
        $unavailable = $followup ? bb_remembered_products($budget, true) : ($subject !== '' ? bb_search_products($subject, 1, $budget, true) : []);
        if (!$explicitBook && $budget === null && !$followup) $unavailable = bb_named_books($unavailable, $subject);
        unset($state['subject'], $state['product_ids']);
        if ($unavailable && isset($unavailable[0]['stock']) && (int)$unavailable[0]['stock'] <= 0) {
            return bb_maid_reply($message, 'Mình tìm thấy “' . $unavailable[0]['name'] . '”, nhưng cuốn này hiện hết hàng rồi. Bạn muốn mình tìm sách cùng thể loại không?', [], 'apology');
        }
        if ($explicitBook || $budget !== null) return bb_maid_reply($message, bb_phrase('missing', ['Mình chưa tìm thấy sách khớp yêu cầu trong danh mục hiện tại. Bạn gửi lại tên sách hoặc đổi thể loại, ngân sách để mình tìm cùng nhé.', 'Tiếc quá, quầy sách hiện chưa có kết quả phù hợp. Bạn muốn thử một tên sách hay mức giá khác không?']), [], 'apology');
        $state['mode'] = 'social';
        $generated = bb_persona_answer($message, [], 'social');
        return bb_maid_reply($message, $generated['answer'] ?? BB_BUSY_MESSAGE, [], $generated['emotion'] ?? 'apology', $generated['source'] ?? 'rules', $generated ? 'ready' : 'busy');
    }

    $state['subject'] = $subject !== '' ? $subject : (string)$products[0]['name'];
    $state['intent'] = $intent;
    $state['product_ids'] = array_column($products, 'id');
    $first = $products[0];
    $name = '“' . $first['name'] . '”';
    if ($intent === 'price') {
        $price = is_numeric($first['price'] ?? null) ? number_format((float)$first['price'], 0, ',', '.') . ' ₫' : null;
        $answer = $price === null ? 'Danh mục chưa có giá cho ' . $name . '. Mình không đoán giá đâu; bạn liên hệ cửa hàng giúp mình nhé.' : bb_phrase('price', [$name . ' có giá ' . $price . ' nhé. Mình để thẻ sách ngay bên dưới để bạn xem tiện hơn.', 'Mình kiểm tra rồi: ' . $price . ' cho ' . $name . '. Vừa ý bạn chứ?']);
        return bb_maid_reply($message, $answer, $products, 'success');
    }
    if ($intent === 'stock') {
        $answer = !isset($first['stock']) ? bb_phrase('stock_unknown', ['Danh mục chưa cập nhật tồn kho của ' . $name . '. Bạn hỏi cửa hàng xác nhận giúp mình nhé, mình không muốn hứa nhầm với bạn.', 'Mình tìm thấy ' . $name . ', nhưng chưa có số lượng tồn kho. Để chắc chắn, bạn xác nhận với cửa hàng trước khi đặt nhé.']) : $name . ' hiện còn ' . (int)$first['stock'] . ' cuốn theo danh mục nhé.';
        return bb_maid_reply($message, $answer, $products, 'thinking');
    }
    if ($intent === 'author') return bb_maid_reply($message, 'Danh mục chưa có thông tin tác giả riêng cho ' . $name . '. Mình chỉ xác nhận được nội dung trên thẻ sách, không đoán tên tác giả đâu nhé.', $products, 'thinking');
    if ($intent === 'genre') return bb_maid_reply($message, bb_phrase('genre', [$name . ' nằm trong thể loại ' . $first['category'] . ' nhé. Bạn thường thích đọc dòng sách này à?', 'Mình kiểm tra thẻ sách rồi: ' . $first['category'] . '. Nếu hợp gu, mình cùng bạn xem tiếp nhé.']), $products, 'happy');
    if ($intent === 'content' && trim(strip_tags((string)($first['description'] ?? ''))) === '') return bb_maid_reply($message, 'Cuốn này chưa có mô tả nội dung trong danh mục. Mình không muốn kể sai cho bạn; bạn xem thông tin ở trang sách hoặc hỏi cửa hàng nhé.', $products, 'confused');

    $generated = bb_persona_answer($message, $products, $intent);
    if (!$generated) return bb_maid_reply($message, BB_BUSY_MESSAGE, $products, 'apology', 'rules', 'busy');
    return bb_maid_reply($message, $generated['answer'], $products, $intent === 'content' ? 'talking' : 'happy', $generated['source']);
}

/** Cache ý trả lời, không cache giá/tồn kho: mỗi request luôn đọc lại sản phẩm. */
function bb_persona_answer(string $message, array $products, string $intent): ?array
{
    global $config;
    $state = &bb_conversation();
    if (($state['busy_until'] ?? 0) > time()) return null;
    $facts = array_map(fn($row) => ['name' => (string)$row['name'], 'description' => mb_substr(strip_tags((string)($row['description'] ?? '')), 0, 320), 'category' => (string)($row['category'] ?? '')], array_slice($products, 0, 1));
    // Loại điểm xếp hạng khỏi fingerprint để cùng sách/cùng dữ kiện dùng được cache.
    $snapshot = array_map(fn($row) => array_intersect_key($row, array_flip(['id', 'name', 'description', 'category', 'price', 'stock'])), $products);
    $modelMessage = $intent === 'social' ? bb_social_model_text($message) : bb_model_text($message);
    $historyMode = $intent === 'nonbook_repeat' ? 'nonbook' : 'social';
    $history = !$products ? array_slice(array_values(array_filter($state['turns'], fn($turn) => ($turn['mode'] ?? '') === $historyMode && ($intent === 'nonbook_repeat' || bb_social_model_text($turn['user']) !== $modelMessage) && $turn['assistant'] !== BB_CLARIFY_MESSAGE && $turn['assistant'] !== BB_BUSY_MESSAGE)), -2) : [];
    $signature = hash('sha256', json_encode([$intent, $snapshot, $modelMessage, $history, $config['persona_prompt'] ?? '', $config['ollama']['model'] ?? '', $config['ollama']['endpoint'] ?? '', 'maid-ai-routing-v16'], JSON_UNESCAPED_UNICODE));
    foreach ($state['cache'] as $key => $item) if ($item['expires'] < time()) unset($state['cache'][$key]);
    if (isset($state['cache'][$signature])) {
        $cached = &$state['cache'][$signature];
        $index = $cached['next'] % count($cached['replies']);
        $answer = $cached['replies'][$index];
        $cached['next']++;
        return ['answer' => $answer, 'source' => $cached['ai'][$index] ? 'cache' : 'catalog_cache', 'emotion' => $cached['emotion'] ?? 'talking'];
    }
    $ai = $config['ollama'] ?? [];
    if (!function_exists('curl_init')) return null;
    $headers = ['Content-Type: application/json', 'ngrok-skip-browser-warning: 1'];
    if (trim((string)($ai['api_key'] ?? '')) !== '') $headers[] = 'Authorization: Bearer ' . trim((string)$ai['api_key']);
    $persona = (string)($config['persona_prompt'] ?? 'Bạn là Syaoran Maid của BookStory. Xưng mình, gọi bạn; dịu dàng, hơi tsundere. Viết tiếng Việt tự nhiên và quan tâm đến người đang trò chuyện.');
    if ($products) {
        $system = $persona . ' Chỉ dùng dữ liệu sách được cung cấp, không dùng kiến thức ngoài, không nói giá hay tồn kho. Trả JSON replies gồm hai cách nói khác nhau. Không tự giới thiệu.';
        $user = "Dữ liệu sách:\n" . json_encode($facts, JSON_UNESCAPED_UNICODE) . "\nYêu cầu: " . ($intent === 'content' ? 'Tóm tắt mô tả, không thêm tình tiết.' : 'Gợi ý một cuốn trong dữ liệu, giữ đúng tên sách.') . "\nKhách hỏi: " . $message;
        $messages = [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $user]];
        $format = ['type' => 'object', 'properties' => ['replies' => ['type' => 'array', 'items' => ['type' => 'string'], 'minItems' => 2, 'maxItems' => 2]], 'required' => ['replies']];
    } else {
        if ($intent === 'nonbook_repeat') {
            $system = 'Bạn là Syaoran Maid của BookStory, một cửa hàng CHỈ BÁN SÁCH. Đây là LẦN THỨ HAI khách hỏi mua mặt hàng ngoài sách sau khi đã được nhắc. NGAY LƯỢT NÀY, mở đầu bằng một câu trêu nhẹ kiểu tsundere như “Ơ kìa, lại hỏi món ấy à?” hoặc “Bạn cố tình trêu mình đấy hả?”, rồi nói rõ BookStory không bán món đó và khéo mời xem sách. Không mỉa mai, không nhận bán, báo giá hay nói có sẵn mặt hàng đó. Không bịa tên sách, giá, tồn kho. Mỗi lời đáp ngắn, tự nhiên. Trả JSON: understood=true, emotion="shy", replies gồm hai cách đáp khác nhau.';
        } else {
            $system = $persona . ' BookStory chỉ bán sách. Có thể trò chuyện về chuyện đời thường, kể cả giày dép, nhưng tuyệt đối không nhận bán, có sẵn, giữ hàng, báo giá hay tư vấn chọn mua sản phẩm ngoài sách. Nếu khách muốn mua sản phẩm khác, nói rõ BookStory không bán mặt hàng đó. Với chuyện tâm sự, đừng ép quay lại mua sách. Dùng lời khách đã kể gần đây để hiểu câu ngắn ở lượt sau; ưu tiên sự việc cụ thể hơn câu đáp chung như “mình ở đây nghe bạn”. Nếu khách hỏi cách xử lý, đưa một gợi ý đầu tiên phù hợp rồi mới hỏi thêm khi cần. Tôn trọng khi bạn muốn dừng. Không gán gu theo tuổi/giới. Không bịa số liệu hay chính sách web. understood=true khi lời nhắn có nghĩa, dù bạn chưa biết nguyên nhân hay chi tiết; hãy phản hồi phần đã hiểu rồi hỏi thêm nhẹ nhàng nếu cần. Chỉ đặt understood=false khi lời nhắn vô nghĩa hoặc thật sự không xác định được ý, và trả đúng: ' . BB_CLARIFY_MESSAGE . ' Ký tự trang trí không làm thay đổi ý câu. emotion thể hiện thái độ đáp của trợ lý: listening khi lắng nghe/thấu hiểu, confused chỉ khi chưa hiểu ý. Trả JSON với understood (boolean), emotion (tên GIF phù hợp), reply (một lời đáp hoàn chỉnh).';
            $system .= ' Bạn chính là Syaoran Maid; xưng mình, không tự gọi tên Syaoran ở ngôi thứ ba. Người dùng nói “bạn” là đang gọi bạn. Khi người dùng khen bạn, hãy cảm ơn hơi ngượng, khiêm tốn và tự nhiên; đừng tự nhận mình đẹp hay giỏi. Không nhận có thể ôm/chạm người dùng ngoài đời. Với lời tâm sự nối tiếp, câu đầu phải cho thấy bạn nhớ sự việc cụ thể họ vừa kể; đừng chỉ lặp lại cảm xúc rồi nói mình lắng nghe. Có thể dùng một kaomoji, dấu tim hoặc một từ TeenCode quen thuộc như “hông”, “nha” khi hợp, không dùng dồn dập.';
            $system .= ' Chỉ viết MỘT reply hoàn chỉnh khoảng hai câu: câu đầu phản hồi đúng sự việc, câu sau trả lời câu hỏi hoặc gợi ý một việc nhỏ phù hợp. Không dùng đại từ “t” hay “T” để xưng hoặc gọi khách; không nói “đáng thương” và không lấy việc uống trà/nước làm lời khuyên chính. Không dùng cách nói tối nghĩa hoặc cực đoan.';
        }
        $messages = [['role' => 'system', 'content' => $system]];
        if ($intent === 'social' && $history) {
            // Giữ lời khách làm ngữ cảnh; không đưa câu đáp cũ chung chung cho model bắt chước.
            $recentUserMessages = array_map(fn($turn) => bb_social_model_text($turn['user']), $history);
            $messages[] = ['role' => 'user', 'content' => 'Bối cảnh khách vừa kể (theo thứ tự, không phải câu hỏi mới): ' . json_encode($recentUserMessages, JSON_UNESCAPED_UNICODE) . "\nTin nhắn mới cần trả lời: " . $modelMessage . "\nNếu tin mới chỉ bộc lộ cảm xúc hoặc hỏi tiếp, trong reply hãy nhắc cụ thể chuyện trong bối cảnh còn liên quan rồi gợi ý một việc nhỏ gắn với chuyện đó hoặc hỏi một điều cụ thể. Đừng gọi khách là đáng thương, đừng chỉ khuyên uống trà/nước hay nói mình đang nghe."];
        } else {
            foreach ($history as $turn) {
                $messages[] = ['role' => 'user', 'content' => bb_model_text($turn['user'])];
                $messages[] = ['role' => 'assistant', 'content' => $turn['assistant']];
            }
            $messages[] = ['role' => 'user', 'content' => $modelMessage];
        }
        $emotionFormat = ['type' => 'string', 'enum' => ['welcome', 'happy', 'shy', 'listening', 'talking', 'thank_you', 'goodbye', 'confused', 'apology', 'thinking']];
        $format = $intent === 'nonbook_repeat'
            ? ['type' => 'object', 'properties' => ['understood' => ['type' => 'boolean'], 'emotion' => $emotionFormat, 'replies' => ['type' => 'array', 'items' => ['type' => 'string'], 'minItems' => 2, 'maxItems' => 2]], 'required' => ['understood', 'emotion', 'replies']]
            : ['type' => 'object', 'properties' => ['understood' => ['type' => 'boolean'], 'emotion' => $emotionFormat, 'reply' => ['type' => 'string']], 'required' => ['understood', 'emotion', 'reply']];
    }
    $payload = ['model' => $ai['model'] ?? 'qwen3.5:4b', 'messages' => $messages, 'stream' => false, 'think' => false, 'keep_alive' => '30m',
        'format' => $format,
        'options' => ['num_ctx' => 4096, 'num_predict' => $intent === 'social' ? max(320, (int)($ai['num_predict'] ?? 240)) : (int)($ai['num_predict'] ?? 240), 'temperature' => $products ? 0.45 : 0.3]];
    $handle = curl_init((string)($ai['endpoint'] ?? 'http://127.0.0.1:11434/api/chat'));
    curl_setopt_array($handle, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE), CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => min(60, (int)($ai['timeout_seconds'] ?? 45))]);
    $raw = curl_exec($handle);
    $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $error = curl_errno($handle);
    curl_close($handle);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    $decoded = isset($data['message']['content']) && is_string($data['message']['content']) ? json_decode($data['message']['content'], true) : null;
    if ($intent === 'social' && is_string($decoded['reply'] ?? null)) $decoded['replies'] = [$decoded['reply']];
    $hasReply = is_array($decoded['replies'] ?? null) && count(array_filter($decoded['replies'], fn($value) => is_string($value) && trim($value) !== '')) > 0;
    if (!$products && ($decoded['understood'] ?? null) === false) $hasReply = true;
    if ($status !== 200 || !$hasReply) {
        $state['busy_until'] = time() + 20;
        error_log('[Syaoran Ollama] HTTP ' . $status . ' curl=' . $error);
        return null;
    }
    if (!$products && ($decoded['understood'] ?? null) === false) $decoded['replies'] = [BB_CLARIFY_MESSAGE, BB_CLARIFY_MESSAGE];
    if (!$products) {
        $decoded['replies'] = array_map(fn($value) => is_string($value) ? preg_replace('/\b(?:anh|chị|cậu|chủ nhân)\b/iu', 'bạn', $value) : $value, $decoded['replies']);
    }
    $emotion = !$products && in_array($decoded['emotion'] ?? '', $format['properties']['emotion']['enum'], true) ? $decoded['emotion'] : 'talking';
    if (!$products && ($decoded['understood'] ?? null) === false) $emotion = 'confused';
    $replies = array_values(array_unique(array_map(function ($value) use ($products, $intent) {
        $value = preg_replace(['/\b(?:Cậu|cậu)\b/u', '/\b(?:Tớ|tớ|Tôi|tôi|Em|em)\b/u'], ['bạn', 'mình'], $value) ?? '';
        if ($intent === 'social') $value = bb_social_reply_perspective($value);
        return bb_short_reply($value, $products ? 200 : 240);
    }, array_filter($decoded['replies'], 'is_string'))));
    // Các giá trị số/giá phải đi qua nhánh PHP, tránh model đổi đơn vị hoặc tự bịa.
    $replies = array_values(array_filter($replies, function ($value) use ($products, $intent) {
        if (!$products) {
            if ($intent === 'nonbook_repeat') {
                $normalized = bb_normalize_text($value);
                return str_contains(' ' . $normalized . ' ', ' sach ')
                    && preg_match('/\b(?:khong ban|hong ban|khong co|hong co|chi ban|ban sach thoi|cua hang sach)\b/', $normalized);
            }
            return $value !== '' && !preg_match('/\b(?:you|your|asking|about me|I am|I\x27m)\b/i', $value);
        }
        $withoutTitles = str_replace(array_column($products, 'name'), '', $value);
        if (preg_match('/\b(?:anh|chị|ông|bà|chủ nhân|cậu chủ|cô chủ)\b/iu', $withoutTitles)) return false;
        if (preg_match('/(?:sinh viên|nam giới|nữ giới|người hướng nội|người hướng ngoại).{0,18}(?:thích|nên|thường)/iu', $value)) return false;
        if ($products) {
            $source = implode(' ', array_map(fn($p) => $p['name'] . ' ' . ($p['description'] ?? '') . ' ' . ($p['category'] ?? ''), $products));
            $words = array_diff(bb_search_terms($value), ['sach', 'truyen', 'cuon', 'nguoi', 'nhung', 'nay', 'cung', 'minh']);
            $shared = array_filter($words, fn($word) => str_contains(bb_normalize_text($source), $word));
            if (count($shared) < 2) return false;
            if ($intent === 'recommend') {
                $mentionsBook = false;
                foreach (array_slice($products, 0, 1) as $product) {
                    if (str_contains(bb_normalize_text($value), bb_normalize_text($product['name']))) $mentionsBook = true;
                }
                if (!$mentionsBook) return false;
            }
            if (preg_match('/(?:cuộc đời|đường đi) (?:của )?bạn|bạn (?:rẽ|bị|trở thành|vướng)/iu', $value)) return false;
        }
        return $value !== '' && !preg_match('/\d|₫|\bVND\b|nghìn|triệu|đồng tiền/iu', $withoutTitles)
            && ($products || !preg_match('/\b(?:you|your|asking|about me|I am|I\x27m)\b/i', $value))
            && !preg_match('/facts|context|nguồn (khác|ngoài)|tìm (hiểu|kiếm).*khác|internet|wikipedia|https?:|tác giả|còn hàng|hết hàng|giá bán|sakura|hầu gái tên|tôi sẽ|mình sẽ cố|yêu cầu tóm tắt|không thể thêm/iu', $value)
            && (!$products || !preg_match('/mình là|tôi là/iu', $value));
    }));
    if ($intent === 'nonbook_repeat') {
        foreach ($replies as &$reply) {
            if (!preg_match('/\b(?:lai hoi|hoi nua|treu|co tinh|thu minh|hoi hoai|oi kia|ua lai)\b/', bb_normalize_text($reply))) {
                $reply = 'Ơ kìa, bạn đang trêu mình đấy à? ' . $reply;
            }
            if (!preg_match('/\b(?:xem sach|chon sach|mua sach|tim sach|doc sach|cuon sach|thu mot cuon)\b/', bb_normalize_text($reply))) {
                $reply = rtrim(bb_short_reply($reply, 180), '.!? ') . '. Hay mình cùng chọn một cuốn sách nhé?';
            }
            $reply = bb_short_reply($reply, 240);
        }
        unset($reply);
    }
    $fromAI = count($replies) > 0;
    if ($fromAI && $products && $intent === 'content') {
        foreach ($replies as $index => &$reply) {
            if (!preg_match('/^mình\b/iu', $reply)) $reply = ($index === 0 ? 'Mình kể ngắn nhé: ' : 'Để mình nói cách khác nhé: ') . $reply;
        }
        unset($reply);
    }
    if (!$replies) {
        $replies = $intent === 'nonbook_repeat'
            ? ['Lại hỏi món đó à? Mình chỉ bán sách thôi, hông có món ấy đâu. Để mình dẫn bạn qua Cửa hàng sách nha?', 'Bạn trêu mình nữa rồi... BookStory không bán món ấy đâu. Xem sách cùng mình nhé?']
            : bb_grounded_replies($products, $intent);
        if (!$products) $emotion = $intent === 'nonbook_repeat' ? 'shy' : 'confused';
    }
    $aiSources = array_fill(0, count($replies), $fromAI);
    if (count($replies) < 2) { $replies[] = $products ? bb_grounded_replies($products, $intent)[1] : $replies[0]; $aiSources[] = !$products && $fromAI; }
    if (count($state['cache']) >= 16) array_shift($state['cache']);
    $state['cache'][$signature] = ['replies' => array_slice($replies, 0, 2), 'next' => 1, 'expires' => time() + 180, 'ai' => $aiSources, 'emotion' => $emotion];
    return ['answer' => $replies[0], 'source' => $fromAI ? 'model' : 'catalog', 'emotion' => $emotion];
}

function bb_grounded_replies(array $products, string $intent): array
{
    if (!$products) return [BB_CLARIFY_MESSAGE, BB_CLARIFY_MESSAGE];
    $description = bb_short_reply((string)($products[0]['description'] ?? ''), 145);
    if ($intent === 'content' && $description !== '') return ['Mình đọc được trong mô tả: ' . $description, 'Để mình kể ngắn lại nhé: ' . $description];
    $title = '“' . bb_short_reply((string)$products[0]['name'], 90) . '”';
    return ['Mình tìm được ' . $title . ' trong danh mục rồi. Bạn xem thẻ sách nhé, có hợp gu không?', 'Để mình gợi ý nhẹ nhé: ' . $title . '. Nếu cuốn này làm bạn tò mò, mình sẽ cùng bạn xem mô tả.'];
}
