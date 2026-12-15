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
require __DIR__ . '/includes/layout_top.php';
?>
<div class="card">
    <div class="toolbar" style="justify-content:space-between;">
        <h2 style="margin:0;">Who changed what</h2>
        <a class="btn btn-outline" href="settings.php">Back to Settings</a>
    </div>
    <p style="color:var(--muted);">Price changes, stock edits, voids, receipts, expenses, and supplier payments.</p>
    <form class="toolbar" method="get">
        <select name="action">
            <option value="">All actions</option>
            <?php foreach (['price', 'stock', 'void', 'receive', 'order', 'payment', 'expense', 'supplier', 'settings'] as $action): ?>
                <option value="<?= e($action) ?>" <?= $filter === $action ? 'selected' : '' ?>><?= e($action) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline" type="submit">Filter</button>
    </form>
    <table>
        <thead><tr><th>When</th><th>User</th><th>Counter</th><th>Action</th><th>Detail</th></tr></thead>
        <tbody>
        <?php foreach (array_slice($rows, 0, 200) as $row): ?>
            <tr>
                <td><?= e($row['created_at']) ?></td>
                <td><?= e($row['user'] ?? '') ?></td>
                <td><?= e($row['counter'] ?? '') ?></td>
                <td><?= e($row['action'] ?? '') ?></td>
                <td><?= e($row['detail'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
