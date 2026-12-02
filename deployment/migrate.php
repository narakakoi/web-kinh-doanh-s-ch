<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/config/config.php';
$requiredTables = ['users', 'products', 'cart', 'wishlist', 'orders', 'coupons', 'message'];
$missingTables = [];
foreach ($requiredTables as $table) {
    $escapedTable = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$escapedTable}'");
    if ($result->num_rows === 0) {
        $missingTables[] = $table;
    }
}
if ($missingTables !== []) {
    fwrite(STDERR, 'Missing required database tables: ' . implode(', ', $missingTables) . "\n");
    exit(1);
}
echo "Database schema verified.\n";

// Stop before changing any table if existing rows would violate a new relationship.
$relationships = [
    ['cart', 'user_id', 'users', 'id', false],
    ['cart', 'pid', 'products', 'id', false],
    ['wishlist', 'user_id', 'users', 'id', false],
    ['wishlist', 'pid', 'products', 'id', false],
    ['orders', 'user_id', 'users', 'id', false],
    ['message', 'user_id', 'users', 'id', true],
];
$chatbotTables = ['ai_book_interactions', 'ai_book_chat_messages'];
$installedChatbot = [];
foreach ($chatbotTables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '{$table}'");
    $installedChatbot[$table] = $result->num_rows > 0;
}
if ($installedChatbot['ai_book_interactions']) {
    $relationships[] = ['ai_book_interactions', 'user_id', 'users', 'id', true];
    $relationships[] = ['ai_book_interactions', 'product_id', 'products', 'id', false];
}
if ($installedChatbot['ai_book_chat_messages']) {
    $relationships[] = ['ai_book_chat_messages', 'user_id', 'users', 'id', true];
}
foreach ($relationships as [$child, $column, $parent, $parentColumn, $nullable]) {
    $condition = $nullable ? "c.`{$column}` IS NOT NULL AND " : '';
    $result = $conn->query("SELECT COUNT(*) FROM `{$child}` c LEFT JOIN `{$parent}` p ON p.`{$parentColumn}` = c.`{$column}` WHERE {$condition}p.`{$parentColumn}` IS NULL");
    $orphans = (int) $result->fetch_row()[0];
    if ($orphans > 0) {
        fwrite(STDERR, "Cannot add foreign keys: {$child}.{$column} has {$orphans} orphaned rows.\n");
        exit(1);
    }
}

// Khách chưa đăng nhập vẫn có thể gửi liên hệ: user_id của họ là NULL.
$messageUserColumn = $conn->query("SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'message' AND COLUMN_NAME = 'user_id'")->fetch_assoc();
if (($messageUserColumn['IS_NULLABLE'] ?? '') === 'NO') {
    $conn->query('ALTER TABLE `message` MODIFY `user_id` INT UNSIGNED NULL');
    echo "Enabled guest contact messages.\n";
}

// Older BookBot installs used BIGINT for IDs that reference INT UNSIGNED keys.
foreach ([['ai_book_interactions', 'user_id', 'NULL'], ['ai_book_interactions', 'product_id', 'NOT NULL'], ['ai_book_chat_messages', 'user_id', 'NULL']] as [$table, $column, $nullability]) {
    if (!$installedChatbot[$table]) continue;
    $result = $conn->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$table}' AND COLUMN_NAME = '{$column}'");
    $type = strtolower((string) ($result->fetch_assoc()['COLUMN_TYPE'] ?? ''));
    if ($type !== 'int(10) unsigned' && $type !== 'int unsigned') {
        $conn->query("ALTER TABLE `{$table}` MODIFY `{$column}` INT UNSIGNED {$nullability}");
    }
}

$constraints = [
    ['cart', 'user_id', 'users', 'fk_cart_user', 'CASCADE'],
    ['cart', 'pid', 'products', 'fk_cart_product', 'CASCADE'],
    ['wishlist', 'user_id', 'users', 'fk_wishlist_user', 'CASCADE'],
    ['wishlist', 'pid', 'products', 'fk_wishlist_product', 'CASCADE'],
    ['orders', 'user_id', 'users', 'fk_orders_user', 'RESTRICT'],
    ['message', 'user_id', 'users', 'fk_message_user', 'CASCADE'],
];
if ($installedChatbot['ai_book_interactions']) {
    $constraints[] = ['ai_book_interactions', 'user_id', 'users', 'fk_ai_interactions_user', 'SET NULL'];
    $constraints[] = ['ai_book_interactions', 'product_id', 'products', 'fk_ai_interactions_product', 'CASCADE'];
}
if ($installedChatbot['ai_book_chat_messages']) {
    $constraints[] = ['ai_book_chat_messages', 'user_id', 'users', 'fk_ai_chat_user', 'SET NULL'];
}
foreach ($constraints as [$table, $column, $parent, $name, $onDelete]) {
    $result = $conn->query("SELECT 1 FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$table}' AND COLUMN_NAME = '{$column}' AND REFERENCED_TABLE_NAME = '{$parent}' LIMIT 1");
    if ($result->num_rows > 0) continue;
    $parentColumn = 'id';
    $conn->query("ALTER TABLE `{$table}` ADD CONSTRAINT `{$name}` FOREIGN KEY (`{$column}`) REFERENCES `{$parent}` (`{$parentColumn}`) ON DELETE {$onDelete}");
    echo "Added {$name}.\n";
}
echo "Foreign keys verified.\n";
