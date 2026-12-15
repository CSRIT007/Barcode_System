<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('reports');

$report = trim($_GET['report'] ?? 'pnl');
if (!in_array($report, ['pnl', 'movements', 'products'], true)) {
    $report = 'pnl';
}

$products = loadProducts();
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');
$viewedBy = resolveExportedBy($_GET['exported_by'] ?? null);
$viewedAt = date('d/m/Y-H:i:s');
$company = companyName();
$department = departmentName();

$backQuery = http_build_query(array_filter([
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
    'category' => $categoryFilter,
    'type' => $typeFilter,
], static function ($v) {
    return $v !== '';
}));
$backUrl = 'reports.php' . ($backQuery !== '' ? '?' . $backQuery : '');

if ($report === 'pnl') {
    $pageTitle = 'View Profit & Loss';
    $pnl = profitAndLoss(salesBetween(loadSales(), $dateFrom, $dateTo), $products, $categoryFilter, $dateFrom, $dateTo);
    if ($dateFrom !== '' && $dateTo !== '') {
        $period = $dateFrom . ' to ' . $dateTo;
    } elseif ($dateFrom !== '') {
        $period = 'From ' . $dateFrom;
    } elseif ($dateTo !== '') {
        $period = 'Through ' . $dateTo;
    } else {
        $period = 'All dates';
    }
    $filterSummary = 'Period: ' . $period . ($categoryFilter !== '' ? ' · Category: ' . $categoryFilter : '');
    $title = 'Profit & Loss Reporting';
} elseif ($report === 'movements') {
    $pageTitle = 'View Stock Movements';
    $filtered = filterMovements(loadMovements(), $products, $dateFrom, $dateTo, $typeFilter, $categoryFilter);
    $filterBits = [];
    if ($dateFrom !== '' || $dateTo !== '') {
        $filterBits[] = 'Date: ' . ($dateFrom !== '' ? $dateFrom : 'any') . ' to ' . ($dateTo !== '' ? $dateTo : 'any');
    }
    if ($typeFilter !== '') {
        $filterBits[] = 'Type: ' . movementTypeLabel($typeFilter);
    }
    if ($categoryFilter !== '') {
        $filterBits[] = 'Category: ' . $categoryFilter;
    }
    $filterSummary = $filterBits ? implode(' · ', $filterBits) : 'All movements';
    $title = 'Stock Movement Activity Report';
} else {
    $pageTitle = 'View Inventory';
    if ($categoryFilter !== '') {
        $products = filterByCategory($products, $categoryFilter);
    }
    $filterSummary = $categoryFilter !== '' ? 'Category: ' . $categoryFilter : 'All products';
    $title = $categoryFilter !== '' ? 'Inventory Status Reporting — ' . $categoryFilter : 'Inventory Status Reporting';
}

$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>
<style>
    .report-view-head { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; align-items: flex-start; margin-bottom: 16px; }
    .report-view-head h2 { margin: 0 0 4px; }
    .report-view-meta { color: var(--muted); font-size: 0.88rem; }
    .report-view-meta strong { color: var(--text); }
    .report-view .money { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .report-view .section { margin: 20px 0 8px; font-size: 1.02rem; }
    .report-view .pl-statement { width: 100%; max-width: 560px; margin-bottom: 8px; }
    .report-view .pl-statement td { padding: 8px 0; }
    .report-view .pl-statement tr.subtotal td { font-weight: 700; border-top: 1px solid var(--border-strong); }
    @media print {
        .app-sidebar, .app-topbar, .no-print, footer.site-footer { display: none !important; }
        .app-shell { margin: 0 !important; padding: 0 !important; }
        main { margin: 0; max-width: none; padding: 0; }
        .card { border: none; box-shadow: none; }
    }
</style>

<div class="card report-view">
    <div class="report-view-head">
        <div>
            <h2><?= e($title) ?></h2>
            <div class="report-view-meta"><?= e($company) ?><?= $department !== '' ? ' · ' . e($department) : '' ?></div>
            <div class="report-view-meta"><?= e($filterSummary) ?></div>
            <div class="report-view-meta" style="margin-top:6px;">Viewed by <strong><?= e($viewedBy) ?></strong> · <?= e($viewedAt) ?></div>
        </div>
        <div class="toolbar no-print" style="margin:0;">
            <a class="btn btn-outline" href="<?= e($backUrl) ?>">Back</a>
            <button class="btn btn-outline" type="button" onclick="window.print()">Print</button>
        </div>
    </div>

<?php if ($report === 'pnl'): ?>
    <h3 class="section">Statement</h3>
    <table class="pl-statement">
        <tbody>
        <?php
        $statement = [
            ['Gross sales', $pnl['gross_sales'], false],
            ['Less: discounts', $pnl['discounts'], false],
            ['Net sales', $pnl['net_sales'], true],
            ['Less: cost of goods sold', $pnl['cogs'], false],
            ['Gross profit', $pnl['gross_profit'], true],
            ['Less: operating expenses', $pnl['expenses'], false],
            [$pnl['net_profit'] < 0 ? 'Net loss' : 'Net profit', $pnl['net_profit'], true],
            ['Tax collected (not profit)', $pnl['tax_collected'], false],
        ];
        foreach ($statement as [$label, $amount, $bold]):
        ?>
            <tr class="<?= $bold ? 'subtotal' : '' ?>">
                <td><?= e($label) ?></td>
                <td class="money">$<?= number_format($amount, 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h3 class="section">Profit by Category</h3>
    <?php if (!$pnl['by_category']): ?>
        <p style="color:var(--muted);">No sales in this period.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Category</th><th>Qty sold</th><th>Sales</th><th>Discount</th><th>Cost</th><th>Profit</th></tr></thead>
        <tbody>
        <?php foreach ($pnl['by_category'] as $row): ?>
            <tr>
                <td><?= e($row['category']) ?></td>
                <td><?= (int) $row['quantity'] ?></td>
                <td class="money">$<?= number_format($row['sales'], 2) ?></td>
                <td class="money">$<?= number_format($row['discount'], 2) ?></td>
                <td class="money">$<?= number_format($row['cost'], 2) ?></td>
                <td class="money">$<?= number_format($row['profit'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <h3 class="section">Profit by Product</h3>
    <?php if (!$pnl['by_product']): ?>
        <p style="color:var(--muted);">No sales in this period.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Code</th><th>Product</th><th>Category</th><th>Qty sold</th><th>Sales</th><th>Discount</th><th>Cost</th><th>Profit</th></tr></thead>
        <tbody>
        <?php foreach ($pnl['by_product'] as $row): ?>
            <tr>
                <td><code class="code"><?= e($row['code']) ?></code></td>
                <td><?= e($row['name']) ?></td>
                <td><?= e($row['category']) ?></td>
                <td><?= (int) $row['quantity'] ?></td>
                <td class="money">$<?= number_format($row['sales'], 2) ?></td>
                <td class="money">$<?= number_format($row['discount'], 2) ?></td>
                <td class="money">$<?= number_format($row['cost'], 2) ?></td>
                <td class="money">$<?= number_format($row['profit'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

<?php elseif ($report === 'movements'): ?>
    <?php if (!$filtered): ?>
        <p style="color:var(--muted);">No stock movements match this filter.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Date</th><th>Code</th><th>Product</th><th>Type</th><th>Change</th><th>Resulting Qty</th><th>User</th><th>Note</th></tr></thead>
        <tbody>
        <?php foreach ($filtered as $m): ?>
            <tr>
                <td><?= e($m['created_at']) ?></td>
                <td><code class="code"><?= e($m['product_code']) ?></code></td>
                <td><?= e($m['product_name']) ?></td>
                <td><?= e(movementTypeLabel($m['type'])) ?></td>
                <td style="color:<?= $m['change'] >= 0 ? 'var(--success-text)' : 'var(--danger)' ?>; font-weight:600;"><?= $m['change'] >= 0 ? '+' : '' ?><?= (int) $m['change'] ?></td>
                <td><?= (int) $m['quantity_after'] ?></td>
                <td><?= e($m['user']) ?></td>
                <td><?= e($m['note']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

<?php else: ?>
    <?php if (!$products): ?>
        <p style="color:var(--muted);">No products match this filter.</p>
    <?php else: ?>
    <table>
        <thead>
        <tr>
            <th>ID</th><th>Code</th><th>Name</th><th>Model</th><th>Category</th><th>Supplier</th>
            <th>Unit</th><th>Purchase</th><th>Sale</th><th>Qty</th><th>Reorder</th><th>Created</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($products as $product): ?>
            <tr>
                <td><?= (int) $product['id'] ?></td>
                <td><code class="code"><?= e($product['code']) ?></code></td>
                <td><?= e($product['name']) ?></td>
                <td><?= e($product['model'] ?? '') ?></td>
                <td><?= e($product['category']) ?></td>
                <td><?= e($product['supplier'] ?? '') ?></td>
                <td><?= e($product['unit'] ?? 'pcs') ?></td>
                <td class="money">$<?= number_format(productCost($product), 2) ?></td>
                <td class="money">$<?= number_format($product['price'], 2) ?></td>
                <td><?= (int) $product['quantity'] ?></td>
                <td><?= productReorderLevel($product) ?></td>
                <td><?= e($product['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
