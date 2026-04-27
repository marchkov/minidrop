<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$stmt = $pdo->prepare('SELECT code FROM bundles WHERE expires_at < ?');
$stmt->execute([time()]);
$codes = $stmt->fetchAll(PDO::FETCH_COLUMN);

foreach ($codes as $code) {
    remove_dir($CONFIG['storage_dir'] . '/' . $code);
    $pdo->prepare('DELETE FROM bundles WHERE code = ?')->execute([$code]);
}

header('Content-Type: text/plain; charset=utf-8');
echo 'Удалено пакетов: ' . count($codes) . PHP_EOL;
