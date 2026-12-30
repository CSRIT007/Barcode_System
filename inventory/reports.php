<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('reports');

$products = loadProducts();
$categories = getCategories($products);

$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');

// Category + Top-value + Low-stock: filtered by category only (they're a live snapshot,
// not time series, so a date range doesn't have a clean meaning here).
$scopedProducts = $categoryFilter !== '' ? filterByCategory($products, $categoryFilter) : $products;

$categoryStats = array_map(function ($category) use ($products) {
    $items = filterByCategory($products, $category);
    return [
        'category' => $category,
        'count' => count($items),
        'quantity' => array_sum(array_column($items, 'quantity')),
        'value' => array_sum(array_map(function ($p) {
            return $p['price'] * $p['quantity'];
        }, $items)),
    ];
}, $categories);

usort($categoryStats, function ($a, $b) {
    return $b['value'] <=> $a['value'];
});

$byValue = $scopedProducts;
usort($byValue, function ($a, $b) {
    return ($b['price'] * $b['quantity']) <=> ($a['price'] * $a['quantity']);
});
$topValue = array_slice($byValue, 0, 5);

$lowStock = lowStockProducts($scopedProducts);
usort($lowStock, function ($a, $b) {
    return $a['quantity'] <=> $b['quantity'];
});

$totalValue = totalInventoryValue($products);
$allSales = loadSales();
$todaySaleSummary = summarizeSales(salesOnDate($allSales, date('Y-m-d')));
$allSaleSummary = summarizeSales($allSales);
$pnlSales = salesBetween($allSales, $dateFrom, $dateTo);
$pnl = profitAndLoss($pnlSales, $products, $categoryFilter, $dateFrom, $dateTo);
if ($dateFrom !== '' && $dateTo !== '') {
    $pnlPeriod = $dateFrom . ' to ' . $dateTo;
} elseif ($dateFrom !== '') {
    $pnlPeriod = 'From ' . $dateFrom;
} elseif ($dateTo !== '') {
    $pnlPeriod = 'Through ' . $dateTo;
} else {
    $pnlPeriod = 'All dates';
}
$salesWeek = salesLastDays($allSales, 7);
$salesWeekMax = 0.0;
foreach ($salesWeek as $day) {
    $salesWeekMax = max($salesWeekMax, $day['total']);
}

// Stock Movement Activity: the one genuinely time-series report, so this is where
// date range + type + category filtering actually applies.
$movements = loadMovements();
$filteredMovements = filterMovements($movements, $products, $dateFrom, $dateTo, $typeFilter, $categoryFilter);

$totalIn = array_sum(array_map(function ($m) {
    return $m['change'] > 0 ? $m['change'] : 0;
}, $filteredMovements));
$totalOut = array_sum(array_map(function ($m) {
    return $m['change'] < 0 ? -$m['change'] : 0;
}, $filteredMovements));
$netChange = $totalIn - $totalOut;

$hasFilters = $dateFrom !== '' || $dateTo !== '' || $categoryFilter !== '' || $typeFilter !== '';
$taxRateDefault = defaultTaxRate();
$taxEffective = $pnl['net_sales'] > 0.004
    ? round(((float) $pnl['tax_collected']) / $pnl['net_sales'] * 100, 2)
    : 0.0;

$pageTitle = 'Reports';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>

<div class="stats">
    <div class="stat stat-products">
        <span class="icon-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8l9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/></svg></span>
        <div class="label">Total Products</div>
        <div class="value"><?= count($products) ?></div>
    </div>
    <div class="stat stat-value">
        <span class="icon-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v10M9.5 9.5c0-1.1 1.1-2 2.5-2s2.5.7 2.5 1.8-1 1.7-2.5 2-2.5.9-2.5 2 1.1 1.8 2.5 1.8 2.5-.9 2.5-2"/></svg></span>
        <div class="label">Inventory Value</div>
        <div class="value">$<?= number_format($totalValue, 2) ?></div>
    </div>
    <div class="stat stat-low">
        <span class="icon-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg></span>
        <div class="label">Low Stock</div>
        <div class="value"><?= count($lowStock) ?></div>
    </div>
</div>

<style>
    .chart { display: flex; align-items: flex-end; gap: 12px; height: 180px; padding-top: 8px; }
    .chart-col { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; min-width: 0; }
    .chart-value { font-size: 0.75rem; color: var(--muted); margin-bottom: 6px; }
    .chart-bar { width: 100%; max-width: 48px; background: var(--primary); border-radius: 6px 6px 0 0; min-height: 4px; }
    .chart-label { margin-top: 6px; font-size: 0.78rem; color: var(--muted); }
    .report-filters input[type=date],
    .report-filters select,
    select[name=exported_by] {
        width: 220px;
        min-width: 220px;
        height: 38px;
        box-sizing: border-box;
        padding: 8px;
        border: 1px solid var(--border-strong);
        border-radius: 6px;
        font-size: 0.9rem;
        background: var(--surface);
        color: var(--text);
    }
    .report-filters .btn {
        height: 38px;
        min-height: 38px;
        box-sizing: border-box;
        padding: 0 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        line-height: 1;
    }
</style>

<div class="card">
    <div class="toolbar" style="justify-content:space-between; margin-bottom:8px;">
        <h2 style="margin:0;">Sales</h2>
        <span style="display:flex; gap:8px;">
            <a class="btn btn-outline" href="index.php">Back</a>
            <a class="btn btn-outline" href="sales.php">Sales History</a>
        </span>
    </div>
    <div class="stats">
        <div class="stat stat-products">
            <div class="label">Today's Sales</div>
            <div class="value"><?= (int) $todaySaleSummary['count'] ?></div>
        </div>
        <div class="stat stat-value">
            <div class="label">Today's Revenue</div>
            <div class="value">$<?= number_format($todaySaleSummary['total'], 2) ?></div>
        </div>
        <div class="stat stat-categories">
            <div class="label">All Revenue</div>
            <div class="value">$<?= number_format($allSaleSummary['total'], 2) ?></div>
        </div>
        <div class="stat stat-low">
            <div class="label">Today's Profit</div>
            <div class="value">$<?= number_format($todaySaleSummary['profit'], 2) ?></div>
        </div>
    </div>
    <h3 style="margin:8px 0;">Last 7 Days</h3>
    <div class="chart">
        <?php foreach ($salesWeek as $day): ?>
            <?php $height = $salesWeekMax > 0 ? max(4, (int) round($day['total'] / $salesWeekMax * 120)) : 4; ?>
            <div class="chart-col">
                <div class="chart-value">$<?= number_format($day['total'], 0) ?></div>
                <div class="chart-bar" style="height:<?= $height ?>px;" title="<?= (int) $day['count'] ?> sale<?= $day['count'] === 1 ? '' : 's' ?>"></div>
                <div class="chart-label"><?= e(date('D', strtotime($day['date']))) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <h2 style="margin-top:0;">Filters</h2>
    <form class="toolbar report-filters" method="get" style="align-items:flex-end;">
        <div>
            <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:4px;">Date From</label>
            <input type="date" name="date_from" value="<?= e($dateFrom) ?>">
        </div>
        <div>
            <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:4px;">Date To</label>
            <input type="date" name="date_to" value="<?= e($dateTo) ?>">
        </div>
        <div>
            <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:4px;">Category</label>
            <select name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $cat === $categoryFilter ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:4px;">Movement Type</label>
            <select name="type">
                <option value="">All types</option>
                <?php foreach (['initial', 'in', 'out', 'sale', 'return', 'receive', 'void', 'stocktake', 'damaged', 'correction'] as $t): ?>
                    <option value="<?= e($t) ?>" <?= $t === $typeFilter ? 'selected' : '' ?>><?= e(movementTypeLabel($t)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-outline" type="submit">Apply</button>
        <a class="btn btn-outline" href="reports.php">Reset</a>
    </form>
    <p style="color:var(--muted); font-size:0.8rem; margin:10px 0 0;">Date range applies to Profit &amp; Loss and Stock Movement Activity. Category applies to Profit &amp; Loss, Top Products, Low Stock, and Movement Activity. Movement type applies to Stock Movement Activity.</p>
</div>

<div class="card">
    <h2 style="margin-top:0;">Profit &amp; Loss</h2>
    <form class="toolbar report-filters" method="get" action="reports.php" style="align-items:flex-end;">
        <div>
            <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:4px;">Date From</label>
            <input type="date" name="date_from" value="<?= e($dateFrom) ?>">
        </div>
        <div>
            <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:4px;">Date To</label>
            <input type="date" name="date_to" value="<?= e($dateTo) ?>">
        </div>
        <div>
            <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:4px;">Category</label>
            <select name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $cat === $categoryFilter ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <input type="hidden" name="type" value="<?= e($typeFilter) ?>">
        <button class="btn btn-outline" type="submit">Apply</button>
        <select name="exported_by" title="Viewed / exported by">
            <?php foreach (exportUserOptions() as $user): ?>
                <option value="<?= e($user) ?>" <?= $user === currentUser() ? 'selected' : '' ?>><?= e($user) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline" type="submit" formaction="report_view.php" name="report" value="pnl">View</button>
        <button class="btn btn-outline" type="submit" formaction="export_pnl.php">Export Excel</button>
    </form>
    <p style="margin-top:0; color:var(--muted);"><?= e(companyName()) ?> · <?= e($pnlPeriod) ?><?= $categoryFilter !== '' ? ' · ' . e($categoryFilter) : '' ?> · <?= (int) $pnl['invoices'] ?> invoice<?= $pnl['invoices'] === 1 ? '' : 's' ?></p>
    <div class="stats">
        <div class="stat stat-products">
            <div class="label">Net Sales</div>
            <div class="value">$<?= number_format($pnl['net_sales'], 2) ?></div>
        </div>
        <div class="stat stat-low">
            <div class="label">Cost of Goods Sold</div>
            <div class="value">$<?= number_format($pnl['cogs'], 2) ?></div>
        </div>
        <div class="stat stat-value">
            <div class="label"><?= $pnl['net_profit'] < 0 ? 'Net Loss' : 'Net Profit' ?></div>
            <div class="value">$<?= number_format($pnl['net_profit'], 2) ?></div>
        </div>
        <div class="stat stat-categories">
            <div class="label">Tax Collected</div>
            <div class="value">$<?= number_format($pnl['tax_collected'], 2) ?></div>
        </div>
    </div>
    <div class="pl-with-tax">
        <section class="pl-panel" aria-label="Gross sales">
            <div class="pl-panel-head">
                <div class="label">Gross sales</div>
                <div class="value">$<?= number_format($pnl['gross_sales'], 2) ?></div>
            </div>
            <table class="pl-statement">
                <tbody>
                    <tr>
                        <td>Less: discounts</td>
                        <td class="amt">$<?= number_format($pnl['discounts'], 2) ?></td>
                    </tr>
                    <tr class="subtotal">
                        <td>Net sales</td>
                        <td class="amt">$<?= number_format($pnl['net_sales'], 2) ?></td>
                    </tr>
                    <tr>
                        <td>Less: cost of goods sold</td>
                        <td class="amt">$<?= number_format($pnl['cogs'], 2) ?></td>
                    </tr>
                    <tr class="subtotal">
                        <td>Gross profit</td>
                        <td class="amt">$<?= number_format($pnl['gross_profit'], 2) ?></td>
                    </tr>
                    <tr>
                        <td>Less: operating expenses</td>
                        <td class="amt">$<?= number_format($pnl['expenses'], 2) ?></td>
                    </tr>
                    <tr class="result">
                        <td><?= $pnl['net_profit'] < 0 ? 'Net loss' : 'Net profit' ?></td>
                        <td class="amt <?= $pnl['net_profit'] < 0 ? 'pl-loss' : 'pl-gain' ?>">$<?= number_format($pnl['net_profit'], 2) ?></td>
                    </tr>
                </tbody>
            </table>
            <p>Profit after discounts, cost, and expenses. Tax is not included.</p>
        </section>
        <section class="tax-panel" aria-label="Tax collected">
            <div class="tax-panel-head">
                <div class="label">Tax collected</div>
                <div class="value">$<?= number_format($pnl['tax_collected'], 2) ?></div>
            </div>
            <table>
                <tbody>
                    <tr>
                        <td>Tax on sales</td>
                        <td class="amt">$<?= number_format((float) ($pnl['tax_on_sales'] ?? 0), 2) ?></td>
                    </tr>
                    <tr>
                        <td>Less: tax refunded</td>
                        <td class="amt">$<?= number_format((float) ($pnl['tax_refunded'] ?? 0), 2) ?></td>
                    </tr>
                    <tr class="subtotal">
                        <td>Net tax collected</td>
                        <td class="amt">$<?= number_format($pnl['tax_collected'], 2) ?></td>
                    </tr>
                    <tr>
                        <td>Taxable sales (net)</td>
                        <td class="amt">$<?= number_format($pnl['net_sales'], 2) ?></td>
                    </tr>
                    <tr>
                        <td>Invoices with tax</td>
                        <td class="amt"><?= (int) ($pnl['tax_invoices'] ?? 0) ?> / <?= (int) $pnl['invoices'] ?></td>
                    </tr>
                    <tr>
                        <td>Shop default rate</td>
                        <td class="amt"><?= number_format($taxRateDefault, 2) ?>%</td>
                    </tr>
                    <tr>
                        <td>Effective rate</td>
                        <td class="amt"><?= number_format($taxEffective, 2) ?>%</td>
                    </tr>
                </tbody>
            </table>
            <p>Tax is added at checkout and kept out of profit. It is money held for tax, not shop earnings.</p>
        </section>
    </div>
    <p style="color:var(--muted); font-size:0.8rem;">Operating expenses come from the Expenses page.<?php if ($pnl['missing_cost'] > 0): ?> <?= (int) $pnl['missing_cost'] ?> older sale line<?= $pnl['missing_cost'] === 1 ? '' : 's' ?> <?= $pnl['missing_cost'] === 1 ? 'has' : 'have' ?> no purchase price, so that cost is counted as $0.<?php endif; ?></p>
    <?php if (!empty($pnl['expense_lines'])): ?>
    <table>
        <thead><tr><th>Date &amp; time</th><th>Expense</th><th>Amount</th><th>Payment</th><th>Note</th></tr></thead>
        <tbody>
        <?php foreach ($pnl['expense_lines'] as $expense): ?>
            <?php $spentOn = (string) ($expense['spent_on'] ?? ''); ?>
            <tr>
                <td><?= e(strlen($spentOn) >= 16 ? $spentOn : (string) ($expense['created_at'] ?? $spentOn)) ?></td>
                <td><?= e($expense['category'] ?? '') ?></td>
                <td class="amt">$<?= number_format((float) ($expense['amount'] ?? 0), 2) ?></td>
                <td><?= e(function_exists('expensePaymentLabel') ? expensePaymentLabel($expense) : ($expense['payment_type'] ?? '')) ?></td>
                <td><?= e($expense['note'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <h3 style="margin-bottom:8px;">Profit by Category</h3>
    <?php if (!$pnl['by_category']): ?>
        <p style="color:var(--muted);">No sales in this period.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Category</th><th>Qty Sold</th><th>Sales</th><th>Discount</th><th>Cost</th><th>Profit</th></tr></thead>
        <tbody>
        <?php foreach ($pnl['by_category'] as $row): ?>
            <tr>
                <td><?= e($row['category']) ?></td>
                <td><?= (int) $row['quantity'] ?></td>
                <td>$<?= number_format($row['sales'], 2) ?></td>
                <td>$<?= number_format($row['discount'], 2) ?></td>
                <td>$<?= number_format($row['cost'], 2) ?></td>
                <td style="color:<?= $row['profit'] < 0 ? 'var(--danger)' : 'var(--success-text)' ?>; font-weight:600;">$<?= number_format($row['profit'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <h3 style="margin:18px 0 8px;">Profit by Product</h3>
    <?php if (!$pnl['by_product']): ?>
        <p style="color:var(--muted);">No sales in this period.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Code</th><th>Product</th><th>Category</th><th>Qty Sold</th><th>Sales</th><th>Discount</th><th>Cost</th><th>Profit</th></tr></thead>
        <tbody>
        <?php foreach ($pnl['by_product'] as $row): ?>
            <tr>
                <td><code class="code"><?= e($row['code']) ?></code></td>
                <td><?= e($row['name']) ?></td>
                <td><?= e($row['category']) ?></td>
                <td><?= (int) $row['quantity'] ?></td>
                <td>$<?= number_format($row['sales'], 2) ?></td>
                <td>$<?= number_format($row['discount'], 2) ?></td>
                <td>$<?= number_format($row['cost'], 2) ?></td>
                <td style="color:<?= $row['profit'] < 0 ? 'var(--danger)' : 'var(--success-text)' ?>; font-weight:600;">$<?= number_format($row['profit'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<style>
    .pl-with-tax {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        align-items: stretch;
        margin-bottom: 12px;
    }
    .pl-panel,
    .tax-panel {
        display: flex;
        flex-direction: column;
        min-width: 0;
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 16px 18px 12px;
    }
    .pl-panel {
        background:
            linear-gradient(155deg, rgba(47, 111, 237, 0.14) 0%, rgba(47, 111, 237, 0.03) 55%, transparent 80%),
            var(--surface);
    }
    .tax-panel {
        background:
            linear-gradient(155deg, rgba(139, 92, 246, 0.14) 0%, rgba(139, 92, 246, 0.03) 55%, transparent 80%),
            var(--surface);
    }
    .pl-panel-head,
    .tax-panel-head { margin-bottom: 10px; }
    .pl-panel-head .label,
    .tax-panel-head .label {
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--muted);
    }
    .pl-panel-head .value,
    .tax-panel-head .value {
        font-size: 1.35rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.03em;
        margin-top: 2px;
    }
    .pl-panel-head .value { color: var(--primary); }
    .tax-panel-head .value { color: var(--accent-purple); }
    .pl-statement { width: 100%; max-width: none; margin: 0; }
    .pl-statement td { padding: 7px 0; }
    .pl-statement td:first-child { padding-right: 16px; }
    .pl-statement td.amt {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
        width: 1%;
    }
    .pl-statement tr.subtotal td { font-weight: 700; border-top: 1px solid var(--border-strong); }
    .pl-statement tr.result td { font-weight: 700; font-size: 1.05rem; border-top: 2px solid var(--text); }
    .pl-gain { color: var(--success-text); }
    .pl-loss { color: var(--danger); }
    .tax-panel table { width: 100%; margin: 0; }
    .pl-panel td,
    .tax-panel td { padding: 6px 0; font-size: 0.88rem; border: none; border-bottom: none; }
    .tax-panel td.amt { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .tax-panel tr.subtotal td { font-weight: 700; border-top: 1px solid var(--border-strong); }
    .pl-panel p,
    .tax-panel p { margin: auto 0 0; padding-top: 10px; color: var(--muted); font-size: 0.78rem; line-height: 1.4; }
    @media (max-width: 820px) {
        .pl-with-tax { grid-template-columns: 1fr; }
    }
</style>

<div class="card">
    <h2 style="margin-top:0;">Value by Category</h2>
    <?php if (!$categoryStats): ?>
        <p style="color:var(--muted);">No products yet.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Category</th><th>Products</th><th>Total Qty</th><th>Inventory Value</th></tr></thead>
        <tbody>
        <?php foreach ($categoryStats as $stat): ?>
            <tr style="<?= $stat['category'] === $categoryFilter ? 'background:var(--row-hover);' : '' ?>">
                <td><?= e($stat['category']) ?></td>
                <td><?= $stat['count'] ?></td>
                <td><?= $stat['quantity'] ?></td>
                <td>$<?= number_format($stat['value'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<div class="card">
    <h2 style="margin-top:0;">Top 5 Products by Inventory Value<?= $categoryFilter !== '' ? ' — ' . e($categoryFilter) : '' ?></h2>
    <?php if (!$topValue): ?>
        <p style="color:var(--muted);">No products match this filter.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Code</th><th>Name</th><th>Price</th><th>Qty</th><th>Value</th></tr></thead>
        <tbody>
        <?php foreach ($topValue as $product): ?>
            <tr>
                <td><code class="code"><?= e($product['code']) ?></code></td>
                <td><?= e($product['name']) ?></td>
                <td>$<?= number_format($product['price'], 2) ?></td>
                <td><?= (int) $product['quantity'] ?></td>
                <td>$<?= number_format($product['price'] * $product['quantity'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<div class="card">
    <h2 style="margin-top:0;">Low Stock (at or below each product's reorder level)<?= $categoryFilter !== '' ? ' — ' . e($categoryFilter) : '' ?></h2>
    <?php if (!$lowStock): ?>
        <p style="color:var(--muted);">Nothing is low on stock right now.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Code</th><th>Name</th><th>Category</th><th>Qty</th><th>Reorder Level</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($lowStock as $product): ?>
            <tr class="low-stock">
                <td><code class="code"><?= e($product['code']) ?></code></td>
                <td><?= e($product['name']) ?></td>
                <td><?= e($product['category']) ?></td>
                <td class="qty"><?= (int) $product['quantity'] ?> <?= e($product['unit'] ?? 'pcs') ?></td>
                <td><?= productReorderLevel($product) ?></td>
                <td><a class="btn btn-outline" href="adjust_stock.php?id=<?= $product['id'] ?>">Restock</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<div class="card">
    <h2 style="margin-top:0;">Stock Movement Activity<?= $hasFilters ? ' (filtered)' : '' ?></h2>
    <div class="stats" style="margin-bottom:16px;">
        <div class="stat stat-value">
            <div class="label">Total Movements</div>
            <div class="value"><?= count($filteredMovements) ?></div>
        </div>
        <div class="stat stat-products">
            <div class="label">Stock In</div>
            <div class="value">+<?= $totalIn ?></div>
        </div>
        <div class="stat stat-low">
            <div class="label">Stock Out / Damaged</div>
            <div class="value">-<?= $totalOut ?></div>
        </div>
        <div class="stat stat-categories">
            <div class="label">Net Change</div>
            <div class="value"><?= $netChange >= 0 ? '+' : '' ?><?= $netChange ?></div>
        </div>
    </div>
    <?php if (!$filteredMovements): ?>
        <p style="color:var(--muted);">No stock movements match this filter.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Date</th><th>Code</th><th>Product</th><th>Type</th><th>Change</th><th>Resulting Qty</th><th>User</th><th>Note</th></tr></thead>
        <tbody>
        <?php foreach ($filteredMovements as $m): ?>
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

    <form method="get" action="export_movements.php" style="display:flex; gap:8px; margin-top:16px; flex-wrap:wrap; align-items:center;">
        <input type="hidden" name="date_from" value="<?= e($dateFrom) ?>">
        <input type="hidden" name="date_to" value="<?= e($dateTo) ?>">
        <input type="hidden" name="type" value="<?= e($typeFilter) ?>">
        <input type="hidden" name="category" value="<?= e($categoryFilter) ?>">
        <select name="exported_by" title="Viewed / exported by">
        <?php foreach (exportUserOptions() as $user): ?>
            <option value="<?= e($user) ?>" <?= $user === currentUser() ? 'selected' : '' ?>><?= e($user) ?></option>
        <?php endforeach; ?>
        </select>
        <button class="btn btn-outline" type="submit" formaction="report_view.php" name="report" value="movements">View</button>
        <button class="btn btn-outline" type="submit">Export This Activity<?= $hasFilters ? ' (Filtered)' : '' ?> (Excel)</button>
    </form>
</div>

<form method="get" action="export.php" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
    <input type="hidden" name="category" value="<?= e($categoryFilter) ?>">
    <select name="exported_by" title="Viewed / exported by">
    <?php foreach (exportUserOptions() as $user): ?>
        <option value="<?= e($user) ?>" <?= $user === currentUser() ? 'selected' : '' ?>><?= e($user) ?></option>
    <?php endforeach; ?>
    </select>
    <button class="btn btn-outline" type="submit" formaction="report_view.php" name="report" value="products">View</button>
    <button class="btn btn-outline" type="submit">Export <?= $categoryFilter !== '' ? e($categoryFilter) . ' Products' : 'All Products' ?> (Excel)</button>
</form>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
