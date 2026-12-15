<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('dashboard');

$canManageProducts = can('manage_products');
$canViewReports = can('view_reports');

$products = loadProducts();
$categories = getCategories($products);
$allSales = loadSales();
$today = date('Y-m-d');
$todaySales = summarizeSales(salesOnDate($allSales, $today));
$lowStock = lowStockProducts($products);
usort($lowStock, function ($a, $b) {
    return $a['quantity'] <=> $b['quantity'];
});
$expiring = expiringProducts($products);
$totalValue = $canViewReports ? totalInventoryValue($products) : 0.0;

$outOfStock = 0;
$healthy = 0;
foreach ($products as $product) {
    if ((int) $product['quantity'] <= 0) {
        $outOfStock++;
    } elseif ((int) $product['quantity'] <= productReorderLevel($product)) {
        continue;
    } else {
        $healthy++;
    }
}
$lowOnly = count($lowStock) - $outOfStock;
if ($lowOnly < 0) {
    $lowOnly = 0;
}

$week = [];
$weekMax = 0.0;
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime('-' . $i . ' days'));
    $summary = summarizeSales(salesOnDate($allSales, $date));
    $amount = $canViewReports ? (float) $summary['total'] : (float) $summary['count'];
    $week[] = [
        'label' => date('D', strtotime($date)),
        'date' => $date,
        'amount' => $amount,
        'count' => (int) $summary['count'],
        'total' => (float) $summary['total'],
    ];
    if ($amount > $weekMax) {
        $weekMax = $amount;
    }
}

$categoryQty = [];
foreach ($products as $product) {
    $name = trim((string) ($product['category'] ?? ''));
    if ($name === '') {
        $name = 'Uncategorized';
    }
    if (!isset($categoryQty[$name])) {
        $categoryQty[$name] = 0;
    }
    $categoryQty[$name] += (int) $product['quantity'];
}
arsort($categoryQty);
$chartColors = ['#2f6fed', '#1a7a3e', '#8b5cf6', '#d97706', '#0891b2', '#c0392b', '#64748b'];
$slices = [];
$otherQty = 0;
$colorIndex = 0;
foreach ($categoryQty as $name => $qty) {
    if (count($slices) >= 6) {
        $otherQty += $qty;
        continue;
    }
    $slices[] = ['label' => $name, 'value' => $qty, 'color' => $chartColors[$colorIndex % count($chartColors)]];
    $colorIndex++;
}
if ($otherQty > 0) {
    $slices[] = ['label' => 'Other', 'value' => $otherQty, 'color' => '#64748b'];
}
$sliceTotal = 0;
foreach ($slices as $slice) {
    $sliceTotal += $slice['value'];
}

$shift = function_exists('openShiftForUser') ? openShiftForUser() : null;

$recent = [];
foreach (array_reverse($allSales) as $sale) {
    if (!empty($sale['voided'])) {
        continue;
    }
    $recent[] = $sale;
    if (count($recent) >= 5) {
        break;
    }
}

$pageTitle = 'Dashboard';
$fullWidth = true;
require __DIR__ . '/includes/layout_top.php';
?>

<style>
    .dash-grid { display: grid; grid-template-columns: 1.4fr 0.9fr; gap: 16px; align-items: stretch; margin-bottom: 20px; }
    .dash-split { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: start; }
    @media (max-width: 980px) {
        .dash-grid, .dash-split { grid-template-columns: 1fr; }
    }
    .dash-grid > .card { display: flex; flex-direction: column; min-height: 100%; margin-bottom: 0; }
    .dash-health { margin-top: 0; margin-bottom: 20px; }
    .chart-head { display: flex; justify-content: space-between; gap: 12px; align-items: baseline; margin-bottom: 14px; }
    .chart-head h2 { margin: 0; font-size: 1.05rem; }
    .chart-bars { display: flex; align-items: flex-end; gap: 12px; height: 200px; }
    .chart-bars .col { flex: 1; min-width: 0; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; }
    .chart-bars .fill { width: 100%; max-width: 46px; background: linear-gradient(180deg, #5a8dff, #2f6fed); border-radius: 7px 7px 2px 2px; min-height: 4px; }
    .chart-bars .amt { font-size: 0.72rem; color: var(--muted); margin-bottom: 4px; }
    .chart-bars .day { font-size: 0.78rem; margin-top: 8px; color: var(--text); }
    .cycle-wrap { display: flex; gap: 18px; align-items: center; flex-wrap: wrap; flex: 1; min-height: 200px; }
    .cycle-wrap svg { width: 200px; height: 200px; flex: 0 0 auto; overflow: visible; }
    .cycle-wrap .hole { fill: var(--surface); }
    .cycle-wrap text { fill: var(--text); }
    .cycle-wrap .pct { font-size: 8px; font-weight: 700; pointer-events: none; }
    .cycle-wrap .pct-in { fill: #fff; paint-order: stroke; stroke: rgba(20, 22, 28, 0.28); stroke-width: 0.9px; }
    .cycle-wrap .pct-out { fill: var(--text); font-size: 8.5px; }
    .cycle-wrap .callout { fill: none; stroke-width: 1.1; }
    .cycle-legend { list-style: none; margin: 0; padding: 0; flex: 1; min-width: 160px; }
    .cycle-legend li { display: flex; justify-content: space-between; gap: 10px; padding: 5px 0; border-bottom: 1px solid var(--border); font-size: 0.88rem; }
    .swatch { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 8px; }
    .health { display: flex; height: 18px; border-radius: 999px; overflow: hidden; background: var(--border); margin: 8px 0 14px; }
    .health span { display: block; height: 100%; }
    .health-key { display: flex; gap: 16px; flex-wrap: wrap; font-size: 0.85rem; color: var(--muted); }
    a.stat { text-decoration: none; color: inherit; cursor: pointer; }
    a.stat .value { color: var(--accent); }
    .dash-stats { display: flex; flex-wrap: nowrap; gap: 12px; }
    .dash-stats .stat { flex: 1 1 0; min-width: 0; padding: 16px 10px 16px 12px; min-height: 98px; }
    .dash-stats .stat-value { flex: 1.35 1 0; }
    .dash-stats .icon-badge {
        display: flex;
        width: 24px;
        height: 24px;
        top: 10px;
        right: 8px;
    }
    .dash-stats .icon-badge svg { width: 13px; height: 13px; }
    .dash-stats .stat .label { white-space: nowrap; font-size: 0.74rem; padding-right: 30px; overflow: hidden; }
    .dash-stats .stat .value { padding-right: 4px; margin-top: 10px; font-size: clamp(0.9rem, 6.4cqi, 1.28rem); }
    @media (max-width: 1200px) {
        .dash-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .dash-stats .stat,
        .dash-stats .stat-value { flex: none; }
    }
    @media (max-width: 640px) {
        .dash-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dash-stats .stat { min-height: 88px; padding: 12px 10px; }
        .dash-stats .stat .label { white-space: normal; line-height: 1.2; overflow: visible; font-size: 0.7rem; padding-right: 26px; }
        .dash-stats .stat .value { font-size: clamp(0.8rem, 8cqi, 1.05rem); overflow: hidden; text-overflow: ellipsis; }
    }
</style>

<div class="stats dash-stats">
    <a class="stat stat-products" href="add.php">
        <span class="icon-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8l9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/></svg></span>
        <div class="label">Products</div>
        <div class="value"><?= count($products) ?></div>
    </a>
    <?php if ($canViewReports): ?>
    <a class="stat stat-value" href="add.php?view=value">
        <span class="icon-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v10M9.5 9.5c0-1.1 1.1-2 2.5-2s2.5.7 2.5 1.8-1 1.7-2.5 2-2.5.9-2.5 2 1.1 1.8 2.5 1.8 2.5-.9 2.5-2"/></svg></span>
        <div class="label">Shelf value</div>
        <div class="value">$<?= number_format($totalValue, 2) ?></div>
    </a>
    <a class="stat stat-value" href="sales.php?date=<?= e($today) ?>">
        <span class="icon-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M4 12h16M4 17h10"/></svg></span>
        <div class="label">Today's sales</div>
        <div class="value">$<?= number_format($todaySales['total'], 2) ?></div>
    </a>
    <a class="stat stat-categories" href="reports.php?date_from=<?= e($today) ?>&date_to=<?= e($today) ?>">
        <span class="icon-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19V5M4 19h16"/><path d="m7 14 4-4 3 3 5-6"/></svg></span>
        <div class="label">Today's profit</div>
        <div class="value">$<?= number_format($todaySales['profit'], 2) ?></div>
    </a>
    <?php endif; ?>
    <a class="stat stat-low" href="add.php?view=low">
        <span class="icon-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg></span>
        <div class="label">Low stock</div>
        <div class="value"><?= count($lowStock) ?></div>
    </a>
    <a class="stat stat-low" href="add.php?view=expiring">
        <span class="icon-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="8"/><path d="M12 8v5l3 2"/></svg></span>
        <div class="label">Expiring soon</div>
        <div class="value"><?= count($expiring) ?></div>
    </a>
    <a class="stat stat-categories" href="add.php?tab=categories">
        <span class="icon-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.6 12.3 12.7 20a2 2 0 0 1-2.8 0l-8-8V4h8l8 8a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1"/></svg></span>
        <div class="label">Categories</div>
        <div class="value"><?= count($categories) ?></div>
    </a>
</div>

<div class="dash-grid">
    <div class="card">
        <div class="chart-head">
            <h2>Last 7 days</h2>
            <span style="color:var(--muted); font-size:0.85rem;"><?= $canViewReports ? 'Sales total' : 'Number of sales' ?> · <?= (int) $todaySales['count'] ?> today<?php if ($shift): ?> · shift open<?php endif; ?></span>
        </div>
        <div class="chart-bars">
            <?php foreach ($week as $day): ?>
                <?php $height = $weekMax > 0 ? max(4, (int) round($day['amount'] / $weekMax * 150)) : 4; ?>
                <div class="col" title="<?= e($day['date']) ?>">
                    <div class="amt"><?= $canViewReports ? '$' . number_format($day['total'], 2) : (int) $day['count'] ?></div>
                    <div class="fill" style="height: <?= $height ?>px;"></div>
                    <div class="day"><?= e($day['label']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <div class="chart-head">
            <h2>Stock by category</h2>
            <span style="color:var(--muted); font-size:0.85rem;"><?= (int) $sliceTotal ?> on hand</span>
        </div>
        <?php if ($sliceTotal <= 0): ?>
            <p style="color:var(--muted);">No stock to chart yet.</p>
        <?php else: ?>
        <div class="cycle-wrap">
            <svg viewBox="0 0 160 160" role="img" aria-label="Stock by category">
                <?php
                $cx = 80;
                $cy = 80;
                $radius = 40;
                $strokeW = 18;
                $circ = 2 * M_PI * $radius;
                $drawn = 0.0;
                $insideLabels = [];
                $outsideLabels = [];
                $polar = static function (float $r, float $theta) use ($cx, $cy): array {
                    return [
                        'x' => $cx + $r * sin($theta),
                        'y' => $cy - $r * cos($theta),
                    ];
                };
                ?>
                <g transform="rotate(-90 <?= $cx ?> <?= $cy ?>)">
                    <?php foreach ($slices as $slice):
                        $frac = $slice['value'] / $sliceTotal;
                        $length = $circ * $frac;
                        $gap = max(0, $circ - $length);
                        $share = (int) round($frac * 100);
                        $theta = (($drawn / $circ) + ($frac / 2)) * 2 * M_PI;
                    ?>
                        <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $radius ?>" fill="none" stroke="<?= e($slice['color']) ?>" stroke-width="<?= $strokeW ?>"
                            stroke-dasharray="<?= round($length, 2) ?> <?= round($gap, 2) ?>"
                            stroke-dashoffset="<?= round(-$drawn, 2) ?>"></circle>
                    <?php
                        if ($share > 0) {
                            if ($frac >= 0.10) {
                                $pt = $polar($radius, $theta);
                                $insideLabels[] = ['x' => $pt['x'], 'y' => $pt['y'], 'share' => $share];
                            } else {
                                $inner = $polar($radius + ($strokeW / 2), $theta);
                                $outer = $polar($radius + ($strokeW / 2) + 10, $theta);
                                $side = $outer['x'] >= $cx ? 1 : -1;
                                $outsideLabels[] = [
                                    'x1' => $inner['x'],
                                    'y1' => $inner['y'],
                                    'x2' => $outer['x'],
                                    'y2' => $outer['y'],
                                    'x3' => $outer['x'] + ($side * 12),
                                    'y3' => $outer['y'],
                                    'anchor' => $side > 0 ? 'start' : 'end',
                                    'share' => $share,
                                    'color' => $slice['color'],
                                ];
                            }
                        }
                        $drawn += $length;
                    endforeach; ?>
                </g>
                <?php
                usort($outsideLabels, static function ($a, $b) {
                    return $a['y3'] <=> $b['y3'];
                });
                for ($i = 1, $n = count($outsideLabels); $i < $n; $i++) {
                    $gapY = $outsideLabels[$i]['y3'] - $outsideLabels[$i - 1]['y3'];
                    if ($gapY < 11) {
                        $nudge = 11 - $gapY;
                        $outsideLabels[$i]['y2'] += $nudge;
                        $outsideLabels[$i]['y3'] += $nudge;
                    }
                }
                ?>
                <circle class="hole" cx="<?= $cx ?>" cy="<?= $cy ?>" r="26"></circle>
                <text x="<?= $cx ?>" y="<?= $cy + 4 ?>" text-anchor="middle" font-size="13" font-weight="700" fill="currentColor"><?= count($slices) ?></text>
                <?php foreach ($insideLabels as $pct): ?>
                    <text class="pct pct-in" x="<?= round($pct['x'], 1) ?>" y="<?= round($pct['y'] + 2.6, 1) ?>" text-anchor="middle"><?= (int) $pct['share'] ?>%</text>
                <?php endforeach; ?>
                <?php foreach ($outsideLabels as $pct): ?>
                    <path class="callout" d="M<?= round($pct['x1'], 1) ?> <?= round($pct['y1'], 1) ?> L<?= round($pct['x2'], 1) ?> <?= round($pct['y2'], 1) ?> L<?= round($pct['x3'], 1) ?> <?= round($pct['y3'], 1) ?>" stroke="<?= e($pct['color']) ?>"></path>
                    <circle cx="<?= round($pct['x1'], 1) ?>" cy="<?= round($pct['y1'], 1) ?>" r="1.6" fill="<?= e($pct['color']) ?>"></circle>
                    <text class="pct pct-out" x="<?= round($pct['x3'] + ($pct['anchor'] === 'start' ? 3 : -3), 1) ?>" y="<?= round($pct['y3'] + 2.6, 1) ?>" text-anchor="<?= e($pct['anchor']) ?>"><?= (int) $pct['share'] ?>%</text>
                <?php endforeach; ?>
            </svg>
            <ul class="cycle-legend">
                <?php foreach ($slices as $slice): ?>
                    <li>
                        <span><i class="swatch" style="background: <?= e($slice['color']) ?>"></i><?= e($slice['label']) ?></span>
                        <span><?= (int) $slice['value'] ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="card dash-health">
    <h2 style="margin-top:0;">Stock health</h2>
    <?php $stockTotal = max(1, count($products)); ?>
    <div class="health" title="Healthy, low, and out of stock">
        <span style="width: <?= round($healthy / $stockTotal * 100, 2) ?>%; background:#1a7a3e;"></span>
        <span style="width: <?= round($lowOnly / $stockTotal * 100, 2) ?>%; background:#d97706;"></span>
        <span style="width: <?= round($outOfStock / $stockTotal * 100, 2) ?>%; background:#c0392b;"></span>
    </div>
    <div class="health-key">
        <span>Healthy <?= (int) $healthy ?></span>
        <span>Low <?= (int) $lowOnly ?></span>
        <span>Out <?= (int) $outOfStock ?></span>
    </div>
</div>

<div class="dash-split">
    <div class="card">
        <h2 style="margin-top:0;">Low stock</h2>
        <?php if (!$lowStock): ?>
            <p style="color:var(--muted);">Every product is above its reorder level.</p>
        <?php else: ?>
        <table>
            <thead><tr><th>Product</th><th>Qty</th><th>Reorder</th></tr></thead>
            <tbody>
            <?php foreach (array_slice($lowStock, 0, 6) as $product): ?>
                <tr>
                    <td><?= e($product['name']) ?></td>
                    <td class="qty"><?= e(formatStockQty($product)) ?></td>
                    <td><?= productReorderLevel($product) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <div class="card">
        <h2 style="margin-top:0;">Expiring in 30 days</h2>
        <?php if (!$expiring): ?>
            <p style="color:var(--muted);">No expiry dates are due.</p>
        <?php else: ?>
        <table>
            <thead><tr><th>Product</th><th>Expiry</th><th>Qty</th></tr></thead>
            <tbody>
            <?php foreach (array_slice($expiring, 0, 6) as $product): ?>
                <tr>
                    <td><?= e($product['name']) ?></td>
                    <td><?= e($product['expiry_date']) ?></td>
                    <td><?= (int) $product['quantity'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php if ($canViewReports): ?>
<div class="card">
    <div class="chart-head">
        <h2>Latest sales</h2>
        <a href="sales.php">Sales history</a>
    </div>
    <?php if (!$recent): ?>
        <p style="color:var(--muted);">No sales yet.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Invoice</th><th>When</th><th>Total</th><th>Profit</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $sale): ?>
            <tr>
                <td><a href="receipt.php?id=<?= (int) $sale['id'] ?>"><?= e($sale['invoice_no']) ?></a></td>
                <td><?= e($sale['created_at']) ?></td>
                <td>$<?= number_format((float) $sale['total'], 2) ?></td>
                <td>$<?= number_format(saleProfit($sale), 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
