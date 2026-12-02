<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$file = $root . '/database/catalog_release_20261202.json';
$catalog = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
$images = [];
foreach ($catalog as $book) {
    foreach (['name', 'category', 'details', 'price', 'image'] as $field) {
        if (!isset($book[$field]) || !is_string($book[$field]) || $book[$field] === '') throw new RuntimeException('Invalid catalog field: ' . $field);
    }
    if (!is_numeric($book['price']) || (float)$book['price'] <= 0) throw new RuntimeException('Invalid catalog price');
    if (basename($book['image']) !== $book['image'] || isset($images[$book['image']])) throw new RuntimeException('Duplicate or invalid cover');
    if (!is_file($root . '/uploaded_img/' . $book['image'])) throw new RuntimeException('Missing cover: ' . $book['image']);
    $images[$book['image']] = true;
}
if (in_array('--check', $argv, true)) { echo count($catalog) . " catalog records verified.\n"; exit; }
$dataDirectory = rtrim((string)getenv('DATA_DIR'), '/');
if ($dataDirectory === '') throw new RuntimeException('DATA_DIR must be set for production migration');
$version = hash_file('sha256', $file);
$marker = $dataDirectory . '/.catalog-' . $version . '.done';
if (is_file($marker)) { echo "Catalog release already applied.\n"; exit; }
require $root . '/config/config.php';

// Backup every existing table before changing production data. Keep it on /data,
// outside the web root. No account/order data is imported from the local machine.
$backupDirectory = $dataDirectory . '/backups';
if (!is_dir($backupDirectory) && !mkdir($backupDirectory, 0700, true)) throw new RuntimeException('Cannot create backup directory');
$backupPath = $backupDirectory . '/before-catalog-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.sql.gz';
$backup = gzopen($backupPath, 'wb9');
if ($backup === false) throw new RuntimeException('Cannot create database backup');
chmod($backupPath, 0600);
$write = static function (string $text) use ($backup): void {
    if (gzwrite($backup, $text) !== strlen($text)) throw new RuntimeException('Database backup write failed');
};
$conn->begin_transaction(MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);
try {
    $write("-- BookStory: complete database backup before catalog release\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET sql_mode='NO_AUTO_VALUE_ON_ZERO';\n");
    $tables = $conn->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetch_all(MYSQLI_NUM);
    $tableCount = $rowCount = 0;
    foreach ($tables as [$table]) {
        $identifier = '`' . str_replace('`', '``', $table) . '`';
        $definition = $conn->query('SHOW CREATE TABLE ' . $identifier)->fetch_row()[1];
        $write("\nDROP TABLE IF EXISTS {$identifier};\n{$definition};\n");
        $rows = $conn->query('SELECT * FROM ' . $identifier, MYSQLI_USE_RESULT);
        $columns = array_map(fn($field) => '`' . str_replace('`', '``', $field->name) . '`', $rows->fetch_fields());
        while ($row = $rows->fetch_row()) {
            $values = array_map(fn($value) => $value === null ? 'NULL' : "'" . $conn->real_escape_string((string)$value) . "'", $row);
            $write('INSERT INTO ' . $identifier . ' (' . implode(',', $columns) . ') VALUES (' . implode(',', $values) . ");\n");
            $rowCount++;
        }
        $rows->free();
        $tableCount++;
    }
    $write("SET FOREIGN_KEY_CHECKS=1;\n");
    $conn->commit();
    if (!gzclose($backup)) throw new RuntimeException('Cannot finalize backup');
    echo "Database backup complete: {$tableCount} tables, {$rowCount} rows; file: {$backupPath}\n";
} catch (Throwable $error) {
    $conn->rollback();
    if (is_resource($backup)) gzclose($backup);
    throw $error;
}

$conn->begin_transaction();
try {
    $lookup = $conn->prepare('SELECT id FROM products WHERE image = ? OR name = ?');
    $update = $conn->prepare('UPDATE products SET name=?, category=?, details=?, price=?, image=? WHERE id=?');
    $insert = $conn->prepare('INSERT INTO products (name,category,details,price,image) VALUES (?,?,?,?,?)');
    $updated = $added = 0;
    foreach ($catalog as $book) {
        ['name'=>$name, 'category'=>$category, 'details'=>$details, 'price'=>$price, 'image'=>$image] = $book;
        $lookup->bind_param('ss', $image, $name);
        $lookup->execute();
        $matches = $lookup->get_result()->fetch_all(MYSQLI_ASSOC);
        if (count($matches) > 1) throw new RuntimeException('Ambiguous catalog match for ' . $image);
        if ($matches) {
            $id = (int)$matches[0]['id'];
            $update->bind_param('sssssi', $name, $category, $details, $price, $image, $id);
            $update->execute();
            $updated++;
        } else {
            $insert->bind_param('sssss', $name, $category, $details, $price, $image);
            $insert->execute();
            $added++;
        }
    }
    $conn->commit();
} catch (Throwable $error) { $conn->rollback(); throw $error; }
echo "Catalog release applied: {$updated} updated, {$added} added; existing IDs and other records preserved.\n";

// BookBot may not have been installed in the previous release.
$schema = file_get_contents($root . '/bookstory-ai-chatbot/database/install.sql');
if (!$conn->multi_query($schema)) throw new RuntimeException('Cannot install BookBot tables');
do { if ($result = $conn->store_result()) $result->free(); } while ($conn->more_results() && $conn->next_result());
echo "BookBot tables verified.\n";
if (file_put_contents($marker, gmdate(DATE_ATOM)) === false) throw new RuntimeException('Cannot mark catalog release');
