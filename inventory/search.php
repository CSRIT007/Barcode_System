<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requireLogin();

$q = trim((string) ($_GET['q'] ?? ''));
$found = $q === '' ? ['products' => [], 'sales' => [], 'customers' => []] : globalSearch($q, isset($_GET['ajax']) ? 6 : 20);
$products = $found['products'];
$sales = $found['sales'];
$customers = $found['customers'];
$total = count($products) + count($customers) + count($sales);

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');
    $rows = [];
    foreach ($products as $product) {
        $code = (string) ($product['code'] ?? '');
        $href = canViewPage('sale')
            ? 'sale.php?code=' . rawurlencode($code)
            : 'add.php?q=' . rawurlencode($code);
        $rows[] = [
            'group' => 'Product',
            'title' => (string) ($product['name'] ?? ''),
            'hint' => $code . ' · $' . number_format((float) ($product['price'] ?? 0), 2),
            'href' => $href,
        ];
    }
    foreach ($sales as $sale) {
        $rows[] = [
            'group' => 'Sale',
            'title' => (string) ($sale['invoice_no'] ?? ''),
            'hint' => (string) ($sale['created_at'] ?? '') . ' · $' . number_format((float) ($sale['total'] ?? 0), 2),
            'href' => 'receipt.php?id=' . (int) ($sale['id'] ?? 0),
        ];
    }
    foreach ($customers as $customer) {
        $name = (string) ($customer['name'] ?? '');
        $rows[] = [
            'group' => 'Customer',
            'title' => $name,
            'hint' => customerCode((int) ($customer['id'] ?? 0)) . ' · ' . (string) ($customer['phone'] ?? ''),
            'href' => 'customers.php?q=' . rawurlencode($name),
        ];
    }
    echo json_encode(['q' => $q, 'results' => $rows], JSON_UNESCAPED_UNICODE);
    exit;
}
$pageTitle = $q !== '' ? 'Search' : 'Search';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>
<style>
    .find-page { max-width: 1100px; margin: 0 auto; }
    .find-hero { margin-bottom: 16px; }
    .find-hero h2 { margin: 0; font-size: 1.4rem; }
    .find-hero p { margin: 6px 0 0; color: var(--muted); font-size: 0.9rem; }
    .find-card { padding: 0; overflow: hidden; border-radius: 14px; box-shadow: 0 10px 28px rgba(20, 22, 28, 0.06); margin-bottom: 16px; }
    .find-card h3 {
        margin: 0; padding: 14px 16px; font-size: 0.95rem; border-bottom: 1px solid var(--border);
        display: flex; align-items: center; justify-content: space-between;
    }
    .find-card h3 span { color: var(--muted); font-weight: 600; font-size: 0.78rem; }
    .find-table { width: 100%; border-collapse: separate; border-spacing: 0; }
    .find-table th {
        text-align: left; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.06em;
        text-transform: uppercase; color: var(--muted); background: var(--bg);
        border-bottom: 1px solid var(--border); padding: 12px 16px; white-space: nowrap;
    }
    .find-table td { padding: 12px 16px; border-bottom: 1px solid var(--border); vertical-align: middle; font-size: 0.92rem; }
    .find-table tr:last-child td { border-bottom: none; }
    .find-table tbody tr:hover td { background: var(--row-hover); }
    .find-empty { padding: 28px 16px; text-align: center; color: var(--muted); }
    .find-name { font-weight: 650; }
    .find-sub { color: var(--muted); font-size: 0.78rem; margin-top: 2px; }
</style>
<div class="find-page">
    <div class="find-hero">
        <h2>Search</h2>
        <?php if ($q === ''): ?>
            <p>Type a product name, barcode, invoice, or customer in the box at the top.</p>
        <?php else: ?>
            <p><?= $total ?> result<?= $total === 1 ? '' : 's' ?> for “<?= e($q) ?>”.</p>
        <?php endif; ?>
    </div>

    <?php if ($q === ''): ?>
        <div class="card find-card"><div class="find-empty">Use the search box in the top bar, then press Enter.</div></div>
    <?php elseif ($total === 0): ?>
        <div class="card find-card"><div class="find-empty">Nothing matched “<?= e($q) ?>”.</div></div>
    <?php else: ?>
        <?php if ($products): ?>
        <div class="card find-card">
            <h3>Products <span><?= count($products) ?></span></h3>
            <table class="find-table">
                <thead><tr><th>Code</th><th>Product</th><th>Category</th><th>Qty</th><th>Price</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><code class="code"><?= e($product['code'] ?? '') ?></code></td>
                        <td>
                            <div class="find-name"><?= e($product['name'] ?? '') ?></div>
                            <?php if (!empty($product['retail_barcode'])): ?>
                                <div class="find-sub"><?= e($product['retail_barcode']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e($product['category'] ?? '') ?></td>
                        <td><?= (int) ($product['quantity'] ?? 0) ?></td>
                        <td>$<?= number_format((float) ($product['price'] ?? 0), 2) ?></td>
                        <td class="actions">
                            <?php if (canViewPage('sale')): ?>
                                <a class="btn btn-outline" href="sale.php?code=<?= urlencode((string) $product['code']) ?>">Sell</a>
                            <?php endif; ?>
                            <a class="btn btn-outline" href="add.php?q=<?= urlencode($q) ?>">Open list</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if ($sales): ?>
        <div class="card find-card">
            <h3>Sales <span><?= count($sales) ?></span></h3>
            <table class="find-table">
                <thead><tr><th>Invoice</th><th>When</th><th>Cashier</th><th>Total</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($sales as $sale): ?>
                    <tr>
                        <td><code class="code"><?= e($sale['invoice_no'] ?? '') ?></code></td>
                        <td><?= e($sale['created_at'] ?? '') ?></td>
                        <td><?= e($sale['user'] ?? '') ?></td>
                        <td>$<?= number_format((float) ($sale['total'] ?? 0), 2) ?></td>
                        <td class="actions">
                            <a class="btn btn-outline" href="receipt.php?id=<?= (int) $sale['id'] ?>">Receipt</a>
                            <a class="btn btn-outline" href="sale.php?tab=return&invoice=<?= urlencode((string) $sale['invoice_no']) ?>">Return</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if ($customers): ?>
        <div class="card find-card">
            <h3>Customers <span><?= count($customers) ?></span></h3>
            <table class="find-table">
                <thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Address</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><?= e(customerCode((int) ($customer['id'] ?? 0))) ?></td>
                        <td><?= e($customer['name'] ?? '') ?></td>
                        <td><?= e($customer['phone'] ?? '') ?></td>
                        <td><?= e($customer['address'] ?? '') ?></td>
                        <td class="actions">
                            <a class="btn btn-outline" href="customers.php?q=<?= urlencode($q) ?>">Open list</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
