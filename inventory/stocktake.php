<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('stocktake');

$tab = ($_GET['tab'] ?? $_POST['tab'] ?? '') === 'scan' ? 'scan' : 'count';

$products = loadProducts();
$error = '';

if ($tab === 'count') {
    $warehouse = trim($_GET['warehouse'] ?? $_POST['warehouse'] ?? 'Main');
    if (!in_array($warehouse, warehouseNames(), true)) {
        $warehouse = warehouseNames()[0];
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!userHasPage('stocktake', 'edit')) {
            flash('You do not have permission to post a stock count.', 'error');
            header('Location: stocktake.php?warehouse=' . urlencode($warehouse));
            exit;
        }
        $error = postStocktake($warehouse, $_POST['counted'] ?? []);
        if ($error === '') {
            flash('Stock count posted. Differences are in the movement history.');
            header('Location: stocktake.php?warehouse=' . urlencode($warehouse));
            exit;
        }
        $products = loadProducts();
    }
} else {
    $code = trim($_GET['code'] ?? '');
    $product = $code !== '' ? findProductByCode($products, $code) : null;
    $notFound = $code !== '' && $product === null;
}

$pageTitle = 'Stock Count & Scan';
$wideLayout = $tab === 'count';
require __DIR__ . '/includes/layout_top.php';
?>

<style>
    .page-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
    .page-tabs a {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 9px 14px; border-radius: 999px; text-decoration: none;
        border: 1px solid var(--border-strong); color: var(--text); background: var(--surface);
        font-size: 0.9rem; font-weight: 600;
    }
    .page-tabs a.active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .page-tabs a .nav-ico { width: 15px; height: 15px; }
</style>

<div class="toolbar" style="justify-content:space-between;">
    <a class="btn btn-outline" href="index.php">Back</a>
    <strong>Stock Count &amp; Scan</strong>
</div>

<div class="page-tabs">
    <a href="stocktake.php" class="<?= $tab === 'count' ? 'active' : '' ?>"><?= $navIcon('stocktake') ?>Stock Count</a>
    <a href="stocktake.php?tab=scan" class="<?= $tab === 'scan' ? 'active' : '' ?>"><?= $navIcon('scan') ?>Scan</a>
</div>

<?php if ($tab === 'count'): ?>
<div class="card">
    <h2 style="margin-top:0;">Stock count</h2>
    <p style="color:var(--muted);">Count the shelf, type what you see, then post. The system records only the difference.</p>
    <form class="toolbar" method="get">
        <label>Warehouse</label>
        <select name="warehouse" onchange="this.form.submit()">
            <?php foreach (warehouseNames() as $name): ?>
                <option value="<?= e($name) ?>" <?= $name === $warehouse ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <?php if ($error !== ''): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <input type="hidden" name="warehouse" value="<?= e($warehouse) ?>">
        <table>
            <thead><tr><th>Code</th><th>Product</th><th>System qty</th><th>Counted qty</th></tr></thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <?php $system = productWarehouseQty($product, $warehouse); ?>
                <tr>
                    <td><code class="code"><?= e(productBarcodeValue($product)) ?></code></td>
                    <td><?= e($product['name']) ?></td>
                    <td><?= $system ?></td>
                    <td><input type="number" name="counted[<?= (int) $product['id'] ?>]" min="0" value="<?= $system ?>" style="width:90px;"></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (userHasPage('stocktake', 'edit')): ?>
        <button class="btn btn-primary" type="submit" style="margin-top:12px;">Post count</button>
        <?php endif; ?>
    </form>
</div>
<?php else: ?>
<div class="card" style="max-width:480px;">
    <h2 style="margin-top:0;">Scan or Enter a Barcode</h2>
    <p style="color:var(--muted); margin-top:-8px;">Type or paste a product code (e.g. PRD000001) to look it up instantly, just like a barcode scanner would.</p>
    <form class="toolbar" method="get">
        <input type="hidden" name="tab" value="scan">
        <input type="text" name="code" placeholder="PRD000001" value="<?= e($code) ?>" autofocus style="flex:1;">
        <button class="btn btn-primary" type="submit">Look Up</button>
    </form>
</div>

<?php if ($notFound): ?>
    <div class="card" style="max-width:480px;">
        <p style="margin:0;">No product matches code <code class="code"><?= e($code) ?></code>.</p>
    </div>
<?php elseif ($product): ?>
    <div class="card" style="max-width:480px; text-align:center;">
        <div class="barcode-thumb" style="display:inline-block;">
            <img src="barcode.php?code=<?= urlencode(productBarcodeValue($product)) ?>&scale=1.2" alt="<?= e(productBarcodeValue($product)) ?>">
        </div>
        <h2 style="margin:12px 0 2px;"><?= e($product['name']) ?></h2>
        <div style="color:var(--muted); margin-bottom:12px;"><?= e($product['category']) ?></div>
        <table style="width:auto; margin:0 auto;">
            <tr><td style="color:var(--muted);">Code</td><td><code class="code"><?= e($product['code']) ?></code></td></tr>
            <?php if (!empty($product['model'])): ?>
            <tr><td style="color:var(--muted);">Model</td><td><?= e($product['model']) ?></td></tr>
            <?php endif; ?>
            <?php if (can('view_reports')): ?>
            <tr><td style="color:var(--muted);">Purchase price</td><td>$<?= number_format(productCost($product), 2) ?></td></tr>
            <?php endif; ?>
            <tr><td style="color:var(--muted);">Sale price</td><td>$<?= number_format($product['price'], 2) ?></td></tr>
            <?php $isLow = $product['quantity'] <= productReorderLevel($product); ?>
            <tr><td style="color:var(--muted);">Quantity</td><td style="<?= $isLow ? 'color:var(--danger); font-weight:600;' : '' ?>"><?= (int) $product['quantity'] ?> <?= e($product['unit'] ?? 'pcs') ?><?= $isLow ? ' (low stock)' : '' ?></td></tr>
            <?php if (!empty($product['supplier'])): ?>
            <tr><td style="color:var(--muted);">Supplier</td><td><?= e($product['supplier']) ?></td></tr>
            <?php endif; ?>
        </table>
        <?php if (!empty($product['description'])): ?>
            <p style="color:var(--muted); margin-top:12px; text-align:left;"><?= e($product['description']) ?></p>
        <?php endif; ?>
        <div style="margin-top:16px; display:flex; gap:8px; justify-content:center;">
            <a class="btn btn-primary" href="sale.php?code=<?= urlencode($product['code']) ?>">Sell</a>
            <a class="btn btn-outline" href="adjust_stock.php?id=<?= $product['id'] ?>">Stock</a>
            <a class="btn btn-outline" href="print.php?id=<?= $product['id'] ?>">Print Label</a>
            <?php if (can('manage_products')): ?>
            <a class="btn btn-outline" href="edit.php?id=<?= $product['id'] ?>">Edit</a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
