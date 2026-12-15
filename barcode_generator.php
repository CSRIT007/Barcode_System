<?php
$text = isset($_GET['text']) ? trim($_GET['text']) : '';
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>
    (function () {
        var stored = localStorage.getItem('theme');
        var theme = stored || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme', theme);
    })();
</script>
<title>Barcode Generator</title>
<style>
    :root { --bg: #ffffff; --text: #222222; --muted: #666666; --border: #dddddd; --input-bg: #ffffff; --icon-border: #d3d6dc; --icon-bg: #f0f1f4; }
    [data-theme="dark"] { --bg: #14161c; --text: #e7e9f0; --muted: #9a9fb0; --border: #2c3040; --input-bg: #1d2029; --icon-border: #3a3f52; --icon-bg: #1d2029; }
    body { font-family: sans-serif; max-width: 600px; margin: 40px auto; padding-bottom: 50px; color: var(--text); background: var(--bg); transition: background 0.15s ease, color 0.15s ease; }
    footer.site-footer { position: fixed; left: 0; right: 0; bottom: 0; z-index: 200; background: var(--bg); border-top: 1px solid var(--border); color: var(--muted); text-align: center; padding: 10px 16px; font-size: 0.8rem; }
    .top-row { display: flex; align-items: center; justify-content: space-between; }
    h1 { margin-bottom: 4px; }
    p.hint { color: var(--muted); margin-top: 0; }
    form { display: flex; gap: 8px; margin: 20px 0; }
    input[type=text] { flex: 1; padding: 8px; font-size: 1rem; background: var(--input-bg); color: var(--text); border: 1px solid var(--border); border-radius: 4px; }
    button { padding: 8px 16px; font-size: 1rem; cursor: pointer; }
    .result { border: 1px solid var(--border); padding: 16px; text-align: center; border-radius: 4px; background: #ffffff; }
    .result img { max-width: 100%; }
    a.back { display: inline-block; margin-top: 20px; color: #2f6fed; }
    #theme-toggle { width: 34px; height: 34px; border-radius: 50%; border: 1px solid var(--icon-border); background: var(--icon-bg); color: var(--text); display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; }
    #theme-toggle:hover { opacity: 0.85; }
    #theme-toggle svg { display: block; width: 18px; height: 18px; }
</style>
</head>
<body>
<div class="top-row">
    <h1>Barcode Generator</h1>
    <button id="theme-toggle" type="button" aria-label="Toggle dark mode" title="Toggle light / dark mode">
        <span id="theme-icon"></span>
    </button>
</div>
<p class="hint">Code 39 barcode. Allowed characters: 0-9, A-Z, space, - . $ / + %</p>
<form method="get">
    <input type="text" name="text" placeholder="Enter text, e.g. HELLO123" value="<?= htmlspecialchars($text) ?>" autofocus>
    <button type="submit">Generate</button>
</form>
<?php if ($text !== ''): ?>
    <div class="result">
        <img src="/barcode.php?text=<?= urlencode($text) ?>" alt="barcode for <?= htmlspecialchars($text) ?>">
    </div>
<?php endif; ?>
<a class="back" href="/inventory/index.php">&larr; Back to inventory</a>
<script>
    (function () {
        var root = document.documentElement;
        var toggle = document.getElementById('theme-toggle');
        var icon = document.getElementById('theme-icon');
        if (!toggle || !icon) return;
        var SUN = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>';
        var MOON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z"/></svg>';
        function reflectIcon() {
            var isDark = root.getAttribute('data-theme') === 'dark';
            icon.innerHTML = isDark ? SUN : MOON;
        }
        reflectIcon();
        toggle.addEventListener('click', function () {
            var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            try { localStorage.setItem('theme', next); } catch (e) {}
            reflectIcon();
        });
    })();
</script>
<footer class="site-footer">&copy; <?= date('Y') ?> All rights reserved. Designed by Mr. Chea Saroeurn | Tel: +855 98 944 686</footer>
</body>
</html>
