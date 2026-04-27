<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Метод не поддерживается.', 405);
}

if (empty($_FILES['files']) || !is_array($_FILES['files']['name'])) {
    $postLimit = ini_get('post_max_size');
    $postLimitBytes = ini_bytes((string) $postLimit);

    if ($postLimitBytes > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $postLimitBytes) {
        json_error("Размер запроса больше лимита PHP post_max_size ({$postLimit}).");
    }

    json_error('Файлы не переданы.');
}

$count = count($_FILES['files']['name']);
if ($count === 0) {
    json_error('Файлы не переданы.');
}

$total = 0;
foreach ($_FILES['files']['size'] as $size) {
    $total += (int) $size;
}

if (is_int($CONFIG['max_total']) && $total > $CONFIG['max_total']) {
    json_error('Превышен общий лимит пакета.');
}

if (!is_dir($CONFIG['storage_dir']) && !mkdir($CONFIG['storage_dir'], 0775, true) && !is_dir($CONFIG['storage_dir'])) {
    json_error('Не удалось создать каталог хранения.', 500);
}

$expires = time() + ((int) $CONFIG['expire_hours'] * 3600);
$code = '';
$bundleId = 0;

for ($i = 0; $i < 8; $i++) {
    $code = gen_code();

    try {
        $stmt = $pdo->prepare('INSERT INTO bundles(code, created_at, expires_at) VALUES (?, ?, ?)');
        $stmt->execute([$code, time(), $expires]);
        $bundleId = (int) $pdo->lastInsertId();
        break;
    } catch (PDOException $e) {
        if ($i === 7) {
            json_error('Не удалось создать пакет.', 500);
        }
    }
}

$dir = $CONFIG['storage_dir'] . '/' . $code;
if (!mkdir($dir, 0775, true) && !is_dir($dir)) {
    $pdo->prepare('DELETE FROM bundles WHERE id = ?')->execute([$bundleId]);
    json_error('Не удалось создать каталог пакета.', 500);
}

$allowed = $CONFIG['allowed_ext'];

try {
    $pdo->beginTransaction();

    for ($i = 0; $i < $count; $i++) {
        $name = (string) $_FILES['files']['name'][$i];
        $tmp = (string) $_FILES['files']['tmp_name'][$i];
        $size = (int) $_FILES['files']['size'][$i];
        $error = (int) $_FILES['files']['error'][$i];

        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException(upload_error_message($error, $name));
        }

        if ($size <= 0) {
            throw new RuntimeException("Файл {$name} пустой.");
        }

        if (is_int($CONFIG['max_file_size']) && $size > $CONFIG['max_file_size']) {
            throw new RuntimeException("Файл {$name} превышает лимит.");
        }

        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (is_array($allowed) && $allowed !== [] && !in_array($ext, $allowed, true)) {
            throw new RuntimeException("Расширение .{$ext} запрещено.");
        }

        $stored = bin2hex(random_bytes(16)) . ($ext !== '' ? ".{$ext}" : '');
        $dest = $dir . '/' . $stored;

        if (!is_uploaded_file($tmp) || !move_uploaded_file($tmp, $dest)) {
            throw new RuntimeException("Не удалось сохранить файл {$name}.");
        }

        $mime = detect_mime($dest);

        $stmt = $pdo->prepare('INSERT INTO files(bundle_id, orig_name, stored_name, mime, size) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$bundleId, $name, $stored, $mime, $size]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    remove_dir($dir);
    $pdo->prepare('DELETE FROM bundles WHERE id = ?')->execute([$bundleId]);
    json_error($e->getMessage(), 400);
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'ok' => true,
    'code' => $code,
    'link' => $CONFIG['base_url'] . '/view.php?code=' . urlencode($code),
    'expires_at' => $expires,
], JSON_UNESCAPED_UNICODE);
