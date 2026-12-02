<?php
declare(strict_types=1);

/** Chuyển tiếng Việt về dạng không dấu mà không cần phần mở rộng intl. */
function bb_fold_text(string $text): string
{
    return preg_replace(
        ['/[àáạảãâầấậẩẫăằắặẳẵ]/u', '/[èéẹẻẽêềếệểễ]/u', '/[ìíịỉĩ]/u',
         '/[òóọỏõôồốộổỗơờớợởỡ]/u', '/[ùúụủũưừứựửữ]/u', '/[ỳýỵỷỹ]/u', '/đ/u'],
        ['a', 'e', 'i', 'o', 'u', 'y', 'd'],
        mb_strtolower($text)
    ) ?? '';
}

function bb_normalize_text(string $text): string
{
    return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', bb_fold_text($text)) ?? '');
}

/** Dùng chung khi đọc ngân sách và tách từ khóa để giá tiền không bị hiểu thành chủ đề. */
function bb_budget_pattern(): string
{
    return '/(?:\b(?:duoi|toi da|khong qua|khong vuot qua)|<=?)\s*([0-9]+(?:[.,][0-9]+)*)\s*(trieu|tr|k|nghin|ngan)?(?:\s*(?:dong|vnd|₫))?/u';
}

function bb_parse_budget(string $query): ?float
{
    if (!preg_match(bb_budget_pattern(), bb_fold_text($query), $matches)) return null;
    $number = $matches[1];
    $unit = $matches[2] ?? '';
    if ($unit !== '') {
        $value = (float)str_replace(',', '.', $number);
        $value *= in_array($unit, ['trieu', 'tr'], true) ? 1000000 : 1000;
    } else {
        $value = (float)str_replace(['.', ','], '', $number);
        // Cách viết tắt thường gặp: "dưới 200" nghĩa là 200.000 đồng.
        if ($value > 0 && $value < 1000) $value *= 1000;
    }
    return $value;
}

function bb_search_terms(string $query): array
{
    global $config;
    $text = preg_replace(bb_budget_pattern(), ' ', bb_fold_text($query)) ?? '';
    $text = preg_replace('/\b(?:recommend(?:ation|ations)?|suggest(?:ion|ions)?|books|please)\b|\b(?:sach|cuon|quyen|truyen) khac\b/u', ' ', $text) ?? $text;
    $text = ' ' . bb_normalize_text($text) . ' ';
    foreach ($config['search']['ignore_phrases'] ?? [] as $phrase) {
        $text = str_replace(' ' . bb_normalize_text($phrase) . ' ', ' ', $text);
    }
    $stopWords = array_map('bb_normalize_text', $config['search']['stop_words'] ?? []);
    $terms = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $terms = array_filter($terms, fn($term) => mb_strlen($term) >= 2 && !in_array($term, $stopWords, true));
    return array_slice(array_values(array_unique($terms)), 0, 12);
}

/** Ưu tiên mỗi bộ một cuốn, giữ thứ tự xếp hạng; chỉ lặp bộ khi thiếu lựa chọn. */
function bb_diverse_products(array $rows, int $limit, bool $rotate = false): array
{
    $limit = max(1, min(10, $limit));
    $seriesKey = static fn($row) => preg_replace('/\s+(?:tap|quyen|vol(?:ume)?)\s*\d+.*$/u', '', bb_normalize_text((string)$row['name']));
    $seen = $rotate ? ($_SESSION['bookbot_recommended'] ?? []) : [];
    if ($seen) {
        // Sách chưa giới thiệu lên trước; hết lựa chọn thì quay vòng sách cũ nhất.
        $positions = array_flip(array_keys($seen));
        $seriesPositions = [];
        foreach ($rows as $row) {
            if (isset($positions[(int)$row['id']])) {
                $key = $seriesKey($row);
                $seriesPositions[$key] = max($seriesPositions[$key] ?? -1, $positions[(int)$row['id']]);
            }
        }
        $indexed = [];
        foreach ($rows as $index => $row) $indexed[] = ['row' => $row, 'index' => $index];
        usort($indexed, fn($a, $b) => (($seriesPositions[$seriesKey($a['row'])] ?? -1) <=> ($seriesPositions[$seriesKey($b['row'])] ?? -1))
            ?: (($positions[(int)$a['row']['id']] ?? -1) <=> ($positions[(int)$b['row']['id']] ?? -1)) ?: ($a['index'] <=> $b['index']));
        $rows = array_column($indexed, 'row');
    }
    $selected = [];
    $deferred = [];
    $series = [];
    foreach ($rows as $row) {
        // Bản ghi thử chỉ có tên và mô tả là số không đủ dữ kiện để tư vấn.
        if (preg_match('/^\d+$/u', trim((string)$row['name']))
            && preg_match('/^\d+$/u', trim((string)($row['description'] ?? '')))) continue;
        $key = $seriesKey($row);
        if (isset($series[$key])) {
            $deferred[] = $row;
            continue;
        }
        $series[$key] = true;
        $selected[] = $row;
        if (count($selected) >= $limit) break;
    }
    $selected = array_slice(array_merge($selected, $deferred), 0, $limit);
    if ($rotate) {
        foreach ($selected as $row) {
            unset($seen[(int)$row['id']]);
            $seen[(int)$row['id']] = true;
        }
        $_SESSION['bookbot_recommended'] = array_slice($seen, -300, null, true);
    }
    return $selected;
}

/** Phải khớp mọi từ khóa và ngân sách; không bù kết quả bằng sách không liên quan. */
function bb_search_products(string $query, int $limit = 5, ?float $maxPrice = null, bool $includeUnavailable = false, bool $rotate = false): array
{
    $terms = bb_search_terms($query);
    if (!$terms && $maxPrice === null && !$rotate) return [];
    $limit = max(1, min(10, $limit));
    $browse = !$terms;

    $name = bb_col('name', 'p');
    $id = bb_col('id', 'p');
    if ($name === null || $id === null) throw new RuntimeException('Cần cấu hình cột id và name của products.');
    $fields = array_filter([$name, bb_col('description', 'p'), bb_col('category', 'p')]);
    $where = [];
    $ranking = [];
    $params = [];
    $category = bb_col('category', 'p');
    if ($category !== null) {
        foreach (bb_product_categories() as $knownCategory) {
            if (bb_normalize_text($query) === bb_normalize_text($knownCategory)) {
                $browse = true;
                $where[] = $category . ' = :exact_category';
                $params[':exact_category'] = $knownCategory;
                break;
            }
        }
    }
    foreach ($terms as $i => $term) {
        $matches = [];
        $pattern = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        foreach ($fields as $j => $field) {
            $key = ':term_' . $i . '_' . $j;
            $matches[] = $field . " LIKE " . $key . " ESCAPE '!'";
            $params[$key] = $pattern;
        }
        $where[] = '(' . implode(' OR ', $matches) . ')';
        $ranking[] = 'CASE WHEN ' . $name . ' LIKE :rank_' . $i . " ESCAPE '!' THEN 1 ELSE 0 END";
        $params[':rank_' . $i] = $pattern;
    }
    if ($maxPrice !== null) {
        $price = bb_col('price', 'p');
        if ($price === null) return [];
        $where[] = $price . ' <= :max_price';
        $params[':max_price'] = $maxPrice;
    }
    $stock = bb_col('stock', 'p');
    if ($stock !== null && !$includeUnavailable) $where[] = '(' . $stock . ' > 0 OR ' . $stock . ' IS NULL)';

    $sql = 'SELECT ' . bb_product_select('p') . ', ' . ($ranking ? implode(' + ', $ranking) : '0') . ' AS _score'
        . ' FROM ' . bb_table('product_table') . ' p WHERE ' . ($where ? implode(' AND ', $where) : '1=1')
        . ' ORDER BY _score DESC, ' . $id . ' DESC LIMIT ' . ($browse || $rotate ? 300 : $limit);
    $statement = bb_db()->prepare($sql);
    $statement->execute($params);
    $rows = $statement->fetchAll();
    return $browse || $rotate ? bb_diverse_products($rows, $limit, $rotate) : $rows;
}

function bb_product_categories(int $limit = 12): array
{
    $category = bb_col('category');
    if ($category === null) return [];

    $limit = max(1, min(30, $limit));
    $sql = 'SELECT DISTINCT ' . $category . ' AS category FROM ' . bb_table('product_table')
        . ' WHERE ' . $category . ' IS NOT NULL AND TRIM(' . $category . ") <> ''"
        . ' ORDER BY ' . $category . ' LIMIT ' . $limit;
    $rows = bb_db()->query($sql)->fetchAll();
    return array_map(fn($row) => (string)$row['category'], $rows);
}
