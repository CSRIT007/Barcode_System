<?php
$files = array_filter(scandir(__DIR__), function ($f) {
    return $f !== 'index.php' && preg_match('/\.php$/i', $f);
});
natsort($files);
?>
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
<title>Barcode_System scripts</title>
<style>
    :root { --bg: #ffffff; --text: #1f2430; --muted: #666666; --border: #e3e5e9; --icon-border: #d3d6dc; --icon-bg: #f0f1f4; }
    [data-theme="dark"] { --bg: #14161c; --text: #e7e9f0; --muted: #9a9fb0; --border: #2c3040; --icon-border: #3a3f52; --icon-bg: #1d2029; }
    body { font-family: sans-serif; max-width: 600px; margin: 40px auto; padding-bottom: 50px; background: var(--bg); color: var(--text); transition: background 0.15s ease, color 0.15s ease; }
    footer.site-footer { position: fixed; left: 0; right: 0; bottom: 0; z-index: 200; background: var(--bg); border-top: 1px solid var(--border); color: var(--muted); text-align: center; padding: 10px 16px; font-size: 0.8rem; }
    a { color: #2f6fed; }
    h2 { font-size: 1rem; color: var(--muted); }
    .top-row { display: flex; align-items: center; justify-content: space-between; }
    #theme-toggle { width: 34px; height: 34px; border-radius: 50%; border: 1px solid var(--icon-border); background: var(--icon-bg); color: var(--text); display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; }
    #theme-toggle:hover { opacity: 0.85; }
    #theme-toggle svg { display: block; width: 18px; height: 18px; }
</style>
</head>
<body>
<div class="top-row">
    <h1>PHP scripts</h1>
    <button id="theme-toggle" type="button" aria-label="Toggle dark mode" title="Toggle light / dark mode">
        <span id="theme-icon"></span>
    </button>
</div>
<p><a href="/inventory/index.php" style="font-weight:bold;">&rarr; Smile Barcode Inventory System (full app)</a></p>
<p><a href="/barcode_generator.php">&rarr; Barcode Generator (single barcode)</a></p>
<h2>Practice scripts</h2>
<ul>
<?php foreach ($files as $f): ?>
    <li><a href="/<?= rawurlencode($f) ?>"><?= htmlspecialchars($f) ?></a></li>
<?php endforeach; ?>
</ul>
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
