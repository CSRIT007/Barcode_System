<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('products', 'edit');

$products = loadProducts();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$product = findProductById($products, $id);

if ($product === null) {
    flash('Product not found.', 'error');
    header('Location: index.php');
    exit;
}

$movements = loadMovements();
$errors = [];
$old = ['type' => 'in', 'amount' => '', 'note' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['type'] = $_POST['type'] ?? 'in';
    $old['amount'] = trim($_POST['amount'] ?? '');
    $old['note'] = trim($_POST['note'] ?? '');

    $validTypes = ['in', 'out', 'damaged', 'correction'];
    if (!in_array($old['type'], $validTypes, true)) {
        $errors[] = 'Invalid movement type.';
    }
    if ($old['amount'] === '' || !ctype_digit($old['amount'])) {
        $errors[] = $old['type'] === 'correction'
            ? 'Enter the actual counted quantity (a non-negative whole number).'
            : 'Enter a quantity (a non-negative whole number).';
    }

    if (!$errors) {
        $amount = (int) $old['amount'];
        if ($old['type'] === 'correction') {
            $change = $amount - $product['quantity'];
        } elseif ($old['type'] === 'in') {
            $change = $amount;
        } else {
            $change = -$amount;
        }

        if ($product['quantity'] + $change < 0) {
            $errors[] = 'That would take the quantity below zero (' . $product['quantity'] . ' currently on hand).';
        } else {
            $updated = adjustStock($products, $movements, $id, $change, $old['type'], $old['note']);
            $sign = $change > 0 ? '+' : '';
            flash("Stock adjusted for \"{$product['name']}\": {$sign}{$change}. New quantity: {$updated['quantity']}.");
            header('Location: edit.php?id=' . $id);
            exit;
        }
    }
}

$history = movementsForProduct($movements, $id);

$pageTitle = 'Adjust Stock';
require __DIR__ . '/includes/layout_top.php';
?>

<div class="card" style="max-width:480px;">
    <h2 style="margin-top:0;">Adjust Stock</h2>
    <p style="color:var(--muted); margin-top:-8px;"><?= e($product['name']) ?> &mdash; <code class="code"><?= e($product['code']) ?></code></p>
    <p>Current quantity: <strong><?= (int) $product['quantity'] ?> <?= e($product['unit'] ?? 'pcs') ?></strong></p>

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
        <input type="hidden" name="id" value="<?= $id ?>">

        <label for="type">Reason</label>
        <select id="type" name="type">
            <option value="in" <?= $old['type'] === 'in' ? 'selected' : '' ?>>Stock In (received)</option>
            <option value="out" <?= $old['type'] === 'out' ? 'selected' : '' ?>>Stock Out (sold / used)</option>
            <option value="damaged" <?= $old['type'] === 'damaged' ? 'selected' : '' ?>>Damaged / Lost</option>
            <option value="correction" <?= $old['type'] === 'correction' ? 'selected' : '' ?>>Correction (set exact count)</option>
        </select>

        <label for="amount" id="amount-label">Quantity</label>
        <input type="number" id="amount" name="amount" min="0" step="1" value="<?= e($old['amount']) ?>" required>

        <label for="note">Note <span style="font-weight:400; color:var(--muted);">(optional)</span></label>
        <input type="text" id="note" name="note" value="<?= e($old['note']) ?>" placeholder="e.g. PO #1234, damaged in transit">

        <div style="margin-top:20px; display:flex; gap:8px;">
            <button class="btn btn-primary" type="submit">Save Adjustment</button>
            <a class="btn btn-outline" href="edit.php?id=<?= $id ?>">Cancel</a>
        </div>
    </form>
</div>

<div class="card" style="max-width:760px;">
    <h2 style="margin-top:0;">Stock History</h2>
    <?php if (!$history): ?>
        <p style="color:var(--muted);">No stock movements recorded yet.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Date</th><th>Type</th><th>Change</th><th>Resulting Qty</th><th>User</th><th>Note</th></tr></thead>
        <tbody>
        <?php foreach ($history as $m): ?>
            <tr>
                <td><?= e($m['created_at']) ?></td>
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

<script>
    (function () {
        var type = document.getElementById('type');
        var label = document.getElementById('amount-label');
        var amount = document.getElementById('amount');
        function updateLabel() {
            if (type.value === 'correction') {
                label.textContent = 'Actual counted quantity';
                amount.placeholder = 'e.g. 42';
            } else {
                label.textContent = 'Quantity';
                amount.placeholder = '';
            }
        }
        type.addEventListener('change', updateLabel);
        updateLabel();
    })();
</script>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
