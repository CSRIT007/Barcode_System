<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('movements');

$movements = loadMovements();
$q = trim($_GET['q'] ?? '');

if ($q !== '') {
    $movements = array_values(array_filter($movements, function ($m) use ($q) {
        return stripos($m['product_name'], $q) !== false || stripos($m['product_code'], $q) !== false;
    }));
}

usort($movements, function ($a, $b) {
    return strcmp($b['created_at'], $a['created_at']) ?: ($b['id'] <=> $a['id']);
});

$pageTitle = 'Stock Movements';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>

<div class="card">
    <form class="toolbar" method="get">
        <input type="text" name="q" placeholder="Search by product name or code" value="<?= e($q) ?>" style="flex:1;">
        <button class="btn btn-outline" type="submit">Search</button>
        <a class="btn btn-outline" href="movements.php">Reset</a>
    </form>

    <?php if (!$movements): ?>
        <p style="color:var(--muted);">No stock movements recorded yet.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Date</th><th>Code</th><th>Product</th><th>Type</th><th>Change</th><th>Resulting Qty</th><th>User</th><th>Note</th></tr></thead>
        <tbody>
        <?php foreach ($movements as $m): ?>
            <tr>
                <td><?= e($m['created_at']) ?></td>
                <td><code class="code"><?= e($m['product_code']) ?></code></td>
                <td><?= e($m['product_name']) ?></td>
                <td><?= e(movementTypeLabel($m['type'])) ?></td>
                <td style="color:<?= $m['change'] >= 0 ? 'var(--success-text)' : 'var(--danger)' ?>; font-weight:600;"><?= $m['change'] >= 0 ? '+' : '' ?><?= $m['change'] ?></td>
                <td><?= $m['quantity_after'] ?></td>
                <td><?= e($m['user']) ?></td>
                <td><?= e($m['note']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
