<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$code = clean_code($_GET['code'] ?? '');
if ($code === '') {
    http_response_code(400);
    die('Код не указан.');
}

if (!class_exists('ZipArchive')) {
    http_response_code(500);
    die('Расширение ZipArchive не установлено на сервере.');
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

$stmt = $pdo->prepare('SELECT * FROM files WHERE bundle_id = ? ORDER BY id');
$stmt->execute([(int) $bundle['id']]);
$files = $stmt->fetchAll();

$tmpZip = tempnam(sys_get_temp_dir(), 'mini-drop-');
if ($tmpZip === false) {
    http_response_code(500);
    die('Не удалось создать временный ZIP-файл.');
}

$zip = new ZipArchive();
if ($zip->open($tmpZip, ZipArchive::OVERWRITE) !== true) {
    @unlink($tmpZip);
    http_response_code(500);
    die('Не удалось открыть ZIP-файл.');
}

foreach ($files as $file) {
    $path = $CONFIG['storage_dir'] . '/' . $code . '/' . $file['stored_name'];
    if (is_file($path)) {
        $zip->addFile($path, basename((string) $file['orig_name']));
    }
}

$zip->close();

$zipName = 'mini-drop-' . $code . '.zip';
header('X-Content-Type-Options: nosniff');
header('Content-Type: application/zip');
header('Content-Length: ' . filesize($tmpZip));
header('Content-Disposition: attachment; filename="' . $zipName . '"');
readfile($tmpZip);
@unlink($tmpZip);
