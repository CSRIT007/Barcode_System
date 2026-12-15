<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('settings');

$settings = loadSettings();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['machine'])) {
    if (!userHasPage('settings', 'edit')) {
        flash('You do not have permission to change settings.', 'error');
        header('Location: settings.php');
        exit;
    }
    $counter = trim($_POST['counter_name'] ?? '');
    $shared = trim($_POST['shared_data_dir'] ?? '');
    if ($counter === '') {
        $errors[] = 'Counter name is required.';
    } elseif (isset($_POST['copy_shared'])) {
        $result = copyLocalDataToShared($shared);
        if (!$result['ok']) {
            $errors[] = $result['message'];
        } else {
            saveMachine(['counter_name' => $counter, 'shared_data_dir' => $shared]);
            if (function_exists('logActivity')) {
                logActivity('settings', $result['message']);
            }
            flash($result['message']);
            header('Location: settings.php');
            exit;
        }
    } else {
        if ($shared !== '') {
            $check = rtrim($shared, "\\/");
            if (!is_dir($check) || !is_writable($check)) {
                $errors[] = 'The shared folder must exist and be writable, or leave it blank.';
            }
        }
        if (!$errors) {
            saveMachine(['counter_name' => $counter, 'shared_data_dir' => $shared]);
            flash('Counter saved. Open the shop again if you changed the shared folder.');
            header('Location: settings.php');
            exit;
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!userHasPage('settings', 'edit')) {
        flash('You do not have permission to change settings.', 'error');
        header('Location: settings.php');
        exit;
    }
    $company = trim($_POST['company_name'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $tax = trim($_POST['tax_rate'] ?? '');

    if ($company === '') {
        $errors[] = 'Company name is required.';
    }
    if ($department === '') {
        $errors[] = 'Department is required.';
    }
    if ($tax === '' || !is_numeric($tax) || (float) $tax < 0 || (float) $tax > 100) {
        $errors[] = 'Tax rate must be a number from 0 to 100.';
    }

    if (!$errors) {
        $settings['company_name'] = $company;
        $settings['department'] = $department;
        $settings['tax_rate'] = round((float) $tax, 2);
        saveSettings($settings);
        if (function_exists('logActivity')) {
            logActivity('settings', 'Updated company settings');
        }
        flash('Settings saved.');
        header('Location: settings.php');
        exit;
    }
    $settings['company_name'] = $company;
    $settings['department'] = $department;
    $settings['tax_rate'] = $tax;
}

$machine = loadMachine();
$pageTitle = 'Settings';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>

<style>
    .settings-page { max-width: 980px; margin: 0 auto; }
    .settings-hero {
        display: flex; align-items: center; justify-content: space-between; gap: 16px;
        margin-bottom: 18px; flex-wrap: wrap;
    }
    .settings-hero h1 { margin: 0; font-size: 1.45rem; }
    .settings-hero p { margin: 4px 0 0; color: var(--muted); font-size: 0.92rem; }
    .settings-grid { display: grid; grid-template-columns: 1.1fr 0.9fr; gap: 16px; align-items: start; }
    .settings-tools {
        display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-top: 4px;
    }
    .tool-tile {
        --accent: var(--primary);
        --accent-rgb: 47, 111, 237;
        display: flex; flex-direction: column; gap: 12px;
        min-height: 128px; padding: 16px;
        border: 1px solid var(--border); border-top: 3px solid var(--accent);
        border-radius: 10px; text-decoration: none; color: var(--text);
        background:
            linear-gradient(155deg, rgba(var(--accent-rgb), 0.18) 0%, rgba(var(--accent-rgb), 0.03) 55%, transparent 75%),
            var(--surface);
        box-shadow: 0 1px 0 rgba(255,255,255,0.35) inset, 0 6px 14px rgba(20,22,28,0.08);
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    }
    .tool-tile:hover {
        transform: translateY(-2px);
        box-shadow: 0 1px 0 rgba(255,255,255,0.35) inset, 0 12px 20px rgba(20,22,28,0.12);
        border-color: var(--border-strong);
    }
    .tool-tile.users { --accent: var(--primary); --accent-rgb: 47, 111, 237; }
    .tool-tile.activity { --accent: var(--accent-purple); --accent-rgb: 139, 92, 246; }
    .tool-tile.backup { --accent: var(--success-text); --accent-rgb: 26, 122, 62; }
    .tool-tile.scripts { --accent: var(--accent-amber); --accent-rgb: 217, 119, 6; }
    [data-theme="dark"] .tool-tile.users { --accent-rgb: 90, 141, 255; }
    [data-theme="dark"] .tool-tile.activity { --accent-rgb: 167, 139, 250; }
    [data-theme="dark"] .tool-tile.backup { --accent-rgb: 127, 224, 160; }
    [data-theme="dark"] .tool-tile.scripts { --accent-rgb: 251, 191, 36; }
    .tool-tile .badge {
        width: 36px; height: 36px; border-radius: 50%;
        background: var(--accent); color: #fff;
        display: flex; align-items: center; justify-content: center;
        box-shadow: 0 3px 8px rgba(var(--accent-rgb), 0.4);
    }
    .tool-tile .badge .nav-ico { width: 18px; height: 18px; }
    .tool-tile strong { display: block; font-size: 1rem; }
    .tool-tile .desc { color: var(--muted); font-size: 0.8rem; line-height: 1.35; }
    .tool-tile .go { margin-top: auto; font-size: 0.8rem; font-weight: 600; color: var(--accent); }
    .settings-card h2 { margin: 0 0 6px; font-size: 1.08rem; }
    .settings-card .lead { margin: 0 0 16px; color: var(--muted); font-size: 0.88rem; }
    .settings-card .stack label { margin-top: 12px; }
    .settings-card .stack label:first-of-type { margin-top: 0; }
    .settings-note {
        margin: 10px 0 0; padding: 10px 12px; border-radius: 8px;
        background: var(--row-hover); color: var(--muted); font-size: 0.82rem; line-height: 1.4;
    }
    @media (max-width: 900px) {
        .settings-grid { grid-template-columns: 1fr; }
        .settings-tools { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 560px) {
        .settings-tools { grid-template-columns: 1fr; }
    }
</style>

<div class="settings-page">
    <div class="settings-hero">
        <div>
            <h1>Settings</h1>
            <p>Company details, counter setup, and admin tools for this shop.</p>
        </div>
        <a class="btn btn-outline" href="index.php">Back to dashboard</a>
    </div>

    <div class="card settings-card">
        <h2>Admin tools</h2>
        <p class="lead">These pages used to sit in the left menu. Open them from here.</p>
        <div class="settings-tools">
            <?php if (isAdmin()): ?>
            <a class="tool-tile users" href="users.php">
                <span class="badge"><?= $navIcon('users') ?></span>
                <span>
                    <strong>Users</strong>
                    <span class="desc">Accounts, roles, and passwords</span>
                </span>
                <span class="go">Open →</span>
            </a>
            <?php endif; ?>
            <a class="tool-tile activity" href="activity.php">
                <span class="badge"><?= $navIcon('activity') ?></span>
                <span>
                    <strong>Activity</strong>
                    <span class="desc">Price, stock, voids, and shop actions</span>
                </span>
                <span class="go">Open →</span>
            </a>
            <a class="tool-tile backup" href="backup.php">
                <span class="badge"><?= $navIcon('backup') ?></span>
                <span>
                    <strong>Backup</strong>
                    <span class="desc">Copy the shop JSON files safely</span>
                </span>
                <span class="go">Open →</span>
            </a>
            <a class="tool-tile scripts" href="/">
                <span class="badge"><?= $navIcon('scripts') ?></span>
                <span>
                    <strong>All Scripts</strong>
                    <span class="desc">Practice PHP scripts list</span>
                </span>
                <span class="go">Open →</span>
            </a>
        </div>
    </div>

    <div class="settings-grid">
        <div class="card settings-card">
            <h2>Company</h2>
            <p class="lead">These names appear on Excel reports and printed receipts. The tax rate is the default for a new sale.</p>
            <?php if ($errors): ?>
                <div class="errors">
                    <ul style="margin:0; padding-left:18px;">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <form class="stack" method="post">
                <label for="company_name">Company name</label>
                <input type="text" id="company_name" name="company_name" value="<?= e((string) $settings['company_name']) ?>" required>
                <label for="department">Department</label>
                <input type="text" id="department" name="department" value="<?= e((string) $settings['department']) ?>" required>
                <label for="tax_rate">Default tax rate (%)</label>
                <input type="number" id="tax_rate" name="tax_rate" min="0" max="100" step="0.01" value="<?= e((string) $settings['tax_rate']) ?>" required>
                <div class="toolbar" style="margin-top:18px; margin-bottom:0;">
                    <button class="btn btn-primary" type="submit">Save company</button>
                </div>
            </form>
        </div>

        <div class="card settings-card">
            <h2>Second counter</h2>
            <p class="lead">Both computers must open the same shared folder. Each computer keeps its own counter name.</p>
            <form class="stack" method="post">
                <input type="hidden" name="machine" value="1">
                <label for="counter_name">This counter</label>
                <input type="text" id="counter_name" name="counter_name" value="<?= e((string) $machine['counter_name']) ?>" required>
                <label for="shared_data_dir">Shared folder</label>
                <input type="text" id="shared_data_dir" name="shared_data_dir" value="<?= e((string) $machine['shared_data_dir']) ?>" placeholder="Example: D:\shop-data">
                <div class="settings-note">Leave the folder blank to keep using this computer only. The first counter can copy its data into an empty shared folder. The second counter uses the same folder and does not copy over it.</div>
                <div class="toolbar" style="margin-top:18px; margin-bottom:0;">
                    <button class="btn btn-primary" type="submit" name="save_machine" value="1">Save counter</button>
                    <button class="btn btn-outline" type="submit" name="copy_shared" value="1">Use shared folder</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
