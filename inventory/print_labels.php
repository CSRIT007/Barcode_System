<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('products');

$products = loadProducts();
usort($products, function ($a, $b) {
    return strcasecmp($a['name'], $b['name']);
});

if (isset($_GET['sheet'])) {
    $job = $_SESSION['label_job'] ?? [];
    if (!$job) {
        flash('Choose at least one product to print.', 'error');
        header('Location: print_labels.php');
        exit;
    }
    $pageTitle = 'Print Labels';
    require __DIR__ . '/includes/layout_top.php';
    ?>
    <style>
        .label-sheet { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
        .label-card { border: 1px dashed var(--border-strong); border-radius: 8px; text-align: center; padding: 12px 8px; background: var(--surface); break-inside: avoid; }
        .label-card h3 { margin: 0 0 4px; font-size: 0.95rem; }
        .label-card .price { font-weight: 700; margin-top: 6px; }
        @media (max-width: 800px) { .label-sheet { grid-template-columns: 1fr 1fr; } }
        @media print {
            .app-sidebar, .app-topbar, footer.site-footer, .no-print { display: none !important; }
            main { margin: 0; max-width: none; padding: 0; }
            .label-card { border-color: #ccc; }
        }
    </style>
    <div class="no-print toolbar">
        <button class="btn btn-primary" type="button" onclick="window.print()">Print</button>
        <a class="btn btn-outline" href="print_labels.php">Choose Again</a>
    </div>
    <div class="label-sheet">
        <?php foreach ($job as $label): ?>
            <?php for ($copy = 0; $copy < (int) $label['copies']; $copy++): ?>
                <div class="label-card">
                    <h3><?= e($label['name']) ?></h3>
                    <div style="color:var(--muted); font-size:0.85rem;"><?= e($label['category']) ?></div>
                    <img src="barcode.php?code=<?= urlencode($label['barcode'] ?? $label['code']) ?>&scale=1.1" alt="<?= e($label['barcode'] ?? $label['code']) ?>">
                    <div class="price">$<?= number_format($label['price'], 2) ?></div>
                </div>
            <?php endfor; ?>
        <?php endforeach; ?>
    </div>
    <?php
    require __DIR__ . '/includes/layout_bottom.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ids = array_map('intval', $_POST['ids'] ?? []);
    $copies = $_POST['copies'] ?? [];
    $job = [];
    foreach ($products as $product) {
        if (!in_array((int) $product['id'], $ids, true)) {
            continue;
        }
        $count = (int) ($copies[$product['id']] ?? 1);
        $count = max(1, min(50, $count));
        $job[] = [
            'name' => $product['name'],
            'category' => $product['category'],
            'code' => $product['code'],
            'barcode' => productBarcodeValue($product),
            'price' => (float) $product['price'],
            'copies' => $count,
        ];
    }
    if (!$job) {
        flash('Choose at least one product to print.', 'error');
        header('Location: print_labels.php');
        exit;
    }
    $_SESSION['label_job'] = $job;
    header('Location: print_labels.php?sheet=1');
    exit;
}

$pageTitle = 'Print Labels';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>

<div class="card">
    <h2 style="margin-top:0;">Print Barcode Labels</h2>
    <p style="color:var(--muted); margin-top:-8px;">Choose products and how many copies of each label to print.</p>
    <?php if (!$products): ?>
        <p>No products yet.</p>
    <?php else: ?>
    <form method="post">
        <table>
            <thead>
            <tr>
                <th><input type="checkbox" id="check-all" aria-label="Select all"></th>
                <th>Code</th>
                <th>Name</th>
                <th>Category</th>
                <th>Sale Price</th>
                <th>Copies</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><input type="checkbox" name="ids[]" value="<?= (int) $product['id'] ?>"></td>
                    <td><code class="code"><?= e($product['code']) ?></code></td>
                    <td><?= e($product['name']) ?></td>
                    <td><?= e($product['category']) ?></td>
                    <td>$<?= number_format($product['price'], 2) ?></td>
                    <td><input type="number" name="copies[<?= (int) $product['id'] ?>]" value="1" min="1" max="50" style="width:80px; padding:6px; border:1px solid var(--border-strong); border-radius:6px; background:var(--surface); color:var(--text);"></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="toolbar" style="margin-top:16px;">
            <button class="btn btn-primary" type="submit">Print Selected</button>
            <a class="btn btn-outline" href="index.php">Back</a>
        </div>
    </form>
    <?php endif; ?>
</div>
<script>
    var all = document.getElementById('check-all');
    if (all) {
        all.addEventListener('change', function () {
            document.querySelectorAll('input[name="ids[]"]').forEach(function (box) {
                box.checked = all.checked;
            });
        });
    }
</script>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
