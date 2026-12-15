<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('sale');

$sales = loadSales();
$q = trim($_GET['q'] ?? '');
$date = trim($_GET['date'] ?? '');

if ($q !== '') {
    $sales = array_values(array_filter($sales, function ($sale) use ($q) {
        if (stripos($sale['invoice_no'], $q) !== false || stripos($sale['user'], $q) !== false) {
            return true;
        }
        foreach ($sale['items'] as $item) {
            if (stripos($item['name'], $q) !== false || stripos($item['code'], $q) !== false) {
                return true;
            }
        }
        return false;
    }));
}
if ($date !== '') {
    $sales = salesOnDate($sales, $date);
}

usort($sales, function ($a, $b) {
    return strcmp($b['created_at'], $a['created_at']) ?: ($b['id'] <=> $a['id']);
});

$today = summarizeSales(salesOnDate(loadSales(), date('Y-m-d')));
$all = summarizeSales(loadSales());

$pageTitle = 'Sales History';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>

<div class="stats">
    <div class="stat stat-products">
        <div class="label">Today's Sales</div>
        <div class="value"><?= (int) $today['count'] ?></div>
    </div>
    <div class="stat stat-value">
        <div class="label">Today's Revenue</div>
        <div class="value">$<?= number_format($today['total'], 2) ?></div>
    </div>
    <div class="stat stat-categories">
        <div class="label">All Sales</div>
        <div class="value"><?= (int) $all['count'] ?></div>
    </div>
    <div class="stat stat-low">
        <div class="label">All Revenue</div>
        <div class="value">$<?= number_format($all['total'], 2) ?></div>
    </div>
    <?php if (can('view_reports')): ?>
    <div class="stat stat-value">
        <div class="label">Today's Profit</div>
        <div class="value">$<?= number_format($today['profit'], 2) ?></div>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="toolbar" style="justify-content:space-between;">
        <a class="btn btn-outline" href="index.php">Back</a>
        <form class="toolbar" method="get" style="margin:0;">
            <input type="text" name="q" placeholder="Invoice, product, or cashier" value="<?= e($q) ?>">
            <input type="date" name="date" value="<?= e($date) ?>">
            <button class="btn btn-outline" type="submit">Filter</button>
            <a class="btn btn-outline" href="sales.php">Reset</a>
        </form>
        <a class="btn btn-primary" href="sale.php">+ New Sale</a>
    </div>

    <?php if (!$sales): ?>
        <p style="color:var(--muted);">No sales match this filter.</p>
    <?php else: ?>
    <table>
        <thead>
        <tr><th>Date</th><th>Invoice</th><th>Items</th><th>Payment</th><th>Cashier</th><th>Total</th><?php if (can('view_reports')): ?><th>Profit</th><?php endif; ?><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($sales as $sale): ?>
            <tr>
                <td><?= e($sale['created_at']) ?></td>
                <td><code class="code"><?= e($sale['invoice_no']) ?></code></td>
                <td><?= count($sale['items']) ?></td>
                <td><?= e(paymentTypeLabel($sale['payment_type'])) ?></td>
                <td><?= e($sale['user']) ?></td>
                <td>$<?= number_format($sale['total'], 2) ?><?php if (!empty($sale['voided'])): ?> <span class="status-badge status-disabled">Void</span><?php endif; ?></td>
                <?php if (can('view_reports')): ?>
                <td>$<?= number_format(saleProfit($sale), 2) ?></td>
                <?php endif; ?>
                <td>
                    <a class="btn btn-outline" href="receipt.php?id=<?= (int) $sale['id'] ?>">Receipt</a>
                    <?php if (empty($sale['voided'])): ?>
                        <a class="btn btn-outline" href="sale.php?tab=return&invoice=<?= urlencode($sale['invoice_no']) ?>">Return</a>
                        <?php if (userHasPage('sale', 'delete')): ?>
                        <form method="post" action="void.php" style="display:inline;" onsubmit="return confirm('Void this sale and put the remaining stock back?');">
                            <input type="hidden" name="id" value="<?= (int) $sale['id'] ?>">
                            <button class="btn btn-danger" type="submit">Void</button>
                        </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
