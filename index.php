<?php require __DIR__ . '/config.php'; ?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mini-Drop</title>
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
      --bg-top: #eef4f8;
      --panel: #ffffff;
      --panel-soft: rgba(255, 255, 255, .72);
      --text: #17202a;
      --muted: #5c6978;
      --line: #dbe2ea;
      --drop-line: #a9b8c7;
      --drop-active: #eefafa;
      --accent: #0f8b8d;
      --accent-dark: #0b686a;
      --button-text: #ffffff;
      --danger: #b3261e;
      --input: #ffffff;
      --shadow: 0 18px 45px rgba(27, 39, 51, .08);
    }
    :root[data-theme="dark"] {
      color-scheme: dark;
      --bg: #10151b;
      --bg-top: #17212b;
      --panel: #18212b;
      --panel-soft: rgba(24, 33, 43, .76);
      --text: #edf3f8;
      --muted: #aab7c4;
      --line: #2b3a48;
      --drop-line: #557080;
      --drop-active: #132b2e;
      --accent: #32b8b6;
      --accent-dark: #7ed8d5;
      --button-text: #062224;
      --danger: #ff8a80;
      --input: #111922;
      --shadow: 0 18px 45px rgba(0, 0, 0, .24);
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
      color: var(--text);
      background: linear-gradient(180deg, var(--bg-top) 0%, var(--bg) 280px);
    }
    .wrap { width: min(920px, calc(100% - 32px)); margin: 0 auto; padding: 36px 0; }
    .topbar { display: flex; justify-content: flex-end; margin-bottom: 18px; }
    header { display: flex; justify-content: space-between; gap: 24px; align-items: end; margin-bottom: 24px; }
    h1 { margin: 0 0 8px; font-size: clamp(2rem, 4vw, 3.25rem); line-height: 1; letter-spacing: 0; }
    p { margin: 0; color: var(--muted); line-height: 1.5; }
    .limits { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
    .pill { border: 1px solid var(--line); border-radius: 999px; padding: 8px 12px; background: var(--panel-soft); font-size: .9rem; color: var(--muted); }
    .drop {
      border: 2px dashed var(--drop-line);
      border-radius: 8px;
      min-height: 280px;
      padding: 42px 24px;
      background: var(--panel);
      display: grid;
      place-items: center;
      text-align: center;
      box-shadow: var(--shadow);
      transition: border-color .15s ease, background .15s ease, transform .15s ease;
    }
    .drop.drag { border-color: var(--accent); background: var(--drop-active); transform: translateY(-1px); }
    .drop strong { display: block; font-size: 1.4rem; margin-bottom: 10px; }
    .actions { margin-top: 22px; display: flex; justify-content: center; gap: 12px; flex-wrap: wrap; }
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 42px;
      padding: 0 16px;
      border: 1px solid var(--accent);
      border-radius: 6px;
      background: var(--accent);
      color: var(--button-text);
      font-weight: 700;
      text-decoration: none;
      cursor: pointer;
    }
    .btn.secondary { background: var(--panel); color: var(--accent-dark); border-color: var(--line); }
    .theme-toggle {
      width: 44px;
      min-width: 44px;
      padding: 0;
      border-radius: 999px;
    }
    .theme-icon {
      position: relative;
      width: 18px;
      height: 18px;
      display: none;
    }
    .theme-icon-sun {
      border-radius: 50%;
      border: 2px solid currentColor;
    }
    .theme-icon-sun::before {
      content: "";
      position: absolute;
      inset: -8px;
      background:
        linear-gradient(currentColor, currentColor) center top / 2px 5px no-repeat,
        linear-gradient(currentColor, currentColor) center bottom / 2px 5px no-repeat,
        linear-gradient(90deg, currentColor, currentColor) left center / 5px 2px no-repeat,
        linear-gradient(90deg, currentColor, currentColor) right center / 5px 2px no-repeat,
        linear-gradient(45deg, transparent 44%, currentColor 45% 55%, transparent 56%) left 4px top 4px / 6px 6px no-repeat,
        linear-gradient(-45deg, transparent 44%, currentColor 45% 55%, transparent 56%) right 4px top 4px / 6px 6px no-repeat,
        linear-gradient(-45deg, transparent 44%, currentColor 45% 55%, transparent 56%) left 4px bottom 4px / 6px 6px no-repeat,
        linear-gradient(45deg, transparent 44%, currentColor 45% 55%, transparent 56%) right 4px bottom 4px / 6px 6px no-repeat;
    }
    .theme-icon-moon {
      border-radius: 50%;
      background: currentColor;
    }
    .theme-icon-moon::before {
      content: "";
      position: absolute;
      width: 15px;
      height: 15px;
      top: -2px;
      right: -3px;
      border-radius: 50%;
      background: var(--panel);
    }
    :root[data-theme="light"] .theme-icon-moon,
    :root[data-theme="dark"] .theme-icon-sun {
      display: block;
    }
    input[type=file] { display: none; }
    .panel { margin-top: 18px; background: var(--panel); border: 1px solid var(--line); border-radius: 8px; overflow: hidden; box-shadow: var(--shadow); }
    .item { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 16px; border-bottom: 1px solid var(--line); }
    .item:last-child { border-bottom: 0; }
    .file-name { overflow-wrap: anywhere; font-weight: 650; }
    .meta { color: var(--muted); font-size: .92rem; margin-top: 3px; }
    progress { width: 170px; height: 10px; accent-color: var(--accent); }
    .hidden { display: none; }
    .result { padding: 16px; }
    .share { display: flex; gap: 10px; margin-top: 12px; }
    .share input { flex: 1; min-width: 0; height: 42px; border: 1px solid var(--line); border-radius: 6px; padding: 0 12px; font: inherit; color: var(--text); background: var(--input); }
    .error { color: var(--danger); font-weight: 700; }
    @media (max-width: 700px) {
      header { display: block; }
      .topbar { justify-content: flex-start; }
      .limits { justify-content: flex-start; margin-top: 16px; }
      .item, .share { display: grid; }
      progress { width: 100%; }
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

  <header>
    <div>
      <h1>Mini-Drop</h1>
      <p>Быстрый обмен файлами по временной ссылке без аккаунтов и лишних шагов.</p>
    </div>
    <div class="limits" aria-label="Лимиты">
      <span class="pill"><?= (int) $CONFIG['expire_hours'] ?> ч хранения</span>
      <span class="pill"><?= h(human_size((int) $CONFIG['max_file_size'])) ?> на файл</span>
      <span class="pill"><?= h(human_size((int) $CONFIG['max_total'])) ?> на пакет</span>
    </div>
  </header>

  <section id="drop" class="drop">
    <div>
      <strong>Перетащите файлы сюда</strong>
      <p>Можно загрузить несколько файлов сразу, а затем отправить одну ссылку.</p>
      <div class="actions">
        <label class="btn">Выбрать файлы<input id="fileInput" type="file" multiple></label>
        <button id="clearBtn" class="btn secondary hidden" type="button">Очистить</button>
      </div>
    </div>
  </section>

  <section id="list" class="panel hidden" aria-live="polite"></section>
  <section id="result" class="panel result hidden" aria-live="polite"></section>
</main>

<script>
const drop = document.getElementById('drop');
const input = document.getElementById('fileInput');
const list = document.getElementById('list');
const result = document.getElementById('result');
const clearBtn = document.getElementById('clearBtn');
const themeToggle = document.getElementById('themeToggle');

setThemeLabel();
themeToggle.addEventListener('click', () => {
  const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
  document.documentElement.dataset.theme = nextTheme;
  localStorage.setItem('miniDropTheme', nextTheme);
  setThemeLabel();
});

['dragenter', 'dragover'].forEach((eventName) => {
  drop.addEventListener(eventName, (event) => {
    event.preventDefault();
    drop.classList.add('drag');
  });
});

['dragleave', 'drop'].forEach((eventName) => {
  drop.addEventListener(eventName, (event) => {
    event.preventDefault();
    drop.classList.remove('drag');
  });
});

drop.addEventListener('drop', (event) => handleFiles(event.dataTransfer.files));
input.addEventListener('change', (event) => handleFiles(event.target.files));
clearBtn.addEventListener('click', resetUi);

function setThemeLabel() {
  const isDark = document.documentElement.dataset.theme === 'dark';
  themeToggle.setAttribute('aria-label', isDark ? 'Включить светлую тему' : 'Включить тёмную тему');
  themeToggle.title = isDark ? 'Включить светлую тему' : 'Включить тёмную тему';
}

function handleFiles(files) {
  if (!files || files.length === 0) return;

  const fileList = [...files];
  const formData = new FormData();
  list.innerHTML = '';
  result.classList.add('hidden');
  clearBtn.classList.remove('hidden');

  fileList.forEach((file) => {
    formData.append('files[]', file);
    const row = document.createElement('div');
    row.className = 'item';
    row.innerHTML = `
      <div>
        <div class="file-name"></div>
        <div class="meta">${formatSize(file.size)}</div>
      </div>
      <progress max="100" value="0"></progress>
    `;
    row.querySelector('.file-name').textContent = file.name;
    list.appendChild(row);
  });

  list.classList.remove('hidden');
  upload(formData);
}

function upload(formData) {
  const xhr = new XMLHttpRequest();
  xhr.open('POST', 'upload.php');

  xhr.upload.onprogress = (event) => {
    if (!event.lengthComputable) return;
    const percent = Math.round(event.loaded * 100 / event.total);
    document.querySelectorAll('progress').forEach((bar) => bar.value = percent);
  };

  xhr.onload = () => {
    let data = null;
    try { data = JSON.parse(xhr.responseText); } catch (_) {}

    if (xhr.status < 200 || xhr.status >= 300 || !data || !data.ok) {
      showError(data?.error || 'Не удалось загрузить файлы.');
      return;
    }

    showResult(data.link, data.expires_at);
  };

  xhr.onerror = () => showError('Сеть недоступна. Попробуйте ещё раз.');
  xhr.send(formData);
}

function showResult(link, expiresAt) {
  const expires = new Date(expiresAt * 1000).toLocaleString();
  result.classList.remove('hidden');
  result.innerHTML = `
    <strong>Ссылка готова</strong>
    <p>Доступна до ${expires}</p>
    <div class="share">
      <input value="" readonly aria-label="Ссылка на пакет">
      <button class="btn" type="button">Копировать</button>
    </div>
  `;
  const field = result.querySelector('input');
  const copy = result.querySelector('button');
  field.value = link;
  copy.addEventListener('click', async () => {
    await navigator.clipboard.writeText(link);
    copy.textContent = 'Скопировано';
  });
}

function showError(message) {
  result.classList.remove('hidden');
  result.innerHTML = `<div class="error">${escapeHtml(message)}</div>`;
}

function resetUi() {
  input.value = '';
  list.classList.add('hidden');
  result.classList.add('hidden');
  clearBtn.classList.add('hidden');
  list.innerHTML = '';
  result.innerHTML = '';
}

function formatSize(bytes) {
  const units = ['B', 'KiB', 'MiB', 'GiB'];
  let size = bytes;
  let unit = 0;
  while (size >= 1024 && unit < units.length - 1) {
    size /= 1024;
    unit++;
  }
  return `${Number(size.toFixed(2))} ${units[unit]}`;
}

function escapeHtml(value) {
  const div = document.createElement('div');
  div.textContent = value;
  return div.innerHTML;
}
</script>
</body>
</html>
