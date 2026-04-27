<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

$pdo = new PDO('sqlite:' . $CONFIG['db_path']);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA journal_mode=WAL');
$pdo->exec('PRAGMA foreign_keys=ON');

$pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS bundles (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  code TEXT UNIQUE NOT NULL,
  created_at INTEGER NOT NULL,
  expires_at INTEGER NOT NULL
);
SQL);

$pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS files (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  bundle_id INTEGER NOT NULL REFERENCES bundles(id) ON DELETE CASCADE,
  orig_name TEXT NOT NULL,
  stored_name TEXT NOT NULL,
  mime TEXT,
  size INTEGER NOT NULL
);
SQL);

function gen_code(int $len = 8): string
{
    $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $code = '';

    for ($i = 0; $i < $len; $i++) {
        $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }

    return $code;
}

function find_bundle(PDO $pdo, string $code): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM bundles WHERE code = ?');
    $stmt->execute([$code]);
    $bundle = $stmt->fetch();

    return $bundle ?: null;
}

function clean_code(string $code): string
{
    return preg_replace('~[^A-Za-z0-9]~', '', $code) ?? '';
}
