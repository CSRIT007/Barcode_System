<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePageOrFail('reports');

$products = loadProducts();
$movements = loadMovements();

$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');

$filtered = filterMovements($movements, $products, $dateFrom, $dateTo, $typeFilter, $categoryFilter);

$companyName = companyName();
$departmentName = departmentName();
$reportTitle = 'Stock Movement Activity Report';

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
$filterSummary = $filterBits ? implode(' | ', $filterBits) : 'All movements';

$exportedBy = resolveExportedBy($_GET['exported_by'] ?? null);
$exportedAt = date('d/m/Y-H:i:s');

$headers = ['DATE', 'CODE', 'PRODUCT', 'TYPE', 'CHANGE', 'RESULTING QTY', 'USER', 'NOTE'];
$columnCount = count($headers);

// Approximate "autofit": size each column to the longest value it holds.
$widths = array_map('strlen', $headers);
foreach ($filtered as $m) {
    $values = [
        $m['created_at'], $m['product_code'], $m['product_name'], movementTypeLabel($m['type']),
        ($m['change'] >= 0 ? '+' : '') . $m['change'], $m['quantity_after'], $m['user'], $m['note'],
    ];
    foreach ($values as $i => $value) {
        $widths[$i] = max($widths[$i], strlen((string) $value));
    }
}

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="stock_movement_report.xls"');
?>
<html xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
<meta charset="utf-8">
<!--[if gte mso 9]><xml>
<x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>
<x:Name>Stock Movements</x:Name>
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
<tr><td colspan="<?= $columnCount ?>" style="font-weight:bold; font-size:14pt; text-align:center; border:none;"><?= htmlspecialchars($reportTitle) ?></td></tr>
<tr><td colspan="<?= $columnCount ?>" style="text-align:center; font-size:10pt; color:#555555; border:none;"><?= htmlspecialchars($filterSummary) ?></td></tr>
<tr><td colspan="<?= $columnCount ?>" style="border:none; line-height:6px;">&nbsp;</td></tr>
<tr><td colspan="<?= $columnCount ?>" style="text-align:right; border:none;"><b>Exported By:</b> <?= htmlspecialchars($exportedBy) ?></td></tr>
<tr><td colspan="<?= $columnCount ?>" style="text-align:right; border:none;"><b>Date &amp; Time:</b> <?= htmlspecialchars($exportedAt) ?></td></tr>
<tr><td colspan="<?= $columnCount ?>" style="border:none; line-height:10px;">&nbsp;</td></tr>

<tr>
<?php foreach ($headers as $h): ?>
    <td style="font-weight:bold; text-align:center; background:#f0f1f4; border:1px solid #999999;"><?= htmlspecialchars($h) ?></td>
<?php endforeach; ?>
</tr>
<?php foreach ($filtered as $m): ?>
<tr>
    <td style="border:1px solid #cccccc;"><?= htmlspecialchars($m['created_at']) ?></td>
    <td style="border:1px solid #cccccc;"><?= htmlspecialchars($m['product_code']) ?></td>
    <td style="border:1px solid #cccccc;"><?= htmlspecialchars($m['product_name']) ?></td>
    <td style="border:1px solid #cccccc;"><?= htmlspecialchars(movementTypeLabel($m['type'])) ?></td>
    <td style="border:1px solid #cccccc;"><?= ($m['change'] >= 0 ? '+' : '') . (int) $m['change'] ?></td>
    <td style="border:1px solid #cccccc;"><?= (int) $m['quantity_after'] ?></td>
    <td style="border:1px solid #cccccc;"><?= htmlspecialchars($m['user']) ?></td>
    <td style="border:1px solid #cccccc;"><?= htmlspecialchars($m['note']) ?></td>
</tr>
<?php endforeach; ?>
</table>
</body>
</html>
