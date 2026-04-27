<?php
declare(strict_types=1);

$CONFIG = [
    'base_url' => rtrim(
        (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') .
        ($_SERVER['HTTP_HOST'] ?? 'localhost') .
        dirname($_SERVER['SCRIPT_NAME'] ?? ''),
        '/.'
    ),
    'storage_dir' => __DIR__ . '/storage',
    'db_path' => __DIR__ . '/data.sqlite',
    'expire_hours' => 72,
    'max_file_size' => null,
    'max_total' => null,
    'allowed_ext' => null,
];

function json_error(string $msg, int $code = 400): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function human_size(int $bytes): string
{
    $units = ['B', 'KiB', 'MiB', 'GiB'];
    $size = (float) $bytes;
    $unit = 0;

    while ($size >= 1024 && $unit < count($units) - 1) {
        $size /= 1024;
        $unit++;
    }

    return rtrim(rtrim(number_format($size, 2, '.', ' '), '0'), '.') . ' ' . $units[$unit];
}

function remove_dir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($iterator as $entry) {
        $entry->isDir() ? @rmdir($entry->getPathname()) : @unlink($entry->getPathname());
    }

    @rmdir($dir);
}

function ini_bytes(string $value): int
{
    $value = trim($value);
    if ($value === '') {
        return 0;
    }

    $unit = strtolower($value[strlen($value) - 1]);
    $bytes = (int) $value;

    return match ($unit) {
        'g' => $bytes * 1024 * 1024 * 1024,
        'm' => $bytes * 1024 * 1024,
        'k' => $bytes * 1024,
        default => $bytes,
    };
}

function upload_error_message(int $error, string $name): string
{
    return match ($error) {
        UPLOAD_ERR_INI_SIZE => "Файл {$name} больше лимита PHP upload_max_filesize (" . ini_get('upload_max_filesize') . ').',
        UPLOAD_ERR_FORM_SIZE => "Файл {$name} больше лимита формы.",
        UPLOAD_ERR_PARTIAL => "Файл {$name} загрузился не полностью.",
        UPLOAD_ERR_NO_FILE => "Файл {$name} не был передан.",
        UPLOAD_ERR_NO_TMP_DIR => 'На сервере нет временного каталога для загрузок.',
        UPLOAD_ERR_CANT_WRITE => 'Сервер не смог записать файл на диск.',
        UPLOAD_ERR_EXTENSION => 'PHP-расширение остановило загрузку файла.',
        default => "Ошибка загрузки файла {$name} (код {$error}).",
    };
}

function detect_mime(string $path): string
{
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = finfo_file($finfo, $path);
            finfo_close($finfo);

            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }
    }

    if (function_exists('mime_content_type')) {
        $mime = mime_content_type($path);
        if (is_string($mime) && $mime !== '') {
            return $mime;
        }
    }

    return 'application/octet-stream';
}
