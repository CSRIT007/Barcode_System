<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';
$next = safeNextUrl($_GET['next'] ?? $_POST['next'] ?? 'index.php');
$locked = loginIsLocked($error);

if (!$locked && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (attemptLogin($username, $password)) {
        clearLoginFailures();
        header('Location: ' . $next);
        exit;
    }
    $lockError = recordLoginFailure();
    $error = $lockError !== null
        ? $lockError
        : (isAccountDisabled($username, $password)
            ? 'This account has been disabled. Contact an administrator.'
            : 'Invalid username or password.');
}

$flash = getFlash();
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
<title>Log In - Smile Barcode Inventory System</title>
<style>
    :root { --bg: #f4f5f7; --surface: #ffffff; --border: #e3e5e9; --border-strong: #d3d6dc; --text: #1f2430; --muted: #666666; --primary: #2f6fed; --primary-hover: #2559c6; --error-bg: #fdeceb; --error-text: #a3241a; --error-border: #f5c6c1; --success-bg: #e6f7ec; --success-text: #1a7a3e; --success-border: #b9e8c8; --icon-border: #d3d6dc; --icon-bg: #f0f1f4; }
    [data-theme="dark"] { --bg: #14161c; --surface: #1d2029; --border: #2c3040; --border-strong: #3a3f52; --text: #e7e9f0; --muted: #9a9fb0; --primary: #5a8dff; --primary-hover: #7ba3ff; --error-bg: #2a1b1c; --error-text: #ff8a80; --error-border: #6b3a3a; --success-bg: #16301f; --success-text: #7fe0a0; --success-border: #285c38; --icon-border: #3a3f52; --icon-bg: #1d2029; }
    * { box-sizing: border-box; }
    body { font-family: system-ui, sans-serif; margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: var(--bg); color: var(--text); transition: background 0.15s ease, color 0.15s ease; }
    .login-card { width: 100%; max-width: 380px; background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 44px 32px; box-shadow: 0 10px 24px rgba(0,0,0,0.12); position: relative; }
    .login-logo { display: block; width: 132px; height: auto; margin: 0 auto 18px; border-radius: 18px; background: #fff; }
    .login-card h1 { font-size: 1.2rem; margin: 0 40px 20px 0; text-align: center; }
    label { display: block; margin: 14px 0 6px; font-size: 0.88rem; font-weight: 600; }
    input[type=text], input[type=password] { width: 100%; padding: 9px; border: 1px solid var(--border-strong); border-radius: 6px; font-size: 0.95rem; background: var(--surface); color: var(--text); }
    button.submit { width: 100%; margin-top: 20px; padding: 10px; border: none; border-radius: 6px; background: var(--primary); color: #fff; font-size: 0.95rem; cursor: pointer; }
    button.submit:hover { background: var(--primary-hover); }
    .error { background: var(--error-bg); border: 1px solid var(--error-border); color: var(--error-text); padding: 10px 14px; border-radius: 6px; margin-bottom: 6px; font-size: 0.88rem; }
    .flash-success { background: var(--success-bg); border: 1px solid var(--success-border); color: var(--success-text); padding: 10px 14px; border-radius: 6px; margin-bottom: 6px; font-size: 0.88rem; }
    .hint { margin-top: 16px; font-size: 0.8rem; color: var(--muted); text-align: center; }
    #theme-toggle { position: absolute; top: 16px; right: 16px; width: 32px; height: 32px; border-radius: 50%; border: 1px solid var(--icon-border); background: var(--icon-bg); color: var(--text); display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; }
    #theme-toggle svg { display: block; width: 16px; height: 16px; }
    footer.site-footer { position: fixed; left: 0; right: 0; bottom: 0; z-index: 200; background: var(--surface); border-top: 1px solid var(--border); color: var(--muted); text-align: center; padding: 10px 16px; font-size: 0.8rem; }
    @media (max-width: 480px) {
        body { align-items: flex-start; padding: 28px 12px 72px; }
        .login-card { padding: 28px 16px; box-shadow: none; }
        .login-card h1 { margin: 0 36px 16px 0; font-size: 1.05rem; }
        .login-logo { width: 108px; }
    }
</style>
</head>
<body>
<div class="login-card">
    <button id="theme-toggle" type="button" aria-label="Toggle dark mode" title="Toggle light / dark mode"><span id="theme-icon"></span></button>
    <img class="login-logo" src="assets/logo.png" alt="Smile">
    <h1>Welcome to <em style="font-style:italic;">Smile Barcode Inventory System</em></h1>

    <?php if ($flash): ?>
        <div class="<?= ($flash['type'] ?? '') === 'error' ? 'error' : 'flash-success' ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= e($username) ?>" autofocus required <?= !empty($locked) ? 'disabled' : '' ?>>
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required <?= !empty($locked) ? 'disabled' : '' ?>>
        <button class="submit" type="submit" <?= !empty($locked) ? 'disabled' : '' ?>>Log In</button>
    </form>
    <p class="hint">Ask an administrator if you need an account.</p>
</div>
<script>
    (function () {
        var root = document.documentElement;
        var toggle = document.getElementById('theme-toggle');
        var icon = document.getElementById('theme-icon');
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
<?= csrfFormScript() ?>
<footer class="site-footer">&copy; <?= date('Y') ?> All rights reserved. Designed by Mr. Chea Saroeurn | Tel: +855 98 944 686</footer>
</body>
</html>
