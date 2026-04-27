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
    'max_file_size' => 1024 * 1024 * 512,
    'max_total' => 1024 * 1024 * 1024,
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
