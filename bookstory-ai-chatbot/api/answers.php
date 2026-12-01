<?php
declare(strict_types=1);

function bb_faq_context(string $message): array
{
    global $config;
    $text = ' ' . bb_normalize_text($message) . ' ';
    $labels = ['shipping' => 'Giao hàng', 'payment' => 'Thanh toán', 'return' => 'Đổi trả', 'contact' => 'Liên hệ'];
    $answers = [];
    foreach ($config['faq_keywords'] ?? [] as $key => $keywords) {
        foreach ($keywords as $keyword) {
            if (str_contains($text, ' ' . bb_normalize_text($keyword) . ' ')) {
                $answer = trim((string)($config['store_faq'][$key] ?? ''));
                if ($answer !== '') $answers[$labels[$key] ?? $key] = $answer;
                break;
            }
        }
    }
    return $answers;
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

function bb_is_book_content_question(string $message): bool
{
    return bb_matches_configured_keyword($message, 'book_content_keywords');
}

function bb_is_book_genre_question(string $message): bool
{
    return bb_matches_configured_keyword($message, 'book_genre_keywords');
}

require_once __DIR__ . '/conversation.php';
