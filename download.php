<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$code = clean_code($_GET['code'] ?? '');
$file = basename((string) ($_GET['f'] ?? ''));

if ($code === '' || $file === '') {
    http_response_code(400);
    die('Некорректный запрос.');
}

$bundle = find_bundle($pdo, $code);
if (!$bundle) {
    http_response_code(404);
    die('Пакет не найден.');
}

if ((int) $bundle['expires_at'] < time()) {
    http_response_code(410);
    die('Срок хранения истёк.');
}

$stmt = $pdo->prepare('SELECT * FROM files WHERE bundle_id = ? AND stored_name = ?');
$stmt->execute([(int) $bundle['id'], $file]);
$item = $stmt->fetch();

if (!$item) {
    http_response_code(404);
    die('Файл не найден.');
}

$path = $CONFIG['storage_dir'] . '/' . $code . '/' . $item['stored_name'];
if (!is_file($path)) {
    http_response_code(404);
    die('Файл отсутствует.');
}

$downloadName = str_replace(["\r", "\n", '"'], '', (string) $item['orig_name']);

header('X-Content-Type-Options: nosniff');
header('Content-Type: ' . ($item['mime'] ?: 'application/octet-stream'));
header('Content-Length: ' . filesize($path));
header(
    'Content-Disposition: attachment; filename="' . addcslashes($downloadName, "\\\"") . '"; ' .
    "filename*=UTF-8''" . rawurlencode($downloadName)
);

readfile($path);
