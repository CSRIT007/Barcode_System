<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('receive', 'edit');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lines = [];
    $codes = $_POST['code'] ?? [];
    $qtys = $_POST['qty'] ?? [];
    $costs = $_POST['cost'] ?? [];
    $serialInputs = $_POST['serials'] ?? [];
    foreach ($codes as $i => $code) {
        $lines[] = ['code' => $code, 'qty' => $qtys[$i] ?? 0, 'cost' => $costs[$i] ?? 0];
    }
    $supplierName = trim($_POST['new_supplier'] ?? '');
    if ($supplierName === '') {
        $supplierName = trim($_POST['supplier'] ?? '');
    }
    foreach ($codes as $i => $code) {
        $serialText = (string) ($serialInputs[$i] ?? '');
        $serials = preg_split('/\r\n|\r|\n|,/', $serialText) ?: [];
        $lines[$i]['serials'] = $serials;
    }
    $paidRaw = trim((string) ($_POST['paid_now'] ?? ''));
    $paid = $paidRaw === '' ? -1.0 : (float) $paidRaw;
    $error = receiveGoods($supplierName, trim($_POST['warehouse'] ?? 'Main'), $lines, $paid);
    if ($error === '') {
        flash('Goods received and stock increased.');
        header('Location: receive.php');
        exit;
    }
}

$rows = jsonList(PURCHASES_FILE, []);
usort($rows, function ($a, $b) {
    return strcmp($b['created_at'], $a['created_at']);
});

$pageTitle = 'Receive Goods';
require __DIR__ . '/includes/layout_top.php';
?>
<div class="card">
    <div class="toolbar" style="justify-content:space-between;">
        <h2 style="margin:0;">Receive goods</h2>
        <a class="btn btn-outline" href="index.php">Back</a>
    </div>
    <p style="color:var(--muted);">Scan the shop barcode or the internal code. Stock goes up and the purchase price on the product is updated when you enter a cost.</p>
    <?php if ($error !== ''): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form-grid">
        <div>
            <label>Supplier</label>
            <?php $supplierList = loadSuppliers(); ?>
            <?php if ($supplierList): ?>
                <select name="supplier">
                    <option value="">Choose</option>
                    <?php foreach ($supplierList as $supplier): ?>
                        <option value="<?= e($supplier['name']) ?>"><?= e($supplier['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <input type="text" name="supplier" required>
            <?php endif; ?>
        </div>
        <div>
            <label>New supplier name <span class="hint">Only if they are not in the list.</span></label>
            <input type="text" name="new_supplier">
        </div>
        <div>
            <label>Paid now <span class="hint">Leave blank to pay the full receipt. Enter 0 to owe it.</span></label>
            <input type="number" name="paid_now" min="0" step="0.01">
        </div>
        <div>
            <label>Warehouse</label>
            <select name="warehouse">
                <?php foreach (warehouseNames() as $name): ?>
                    <option value="<?= e($name) ?>"><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="full">
            <table>
                <thead><tr><th>Barcode or code</th><th>Qty</th><th>Purchase price</th><th>Serials, one per line</th></tr></thead>
                <tbody>
                <?php for ($i = 0; $i < 6; $i++): ?>
                    <tr>
                        <td><input type="text" name="code[]" placeholder="Scan barcode"></td>
                        <td><input type="number" name="qty[]" min="0" value="0" style="width:90px;"></td>
                        <td><input type="number" name="cost[]" min="0" step="0.01" value="0" style="width:120px;"></td>
                        <td><textarea name="serials[]" rows="2" placeholder="Only for serial items"></textarea></td>
                    </tr>
                <?php endfor; ?>
                </tbody>
            </table>
        </div>
        <div class="full"><button class="btn btn-primary" type="submit">Save receipt</button></div>
    </form>
</div>
<div class="card">
    <h2 style="margin-top:0;">Recent receipts</h2>
    <?php if (!$rows): ?>
        <p style="color:var(--muted);">No goods received yet.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>No.</th><th>Date</th><th>Supplier</th><th>Warehouse</th><th>Lines</th><th>Owed</th><th>User</th></tr></thead>
        <tbody>
        <?php foreach (array_slice($rows, 0, 20) as $row): ?>
            <tr>
                <td><code class="code"><?= e($row['receive_no']) ?></code></td>
                <td><?= e($row['created_at']) ?></td>
                <td><?= e($row['supplier']) ?></td>
                <td><?= e($row['warehouse']) ?></td>
                <td><?= count($row['items']) ?></td>
                <td>$<?= number_format((float) ($row['balance'] ?? 0), 2) ?></td>
                <td><?= e($row['user']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
