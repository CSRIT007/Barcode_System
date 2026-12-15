<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePageOrFail('reports');

$products = loadProducts();

$categoryFilter = trim($_GET['category'] ?? '');
if ($categoryFilter !== '') {
    $products = filterByCategory($products, $categoryFilter);
}

$companyName = companyName();
$departmentName = departmentName();
$reportTitle = $categoryFilter !== '' ? "Inventory Status Reporting \u{2014} {$categoryFilter}" : 'Inventory Status Reporting';
$exportedBy = resolveExportedBy($_GET['exported_by'] ?? null);
$exportedAt = date('d/m/Y-H:i:s');

$headers = ['ID', 'CODE', 'NAME', 'MODEL', 'CATEGORY', 'SUPPLIER', 'UNIT', 'PURCHASE PRICE', 'SALE PRICE', 'QUANTITY', 'REORDER LEVEL', 'CREATED_AT'];
$columnCount = count($headers);

// Approximate "autofit": size each column to the longest value it holds.
$widths = array_map('strlen', $headers);
foreach ($products as $product) {
    $values = [
        $product['id'], $product['code'], $product['name'], $product['model'] ?? '', $product['category'],
        $product['supplier'] ?? '', $product['unit'] ?? 'pcs',
        '$' . number_format(productCost($product), 2), '$' . number_format($product['price'], 2), $product['quantity'],
        productReorderLevel($product), $product['created_at'],
    ];
    foreach ($values as $i => $value) {
        $widths[$i] = max($widths[$i], strlen((string) $value));
    }
}

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="inventory_status_report.xls"');
?>
<html xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
<meta charset="utf-8">
<!--[if gte mso 9]><xml>
<x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>
<x:Name>Inventory Report</x:Name>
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
<tr><td colspan="<?= $columnCount ?>" style="border:none; line-height:6px;">&nbsp;</td></tr>
<tr><td colspan="<?= $columnCount ?>" style="text-align:right; border:none;"><b>Exported By:</b> <?= htmlspecialchars($exportedBy) ?></td></tr>
<tr><td colspan="<?= $columnCount ?>" style="text-align:right; border:none;"><b>Date &amp; Time:</b> <?= htmlspecialchars($exportedAt) ?></td></tr>
<tr><td colspan="<?= $columnCount ?>" style="border:none; line-height:10px;">&nbsp;</td></tr>

<tr>
<?php foreach ($headers as $h): ?>
    <td style="font-weight:bold; text-align:center; background:#f0f1f4; border:1px solid #999999;"><?= htmlspecialchars($h) ?></td>
<?php endforeach; ?>
</tr>
<?php foreach ($products as $product): ?>
<tr>
    <td style="border:1px solid #cccccc;"><?= (int) $product['id'] ?></td>
    <td style="border:1px solid #cccccc;"><?= htmlspecialchars($product['code']) ?></td>
    <td style="border:1px solid #cccccc;"><?= htmlspecialchars($product['name']) ?></td>
    <td style="border:1px solid #cccccc;"><?= htmlspecialchars($product['model'] ?? '') ?></td>
    <td style="border:1px solid #cccccc;"><?= htmlspecialchars($product['category']) ?></td>
    <td style="border:1px solid #cccccc;"><?= htmlspecialchars($product['supplier'] ?? '') ?></td>
    <td style="border:1px solid #cccccc;"><?= htmlspecialchars($product['unit'] ?? 'pcs') ?></td>
    <td style="border:1px solid #cccccc; text-align:right; mso-number-format:&quot;\$#,##0.00&quot;;">$<?= number_format(productCost($product), 2) ?></td>
    <td style="border:1px solid #cccccc; text-align:right; mso-number-format:&quot;\$#,##0.00&quot;;">$<?= number_format($product['price'], 2) ?></td>
    <td style="border:1px solid #cccccc;"><?= (int) $product['quantity'] ?></td>
    <td style="border:1px solid #cccccc;"><?= productReorderLevel($product) ?></td>
    <td style="border:1px solid #cccccc;"><?= htmlspecialchars($product['created_at']) ?></td>
</tr>
<?php endforeach; ?>
</table>
</body>
</html>
