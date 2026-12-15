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

$jsonFiles = glob(dataDir() . '/*.json') ?: [];
$backups = [];
$backupRoot = dataDir() . '/backups';
if (is_dir($backupRoot)) {
    foreach (glob($backupRoot . '/*', GLOB_ONLYDIR) ?: [] as $folder) {
        $stamp = basename($folder);
        $parsed = DateTime::createFromFormat('Ymd_His', $stamp);
        $files = glob($folder . '/*') ?: [];
        $zip = $folder . '.zip';
        $bytes = is_file($zip) ? (int) filesize($zip) : 0;
        foreach ($files as $file) {
            if (!is_file($zip)) {
                $bytes += (int) filesize($file);
            }
        }
        $backups[] = [
            'stamp' => $stamp,
            'when' => $parsed ? $parsed->format('d M Y') : $stamp,
            'time' => $parsed ? $parsed->format('H:i:s') : '',
            'files' => count($files),
            'has_zip' => is_file($zip),
            'bytes' => $bytes,
        ];
    }
    usort($backups, function ($a, $b) {
        return strcmp($b['stamp'], $a['stamp']);
    });
}

$formatSize = static function (int $bytes): string {
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return number_format($bytes / 1048576, 2) . ' MB';
};

$dbOn = function_exists('dbReady') && dbReady();
$last = $backups[0] ?? null;

$pageTitle = 'Backup';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>
<style>
    .backup-page { max-width: 980px; margin: 0 auto; }
    .backup-hero {
        display: flex; justify-content: space-between; align-items: center;
        gap: 12px; flex-wrap: wrap; margin-bottom: 8px;
    }
    .backup-hero h2 { margin: 0; font-size: 1.4rem; }
    .backup-lead { color: var(--muted); margin: 0 0 18px; max-width: 62ch; }
    .backup-cta {
        display: flex; align-items: center; gap: 18px; flex-wrap: wrap;
        padding: 22px 22px 20px; margin-bottom: 16px;
        border-radius: 14px; border: 1px solid var(--border);
        background:
            linear-gradient(155deg, rgba(26, 122, 62, 0.16) 0%, rgba(26, 122, 62, 0.03) 55%, transparent 80%),
            var(--surface);
        box-shadow: 0 10px 28px rgba(20, 22, 28, 0.06);
    }
    .backup-ico {
        width: 52px; height: 52px; border-radius: 50%; flex: 0 0 52px;
        display: flex; align-items: center; justify-content: center;
        background: var(--success-text); color: #fff;
        box-shadow: 0 6px 14px rgba(26, 122, 62, 0.32);
    }
    .backup-ico svg { width: 24px; height: 24px; }
    .backup-cta h3 { margin: 0 0 4px; font-size: 1.12rem; }
    .backup-cta p { margin: 0; color: var(--muted); font-size: 0.88rem; max-width: 52ch; }
    .backup-cta .go { margin-left: auto; }
    .backup-flags { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
    .backup-flag {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 3px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700;
        background: var(--code-bg); color: var(--text);
    }
    .backup-flag.on { background: var(--success-bg); color: var(--success-text); }
    .backup-stats {
        display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px;
        margin-bottom: 16px;
    }
    .backup-stat {
        padding: 16px; border: 1px solid var(--border); border-radius: 12px;
        background: var(--surface); min-width: 0;
    }
    .backup-stat .label { font-size: 0.75rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 700; }
    .backup-stat .value { margin-top: 6px; font-size: 1.15rem; font-weight: 750; color: var(--text); }
    .backup-stat .hint { margin-top: 2px; font-size: 0.78rem; color: var(--muted); }
    .backup-card { padding: 0; overflow: hidden; border-radius: 14px; }
    .backup-card h3 {
        margin: 0; padding: 14px 16px; font-size: 0.95rem;
        border-bottom: 1px solid var(--border);
    }
    .backup-table { width: 100%; border-collapse: separate; border-spacing: 0; }
    .backup-table th {
        text-align: left; font-size: 0.72rem; font-weight: 700;
        letter-spacing: 0.06em; text-transform: uppercase; color: var(--muted);
        background: var(--bg); border-bottom: 1px solid var(--border);
        padding: 12px 16px; white-space: nowrap;
    }
    .backup-table td {
        padding: 12px 16px; border-bottom: 1px solid var(--border);
        vertical-align: middle; font-size: 0.92rem;
    }
    .backup-table tr:last-child td { border-bottom: none; }
    .backup-table tbody tr:hover td { background: var(--row-hover); }
    .when-main { font-weight: 650; }
    .when-sub { color: var(--muted); font-size: 0.78rem; margin-top: 2px; }
    .zip-pill {
        display: inline-block; padding: 2px 10px; border-radius: 999px;
        font-size: 0.75rem; font-weight: 700;
    }
    .zip-pill.yes { background: var(--success-bg); color: var(--success-text); }
    .zip-pill.no { background: var(--code-bg); color: var(--muted); }
    .backup-empty { padding: 28px 16px; text-align: center; color: var(--muted); }
    @media (max-width: 760px) {
        .backup-stats { grid-template-columns: 1fr; }
        .backup-cta .go { margin-left: 0; width: 100%; text-align: center; }
        .backup-cta { align-items: flex-start; }
    }
</style>

<div class="backup-page">
    <div class="backup-hero">
        <h2>Backup data</h2>
        <a class="btn btn-outline" href="settings.php">Back to Settings</a>
    </div>
    <p class="backup-lead">Copies shop JSON files into <code>inventory/data/backups</code> and downloads a zip. Two sales at the same time are locked so one cannot wipe the other.</p>

    <div class="backup-cta">
        <span class="backup-ico" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
        </span>
        <div>
            <h3>Save a copy of this shop</h3>
            <p>Download a zip of the current data. Keep it off this computer in case the disk fails.</p>
            <div class="backup-flags">
                <span class="backup-flag on">JSON files</span>
                <span class="backup-flag <?= $dbOn ? 'on' : '' ?>"><?= $dbOn ? 'MySQL dump' : 'JSON only' ?></span>
                <span class="backup-flag"><?= count($jsonFiles) ?> data files</span>
            </div>
        </div>
        <a class="btn btn-primary go" href="backup.php?download=1">Download backup</a>
    </div>

    <div class="backup-stats">
        <div class="backup-stat">
            <div class="label">Last backup</div>
            <div class="value"><?= $last ? e($last['when']) : 'None yet' ?></div>
            <div class="hint"><?= $last ? e($last['time']) : 'Create the first copy below' ?></div>
        </div>
        <div class="backup-stat">
            <div class="label">Copies on disk</div>
            <div class="value"><?= count($backups) ?></div>
            <div class="hint">Folders in data/backups</div>
        </div>
        <div class="backup-stat">
            <div class="label">Live data files</div>
            <div class="value"><?= count($jsonFiles) ?></div>
            <div class="hint"><?= $dbOn ? 'Plus MySQL when you download' : 'JSON fallback' ?></div>
        </div>
    </div>

    <div class="card backup-card">
        <h3>Previous copies</h3>
        <?php if (!$backups): ?>
            <div class="backup-empty">No backups yet. Click Download backup to make the first one.</div>
        <?php else: ?>
            <table class="backup-table">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Files</th>
                        <th>Zip</th>
                        <th>Size</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($backups as $row): ?>
                    <tr>
                        <td>
                            <div class="when-main"><?= e($row['when']) ?></div>
                            <?php if ($row['time'] !== ''): ?>
                                <div class="when-sub"><?= e($row['time']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= (int) $row['files'] ?></td>
                        <td>
                            <span class="zip-pill <?= $row['has_zip'] ? 'yes' : 'no' ?>">
                                <?= $row['has_zip'] ? 'Ready' : 'Folder only' ?>
                            </span>
                        </td>
                        <td><?= e($formatSize((int) $row['bytes'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
