<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$code = clean_code($_GET['code'] ?? '');
if ($code === '') {
    http_response_code(400);
    die('Код не указан.');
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
$totalSize = array_sum(array_map(static fn(array $file): int => (int) $file['size'], $files));
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Пакет <?= h($code) ?> - Mini-Drop</title>
  <script>
    (() => {
      const saved = localStorage.getItem('miniDropTheme');
      const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
      document.documentElement.dataset.theme = saved || (prefersDark ? 'dark' : 'light');
    })();
  </script>
  <style>
    :root {
      color-scheme: light;
      --bg: #f5f7fb;
      --panel: #ffffff;
      --panel-soft: rgba(255, 255, 255, .72);
      --text: #17202a;
      --muted: #5c6978;
      --line: #dbe2ea;
      --accent: #0f8b8d;
      --accent-dark: #0b686a;
      --button-text: #ffffff;
      --shadow: 0 18px 45px rgba(27, 39, 51, .08);
    }
    :root[data-theme="dark"] {
      color-scheme: dark;
      --bg: #10151b;
      --panel: #18212b;
      --panel-soft: rgba(24, 33, 43, .76);
      --text: #edf3f8;
      --muted: #aab7c4;
      --line: #2b3a48;
      --accent: #32b8b6;
      --accent-dark: #7ed8d5;
      --button-text: #062224;
      --shadow: 0 18px 45px rgba(0, 0, 0, .24);
    }
    * { box-sizing: border-box; }
    body { margin:0; min-height:100vh; font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif; color:var(--text); background:var(--bg); }
    .wrap { width:min(860px, calc(100% - 32px)); margin:0 auto; padding:36px 0; }
    .topbar { display:flex; justify-content:flex-end; margin-bottom:18px; }
    .top { display:flex; justify-content:space-between; align-items:center; gap:20px; margin-bottom:20px; }
    h1 { margin:0 0 6px; font-size:clamp(1.8rem, 3.5vw, 2.8rem); letter-spacing:0; }
    p { margin:0; color:var(--muted); }
    .btn { display:inline-flex; align-items:center; justify-content:center; min-height:40px; padding:0 14px; border:1px solid var(--accent); border-radius:6px; background:var(--accent); color:var(--button-text); font-weight:700; text-decoration:none; white-space:nowrap; cursor:pointer; }
    .btn.secondary { background:var(--panel); color:var(--accent-dark); border-color:var(--line); }
    .theme-toggle { width:44px; min-width:44px; padding:0; border-radius:999px; }
    .theme-icon { position:relative; width:18px; height:18px; display:none; }
    .theme-icon-sun { border-radius:50%; border:2px solid currentColor; }
    .theme-icon-sun::before { content:""; position:absolute; inset:-8px; background:linear-gradient(currentColor,currentColor) center top / 2px 5px no-repeat, linear-gradient(currentColor,currentColor) center bottom / 2px 5px no-repeat, linear-gradient(90deg,currentColor,currentColor) left center / 5px 2px no-repeat, linear-gradient(90deg,currentColor,currentColor) right center / 5px 2px no-repeat, linear-gradient(45deg,transparent 44%,currentColor 45% 55%,transparent 56%) left 4px top 4px / 6px 6px no-repeat, linear-gradient(-45deg,transparent 44%,currentColor 45% 55%,transparent 56%) right 4px top 4px / 6px 6px no-repeat, linear-gradient(-45deg,transparent 44%,currentColor 45% 55%,transparent 56%) left 4px bottom 4px / 6px 6px no-repeat, linear-gradient(45deg,transparent 44%,currentColor 45% 55%,transparent 56%) right 4px bottom 4px / 6px 6px no-repeat; }
    .theme-icon-moon { border-radius:50%; background:currentColor; }
    .theme-icon-moon::before { content:""; position:absolute; width:15px; height:15px; top:-2px; right:-3px; border-radius:50%; background:var(--panel); }
    :root[data-theme="light"] .theme-icon-moon, :root[data-theme="dark"] .theme-icon-sun { display:block; }
    .panel { background:var(--panel); border:1px solid var(--line); border-radius:8px; overflow:hidden; box-shadow:var(--shadow); }
    .item { display:flex; justify-content:space-between; align-items:center; gap:16px; padding:15px 16px; border-bottom:1px solid var(--line); }
    .item:last-child { border-bottom:0; }
    .name { font-weight:700; overflow-wrap:anywhere; }
    .meta { color:var(--muted); font-size:.92rem; margin-top:3px; }
    .toolbar { display:flex; gap:10px; flex-wrap:wrap; }
    @media (max-width:700px) {
      .topbar { justify-content:flex-start; }
      .top, .item { display:grid; }
      .toolbar { width:100%; }
      .btn { width:100%; }
      .theme-toggle { width:44px; }
    }
  </style>
</head>
<body>
<main class="wrap">
  <div class="topbar">
    <button id="themeToggle" class="btn secondary theme-toggle" type="button">
      <span class="theme-icon theme-icon-sun" aria-hidden="true"></span>
      <span class="theme-icon theme-icon-moon" aria-hidden="true"></span>
    </button>
  </div>

  <div class="top">
    <div>
      <h1>Пакет <?= h($code) ?></h1>
      <p><?= count($files) ?> файл(ов), <?= h(human_size((int) $totalSize)) ?>. Доступно до <?= h(date('Y-m-d H:i', (int) $bundle['expires_at'])) ?>.</p>
    </div>
    <div class="toolbar">
      <a class="btn secondary" href="index.php">Новая загрузка</a>
      <a class="btn" href="zip.php?code=<?= urlencode($code) ?>">Скачать ZIP</a>
    </div>
  </div>

  <section class="panel">
    <?php foreach ($files as $file): ?>
      <div class="item">
        <div>
          <div class="name"><?= h($file['orig_name']) ?></div>
          <div class="meta"><?= h($file['mime']) ?> · <?= h(human_size((int) $file['size'])) ?></div>
        </div>
        <a class="btn secondary" href="download.php?code=<?= urlencode($code) ?>&f=<?= urlencode($file['stored_name']) ?>">Скачать</a>
      </div>
    <?php endforeach; ?>
  </section>
</main>
<script>
const themeToggle = document.getElementById('themeToggle');

setThemeLabel();
themeToggle.addEventListener('click', () => {
  const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
  document.documentElement.dataset.theme = nextTheme;
  localStorage.setItem('miniDropTheme', nextTheme);
  setThemeLabel();
});

function setThemeLabel() {
  const isDark = document.documentElement.dataset.theme === 'dark';
  themeToggle.setAttribute('aria-label', isDark ? 'Включить светлую тему' : 'Включить тёмную тему');
  themeToggle.title = isDark ? 'Включить светлую тему' : 'Включить тёмную тему';
}
</script>
</body>
</html>
