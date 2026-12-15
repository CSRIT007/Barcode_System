<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePageOrFail('reports');

$products = loadProducts();
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');

$pnl = profitAndLoss(salesBetween(loadSales(), $dateFrom, $dateTo), $products, $categoryFilter);

if ($dateFrom !== '' && $dateTo !== '') {
    $period = $dateFrom . ' to ' . $dateTo;
} elseif ($dateFrom !== '') {
    $period = 'From ' . $dateFrom;
} elseif ($dateTo !== '') {
    $period = 'Through ' . $dateTo;
} else {
    $period = 'All dates';
}
$filterSummary = 'Period: ' . $period . ($categoryFilter !== '' ? ' | Category: ' . $categoryFilter : '');

$companyName = companyName();
$departmentName = departmentName();
$exportedBy = resolveExportedBy($_GET['exported_by'] ?? null);
$exportedAt = date('d/m/Y-H:i:s');

$headers = ['CODE', 'PRODUCT', 'CATEGORY', 'QTY SOLD', 'SALES', 'DISCOUNT', 'COST', 'PROFIT'];
$columnCount = count($headers);
$widths = array_map('strlen', $headers);
foreach ($pnl['by_product'] as $row) {
    $values = [
        $row['code'], $row['name'], $row['category'], $row['quantity'],
        '$' . number_format($row['sales'], 2), '$' . number_format($row['discount'], 2),
        '$' . number_format($row['cost'], 2), '$' . number_format($row['profit'], 2),
    ];
    foreach ($values as $i => $value) {
        $widths[$i] = max($widths[$i], strlen((string) $value));
    }
}
$widths[0] = max($widths[0], strlen('Cost of goods sold'));
$widths[4] = max($widths[4], strlen('$' . number_format($pnl['net_profit'], 2)));

$cell = 'border:1px solid #cccccc;';
$head = 'font-weight:bold; text-align:center; background:#f0f1f4; border:1px solid #999999;';
$section = 'font-weight:bold; font-size:12pt; background:#e8eef8; border:1px solid #999999;';
$money = $cell . ' text-align:right; mso-number-format:"\$#,##0.00";';
$boldMoney = $money . ' font-weight:bold;';

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="profit_and_loss_report.xls"');
?>
<html xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
<meta charset="utf-8">
<!--[if gte mso 9]><xml>
<x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>
<x:Name>Profit and Loss</x:Name>
<x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions>
</x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook>
</xml><![endif]-->
<style>
    table { border-collapse: collapse; }
    td { font-family: Calibri, Arial, sans-serif; font-size: 11pt; padding: 3px 6px; }
</style>
</head>
<body>
<table>
<colgroup>
<?php foreach ($widths as $w): ?>
    <col style="mso-width-source:auto; width:<?= ($w + 2) * 7 ?>px;">
<?php endforeach; ?>
</colgroup>

<tr><td colspan="<?= $columnCount ?>" style="font-weight:bold; font-size:14pt; border:none;"><?= htmlspecialchars($companyName) ?></td></tr>
<tr><td colspan="<?= $columnCount ?>" style="font-size:10pt; color:#555555; border:none;"><?= htmlspecialchars($departmentName) ?></td></tr>
<tr><td colspan="<?= $columnCount ?>" style="border:none; line-height:6px;">&nbsp;</td></tr>
<tr><td colspan="<?= $columnCount ?>" style="font-weight:bold; font-size:14pt; text-align:center; border:none;">Profit &amp; Loss Reporting</td></tr>
<tr><td colspan="<?= $columnCount ?>" style="text-align:center; font-size:10pt; color:#555555; border:none;"><?= htmlspecialchars($filterSummary) ?></td></tr>
<tr><td colspan="<?= $columnCount ?>" style="border:none; line-height:6px;">&nbsp;</td></tr>
<tr><td colspan="<?= $columnCount ?>" style="text-align:right; border:none;"><b>Exported By:</b> <?= htmlspecialchars($exportedBy) ?></td></tr>
<tr><td colspan="<?= $columnCount ?>" style="text-align:right; border:none;"><b>Date &amp; Time:</b> <?= htmlspecialchars($exportedAt) ?></td></tr>
<tr><td colspan="<?= $columnCount ?>" style="border:none; line-height:10px;">&nbsp;</td></tr>

<tr><td colspan="<?= $columnCount ?>" style="<?= $section ?>">Statement</td></tr>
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
<tr>
    <td colspan="4" style="<?= $bold ? $cell . ' font-weight:bold;' : $cell ?>"><?= htmlspecialchars($label) ?></td>
    <td style="<?= $bold ? $boldMoney : $money ?>"><?= '$' . number_format($amount, 2) ?></td>
    <td style="<?= $cell ?>"></td>
    <td style="<?= $cell ?>"></td>
    <td style="<?= $cell ?>"></td>
</tr>
<?php endforeach; ?>

<tr><td colspan="<?= $columnCount ?>" style="border:none;">&nbsp;</td></tr>
<tr><td colspan="<?= $columnCount ?>" style="<?= $section ?>">Profit by Category</td></tr>
<tr>
<?php foreach (['CATEGORY', 'QTY SOLD', 'SALES', 'DISCOUNT', 'COST', 'PROFIT'] as $h): ?>
    <td style="<?= $head ?>"><?= $h ?></td>
<?php endforeach; ?>
    <td style="<?= $head ?>"></td>
    <td style="<?= $head ?>"></td>
</tr>
<?php if (!$pnl['by_category']): ?>
<tr><td colspan="<?= $columnCount ?>" style="<?= $cell ?>">No sales in this period.</td></tr>
<?php else: foreach ($pnl['by_category'] as $row): ?>
<tr>
    <td style="<?= $cell ?>"><?= htmlspecialchars($row['category']) ?></td>
    <td style="<?= $cell ?>"><?= (int) $row['quantity'] ?></td>
    <td style="<?= $money ?>">$<?= number_format($row['sales'], 2) ?></td>
    <td style="<?= $money ?>">$<?= number_format($row['discount'], 2) ?></td>
    <td style="<?= $money ?>">$<?= number_format($row['cost'], 2) ?></td>
    <td style="<?= $money ?>">$<?= number_format($row['profit'], 2) ?></td>
    <td style="<?= $cell ?>"></td>
    <td style="<?= $cell ?>"></td>
</tr>
<?php endforeach; endif; ?>

<tr><td colspan="<?= $columnCount ?>" style="border:none;">&nbsp;</td></tr>
<tr><td colspan="<?= $columnCount ?>" style="<?= $section ?>">Profit by Product</td></tr>
<tr>
<?php foreach ($headers as $h): ?>
    <td style="<?= $head ?>"><?= htmlspecialchars($h) ?></td>
<?php endforeach; ?>
</tr>
<?php if (!$pnl['by_product']): ?>
<tr><td colspan="<?= $columnCount ?>" style="<?= $cell ?>">No sales in this period.</td></tr>
<?php else: foreach ($pnl['by_product'] as $row): ?>
<tr>
    <td style="<?= $cell ?>"><?= htmlspecialchars($row['code']) ?></td>
    <td style="<?= $cell ?>"><?= htmlspecialchars($row['name']) ?></td>
    <td style="<?= $cell ?>"><?= htmlspecialchars($row['category']) ?></td>
    <td style="<?= $cell ?>"><?= (int) $row['quantity'] ?></td>
    <td style="<?= $money ?>">$<?= number_format($row['sales'], 2) ?></td>
    <td style="<?= $money ?>">$<?= number_format($row['discount'], 2) ?></td>
    <td style="<?= $money ?>">$<?= number_format($row['cost'], 2) ?></td>
    <td style="<?= $money ?>">$<?= number_format($row['profit'], 2) ?></td>
</tr>
<?php endforeach; endif; ?>
</table>
</body>
</html>
