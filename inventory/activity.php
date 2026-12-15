<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('settings');

$filter = trim($_GET['action'] ?? '');
$rows = loadActivity();
if ($filter !== '') {
    $rows = array_values(array_filter($rows, function ($row) use ($filter) {
        return ($row['action'] ?? '') === $filter;
    }));
}

$pageTitle = 'Activity';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>
<style>
    .activity-page { max-width: none; }
    .activity-hero {
        display: flex; justify-content: space-between; align-items: center;
        gap: 12px; flex-wrap: wrap; margin-bottom: 8px;
    }
    .activity-hero h2 { margin: 0; font-size: 1.4rem; }
    .activity-lead { color: var(--muted); margin: 0 0 16px; }
    .activity-card { padding: 0; overflow: hidden; border-radius: 14px; }
    .activity-toolbar {
        display: flex; justify-content: space-between; align-items: center;
        gap: 12px; flex-wrap: wrap; padding: 14px 16px;
        border-bottom: 1px solid var(--border);
    }
    .activity-toolbar form { display: flex; gap: 8px; align-items: center; margin: 0; }
    .activity-toolbar select { min-width: 180px; padding: 8px 12px; }
    .activity-table-wrap { overflow-x: auto; }
    .activity-table { width: 100%; table-layout: fixed; border-collapse: separate; border-spacing: 0; }
    .activity-table thead th {
        text-align: left; font-size: 0.72rem; font-weight: 700;
        letter-spacing: 0.06em; text-transform: uppercase; color: var(--muted);
        background: var(--bg); border-bottom: 1px solid var(--border);
        padding: 12px 16px; white-space: nowrap;
    }
    .activity-table tbody td {
        padding: 12px 16px; border-bottom: 1px solid var(--border);
        vertical-align: top; font-size: 0.92rem;
    }
    .activity-table tbody tr:last-child td { border-bottom: none; }
    .activity-table tbody tr:hover td { background: var(--row-hover); }
    .activity-table .col-when { width: 4.6cm; white-space: nowrap; }
    .activity-table .col-user { width: 3.6cm; }
    .activity-table .col-counter { width: 3.6cm; }
    .activity-table .col-action { width: 3.4cm; }
    .activity-table .col-detail { width: auto; word-break: break-word; }
    .action-pill {
        display: inline-block; padding: 2px 10px; border-radius: 999px;
        font-size: 0.78rem; font-weight: 700; background: var(--code-bg); color: var(--text);
        text-transform: capitalize;
    }
    .action-pill.price { background: rgba(217, 119, 6, 0.14); color: var(--accent-amber); }
    .action-pill.stock { background: rgba(47, 111, 237, 0.14); color: var(--primary); }
    .action-pill.void { background: var(--error-bg); color: var(--error-text); }
    .action-pill.receive, .action-pill.payment { background: var(--success-bg); color: var(--success-text); }
    .action-pill.expense { background: rgba(139, 92, 246, 0.16); color: var(--accent-purple); }
    .when-main { font-weight: 650; }
    .when-sub { color: var(--muted); font-size: 0.78rem; margin-top: 2px; }
    @media (max-width: 760px) {
        .activity-table .col-when,
        .activity-table .col-user,
        .activity-table .col-counter,
        .activity-table .col-action { width: auto; }
        .activity-table { min-width: 920px; }
    }
</style>

<div class="activity-page">
    <div class="activity-hero">
        <h2>Who changed what</h2>
        <a class="btn btn-outline" href="settings.php">Back to Settings</a>
    </div>
    <p class="activity-lead">Price changes, stock edits, voids, receipts, expenses, and supplier payments.</p>

    <div class="card activity-card">
        <div class="activity-toolbar">
            <form method="get">
                <select name="action">
                    <option value="">All actions</option>
                    <?php foreach (['price', 'stock', 'void', 'receive', 'order', 'payment', 'expense', 'supplier', 'settings'] as $action): ?>
                        <option value="<?= e($action) ?>" <?= $filter === $action ? 'selected' : '' ?>><?= e($action) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-outline" type="submit">Filter</button>
            </form>
        </div>
        <div class="activity-table-wrap">
            <table class="activity-table">
                <thead>
                    <tr>
                        <th class="col-when">When</th>
                        <th class="col-user">User</th>
                        <th class="col-counter">Counter</th>
                        <th class="col-action">Action</th>
                        <th class="col-detail">Detail</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach (array_slice($rows, 0, 200) as $row):
                    $when = strtotime((string) ($row['created_at'] ?? ''));
                    $action = (string) ($row['action'] ?? '');
                ?>
                    <tr>
                        <td class="col-when">
                            <?php if ($when): ?>
                                <div class="when-main"><?= e(date('d M Y', $when)) ?></div>
                                <div class="when-sub"><?= e(date('H:i:s', $when)) ?></div>
                            <?php else: ?>
                                <?= e((string) ($row['created_at'] ?? '')) ?>
                            <?php endif; ?>
                        </td>
                        <td class="col-user"><?= e($row['user'] ?? '') ?></td>
                        <td class="col-counter"><?= e($row['counter'] ?? '') ?></td>
                        <td class="col-action"><span class="action-pill <?= e($action) ?>"><?= e($action !== '' ? $action : '—') ?></span></td>
                        <td class="col-detail"><?= e($row['detail'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
