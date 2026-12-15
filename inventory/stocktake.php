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
$wideLayout = true;
$canEditCount = userHasPage('stocktake', 'edit');
require __DIR__ . '/includes/layout_top.php';
?>

<style>
    .st-page { max-width: 1100px; margin: 0 auto; }
    .st-hero { margin-bottom: 16px; }
    .st-hero-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .st-hero h2 { margin: 0; font-size: 1.4rem; }
    .st-hero p { margin: 6px 0 0; color: var(--muted); font-size: 0.9rem; max-width: 64ch; }
    .page-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
    .page-tabs a {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 9px 14px; border-radius: 999px; text-decoration: none;
        border: 1px solid var(--border-strong); color: var(--text); background: var(--surface);
        font-size: 0.9rem; font-weight: 600;
    }
    .page-tabs a.active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .page-tabs a .nav-ico { width: 15px; height: 15px; }
    .st-cta {
        display: flex; align-items: flex-start; gap: 18px; flex-wrap: wrap;
        padding: 22px; margin-bottom: 16px; border-radius: 14px; border: 1px solid var(--border);
        background: linear-gradient(155deg, rgba(47, 111, 237, 0.14) 0%, rgba(47, 111, 237, 0.03) 55%, transparent 80%), var(--surface);
        box-shadow: 0 10px 28px rgba(20, 22, 28, 0.06);
    }
    .st-ico {
        width: 52px; height: 52px; border-radius: 50%; flex: 0 0 52px;
        display: flex; align-items: center; justify-content: center;
        background: var(--primary); color: #fff; box-shadow: 0 6px 14px rgba(47, 111, 237, 0.32);
    }
    .st-ico svg { width: 24px; height: 24px; }
    .st-cta-copy { flex: 1 1 240px; min-width: 0; }
    .st-cta h3 { margin: 0 0 4px; font-size: 1.12rem; }
    .st-cta p { margin: 0; color: var(--muted); font-size: 0.88rem; }
    .st-tools { display: flex; align-items: flex-end; gap: 10px; flex-wrap: wrap; margin-left: auto; }
    .st-tools label { display: block; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); margin-bottom: 4px; }
    .st-tools select, .st-tools input[type=text] {
        height: 38px; box-sizing: border-box; padding: 8px 10px;
        border: 1px solid var(--border-strong); border-radius: 6px;
        background: var(--surface); color: var(--text); font-size: 0.9rem;
    }
    .st-tools select { min-width: 160px; }
    .st-tools input[type=text] { width: 240px; }
    .st-tools .btn, .st-foot .btn {
        height: 38px; min-height: 38px; box-sizing: border-box; padding: 0 16px;
        display: inline-flex; align-items: center; justify-content: center; font-size: 0.9rem; line-height: 1;
    }
    .st-card { padding: 0; overflow: hidden; border-radius: 14px; box-shadow: 0 10px 28px rgba(20, 22, 28, 0.06); }
    .st-card h3 {
        margin: 0; padding: 14px 16px; font-size: 0.95rem; border-bottom: 1px solid var(--border);
        display: flex; align-items: center; justify-content: space-between;
    }
    .st-card h3 span { color: var(--muted); font-weight: 600; font-size: 0.78rem; }
    .st-table { width: 100%; border-collapse: separate; border-spacing: 0; }
    .st-table th {
        text-align: left; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.06em;
        text-transform: uppercase; color: var(--muted); background: var(--bg);
        border-bottom: 1px solid var(--border); padding: 12px 16px; white-space: nowrap;
    }
    .st-table td { padding: 12px 16px; border-bottom: 1px solid var(--border); vertical-align: middle; font-size: 0.92rem; }
    .st-table tr:last-child td { border-bottom: none; }
    .st-table tbody tr:hover td { background: var(--row-hover); }
    .st-table .num { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .st-qty {
        width: 96px; height: 38px; box-sizing: border-box; padding: 8px;
        border: 1px solid var(--border-strong); border-radius: 6px; background: var(--surface); color: var(--text);
    }
    .st-foot { padding: 14px 16px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; }
    .st-empty { padding: 28px 16px; text-align: center; color: var(--muted); }
    .scan-page { max-width: 520px; margin: 0 auto; }
    .scan-card { padding: 22px; text-align: center; border-radius: 14px; }
    .scan-card h3 { margin: 12px 0 2px; }
    .scan-meta { color: var(--muted); margin-bottom: 14px; }
    .scan-facts { width: 100%; text-align: left; }
    .scan-facts td { padding: 8px 4px; border-bottom: 1px solid var(--border); }
    .scan-facts tr:last-child td { border-bottom: none; }
    .scan-facts td:first-child { color: var(--muted); width: 42%; }
    .scan-actions { margin-top: 16px; display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; }
    @media (max-width: 700px) {
        .st-tools { margin-left: 0; width: 100%; }
        .st-tools select, .st-tools input[type=text], .st-tools .btn { width: 100%; }
    }
</style>

<div class="st-page">
    <div class="st-hero">
        <div class="st-hero-top">
            <h2>Stock Count &amp; Scan</h2>
            <a class="btn btn-outline" href="index.php">Back</a>
        </div>
        <p><?= $tab === 'count' ? 'Count the shelf, type what you see, then post. The system records only the difference.' : 'Scan or type a product code to look it up, then sell, adjust stock, or print a label.' ?></p>
    </div>
    <div class="page-tabs">
        <a href="stocktake.php" class="<?= $tab === 'count' ? 'active' : '' ?>"><?= $navIcon('stocktake') ?>Stock Count</a>
        <a href="stocktake.php?tab=scan" class="<?= $tab === 'scan' ? 'active' : '' ?>"><?= $navIcon('scan') ?>Scan</a>
    </div>

<?php if ($tab === 'count'): ?>
    <div class="st-cta">
        <span class="st-ico" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12l2 2 4-4"/></svg>
        </span>
        <div class="st-cta-copy">
            <h3>Count <?= e($warehouse) ?></h3>
            <p><?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?> on this list. Change the warehouse to count another location.</p>
        </div>
        <form class="st-tools" method="get">
            <div>
                <label for="warehouse">Warehouse</label>
                <select id="warehouse" name="warehouse" onchange="this.form.submit()">
                    <?php foreach (warehouseNames() as $name): ?>
                        <option value="<?= e($name) ?>" <?= $name === $warehouse ? 'selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
    <?php if ($error !== ''): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="card st-card">
        <input type="hidden" name="warehouse" value="<?= e($warehouse) ?>">
        <h3>Shelf count <span><?= e($warehouse) ?></span></h3>
        <?php if (!$products): ?>
            <div class="st-empty">No products to count yet.</div>
        <?php else: ?>
        <table class="st-table">
            <thead><tr><th>Code</th><th>Product</th><th class="num">System qty</th><th class="num">Counted qty</th></tr></thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <?php $system = productWarehouseQty($product, $warehouse); ?>
                <tr>
                    <td><code class="code"><?= e(productBarcodeValue($product)) ?></code></td>
                    <td><?= e($product['name']) ?></td>
                    <td class="num"><?= $system ?></td>
                    <td class="num"><input class="st-qty" type="number" name="counted[<?= (int) $product['id'] ?>]" min="0" value="<?= $system ?>"></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($canEditCount): ?>
        <div class="st-foot"><button class="btn btn-primary" type="submit">Post count</button></div>
        <?php endif; ?>
        <?php endif; ?>
    </form>
<?php else: ?>
<div class="scan-page">
    <div class="st-cta">
        <span class="st-ico" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 12h10"/></svg>
        </span>
        <div class="st-cta-copy">
            <h3>Scan a barcode</h3>
            <p>Type or paste a product code such as PRD000001.</p>
        </div>
        <form class="st-tools" method="get">
            <input type="hidden" name="tab" value="scan">
            <div>
                <label for="code">Product code</label>
                <input type="text" id="code" name="code" placeholder="PRD000001" value="<?= e($code) ?>" autofocus>
            </div>
            <button class="btn btn-primary" type="submit">Look Up</button>
        </form>
    </div>

<?php if ($notFound): ?>
    <div class="card st-card"><div class="st-empty">No product matches code <code class="code"><?= e($code) ?></code>.</div></div>
<?php elseif ($product): ?>
    <div class="card scan-card">
        <div class="barcode-thumb" style="display:inline-block;">
            <img src="barcode.php?code=<?= urlencode(productBarcodeValue($product)) ?>&scale=1.2" alt="<?= e(productBarcodeValue($product)) ?>">
        </div>
        <h3><?= e($product['name']) ?></h3>
        <div class="scan-meta"><?= e($product['category']) ?></div>
        <table class="scan-facts">
            <tr><td>Code</td><td><code class="code"><?= e($product['code']) ?></code></td></tr>
            <?php if (!empty($product['model'])): ?>
            <tr><td>Model</td><td><?= e($product['model']) ?></td></tr>
            <?php endif; ?>
            <?php if (can('view_reports')): ?>
            <tr><td>Purchase price</td><td>$<?= number_format(productCost($product), 2) ?></td></tr>
            <?php endif; ?>
            <tr><td>Sale price</td><td>$<?= number_format($product['price'], 2) ?></td></tr>
            <?php $isLow = $product['quantity'] <= productReorderLevel($product); ?>
            <tr><td>Quantity</td><td style="<?= $isLow ? 'color:var(--danger); font-weight:600;' : '' ?>"><?= (int) $product['quantity'] ?> <?= e($product['unit'] ?? 'pcs') ?><?= $isLow ? ' (low stock)' : '' ?></td></tr>
            <?php if (!empty($product['supplier'])): ?>
            <tr><td>Supplier</td><td><?= e($product['supplier']) ?></td></tr>
            <?php endif; ?>
        </table>
        <?php if (!empty($product['description'])): ?>
            <p style="color:var(--muted); margin-top:12px; text-align:left;"><?= e($product['description']) ?></p>
        <?php endif; ?>
        <div class="scan-actions">
            <a class="btn btn-primary" href="sale.php?code=<?= urlencode($product['code']) ?>">Sell</a>
            <a class="btn btn-outline" href="adjust_stock.php?id=<?= $product['id'] ?>">Stock</a>
            <a class="btn btn-outline" href="print.php?id=<?= $product['id'] ?>">Print Label</a>
            <?php if (can('manage_products')): ?>
            <a class="btn btn-outline" href="edit.php?id=<?= $product['id'] ?>">Edit</a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
</div>
<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
