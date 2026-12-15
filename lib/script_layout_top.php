<!doctype html>
<html>
<head>
<meta charset="utf-8">
<script>
    (function () {
        var stored = localStorage.getItem('theme');
        var theme = stored || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme', theme);
    })();
</script>
<title><?= htmlspecialchars($pageTitle) ?> - Barcode_System</title>
<style>
    :root { --bg: #f4f5f7; --surface: #ffffff; --border: #e3e5e9; --text: #1f2430; --muted: #666666; --icon-border: #d3d6dc; --icon-bg: #f0f1f4; }
    [data-theme="dark"] { --bg: #14161c; --surface: #1d2029; --border: #2c3040; --text: #e7e9f0; --muted: #9a9fb0; --icon-border: #3a3f52; --icon-bg: #1d2029; }
    * { box-sizing: border-box; }
    body { font-family: system-ui, sans-serif; max-width: 900px; margin: 30px auto; padding: 0 20px 70px; background: var(--bg); color: var(--text); transition: background 0.15s ease, color 0.15s ease; }
    footer.site-footer { position: fixed; left: 0; right: 0; bottom: 0; z-index: 200; background: var(--surface); border-top: 1px solid var(--border); color: var(--muted); text-align: center; padding: 10px 16px; font-size: 0.8rem; }
    a { color: #2f6fed; }
    .top-row { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 16px; }
    .top-row h1 { margin: 6px 0 0; font-size: 1.1rem; font-family: monospace; }
    .back { text-decoration: none; color: var(--muted); font-size: 0.9rem; }
    #theme-toggle { width: 34px; height: 34px; border-radius: 50%; border: 1px solid var(--icon-border); background: var(--icon-bg); color: var(--text); display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; flex-shrink: 0; }
    #theme-toggle:hover { opacity: 0.85; }
    #theme-toggle svg { display: block; width: 18px; height: 18px; }
    .script-output { background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 20px; overflow-x: auto; }
    .script-output pre { margin: 0; white-space: pre-wrap; word-break: break-word; }
    .script-output:empty::after { content: "(This script has no active output \2014 open the file to see the exercise code.)"; color: var(--muted); font-style: italic; }
</style>
</head>
<body>
<div class="top-row">
    <div>
        <a class="back" href="/">&larr; All Scripts</a>
        <h1><?= htmlspecialchars($pageTitle) ?></h1>
    </div>
    <button id="theme-toggle" type="button" aria-label="Toggle dark mode" title="Toggle light / dark mode">
        <span id="theme-icon"></span>
    </button>
</div>
<div class="script-output">
