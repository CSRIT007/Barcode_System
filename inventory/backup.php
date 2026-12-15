<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('settings', 'edit');

if (isset($_GET['download'])) {
    $result = backupDataFiles();
    $file = $result['zip'] !== '' ? $result['zip'] : '';
    if ($file === '' || !is_file($file)) {
        flash('Backup folder was saved, but a zip file could not be created.', 'error');
        header('Location: backup.php');
        exit;
    }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . basename($file) . '"');
    readfile($file);
    exit;
}

$pageTitle = 'Backup';
require __DIR__ . '/includes/layout_top.php';
?>
<div class="card" style="max-width:640px;">
    <div class="toolbar" style="justify-content:space-between;">
        <h2 style="margin:0;">Backup data</h2>
        <a class="btn btn-outline" href="settings.php">Back to Settings</a>
    </div>
    <p>This copies every JSON data file into <code>inventory/data/backups</code> and downloads a zip. Two sales at the same time are also locked so one cannot wipe the other.</p>
    <a class="btn btn-primary" href="backup.php?download=1">Download backup</a>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
