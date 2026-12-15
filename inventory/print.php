<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('products');

$products = loadProducts();
$id = (int) ($_GET['id'] ?? 0);
$product = findProductById($products, $id);

if ($product === null) {
    flash('Product not found.', 'error');
    header('Location: index.php');
    exit;
}

$pageTitle = 'Print Label';
require __DIR__ . '/includes/layout_top.php';
?>

<style>
    .label { text-align: center; padding: 40px; }
    .label h2 { margin: 0 0 4px; }
    .label .cat { color: #666; margin-bottom: 20px; }
    .label .price { font-size: 1.4rem; font-weight: 700; margin-top: 16px; }
    @media print {
        .app-sidebar, .app-topbar, .no-print { display: none !important; }
        main { margin: 0; max-width: none; }
        .card { border: none; }
    }
</style>

<div class="card label">
    <h2><?= e($product['name']) ?></h2>
    <div class="cat"><?= e($product['category']) ?></div>
    <img src="barcode.php?code=<?= urlencode(productBarcodeValue($product)) ?>&scale=2" alt="<?= e(productBarcodeValue($product)) ?>">
    <div class="price">$<?= number_format($product['price'], 2) ?></div>
    <div class="no-print" style="margin-top:30px; display:flex; gap:8px; justify-content:center;">
        <button class="btn btn-primary" onclick="window.print()">Print</button>
        <a class="btn btn-outline" href="print_labels.php">Print Many</a>
        <a class="btn btn-outline" href="index.php">Back to Dashboard</a>
    </div>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
