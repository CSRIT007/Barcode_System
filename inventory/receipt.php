<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('sale');

$sale = findSaleById(loadSales(), (int) ($_GET['id'] ?? 0));
if ($sale === null) {
    flash('Sale not found.', 'error');
    header('Location: sales.php');
    exit;
}

$pageTitle = 'Receipt ' . $sale['invoice_no'];
require __DIR__ . '/includes/layout_top.php';
?>

<style>
    .receipt { max-width: 420px; margin: 0 auto; font-family: "Courier New", monospace; }
    .receipt h2 { margin: 0; text-align: center; }
    .receipt .center { text-align: center; color: var(--muted); }
    .receipt table td { border-bottom: none; padding: 4px 0; }
    .receipt .line { display: flex; justify-content: space-between; margin: 4px 0; }
    .receipt .total { font-size: 1.15rem; font-weight: 700; border-top: 1px solid var(--border); padding-top: 8px; margin-top: 8px; }
    .inv-barcode { display: block; width: 62mm; max-width: 100%; height: auto; margin: 12px auto 0; }
    .inv-no { text-align: center; font-weight: 700; font-size: 1.15rem; letter-spacing: 0.34em; margin: 8px 0 0; padding-left: 0.34em; }
    @media print {
        .app-sidebar, .app-topbar, footer.site-footer, .no-print, .flash { display: none !important; }
        .app-shell { margin: 0 !important; padding: 0 !important; }
        main { margin: 0; max-width: none; padding: 0; }
        body { background: #fff; color: #000; width: 80mm; }
        .card { border: none; box-shadow: none; }
        .receipt { width: 80mm; max-width: 80mm; }
        @page { size: 80mm auto; margin: 4mm; }
    }
</style>

<div class="card receipt">
    <p class="center"><?= e(companyName()) ?><br><?= e(departmentName()) ?></p>
    <?php if (!empty($sale['voided'])): ?>
        <p class="center" style="font-weight:700;">VOID</p>
    <?php endif; ?>
    <p class="center"><strong><?= e($sale['invoice_no']) ?></strong><br><?= e($sale['created_at']) ?><br>Cashier: <?= e($sale['user']) ?>
        <?php if (!empty($sale['customer_name'])): ?><br>Customer: <?= e($sale['customer_name']) ?><?php endif; ?>
        <?php if (!empty($sale['warehouse'])): ?><br><?= e($sale['warehouse']) ?><?php endif; ?>
        <?php if (!empty($sale['counter'])): ?><br><?= e($sale['counter']) ?><?php endif; ?>
    </p>

    <table>
        <tbody>
        <?php foreach ($sale['items'] as $item): ?>
            <?php $itemOff = (float) ($item['discount_amount'] ?? 0); ?>
            <tr>
                <td>
                    <?= e($item['name']) ?><br>
                    <span style="color:var(--muted); font-size:0.85rem;"><?= (int) $item['quantity'] ?> <?= ($item['sell_as'] ?? '') === 'box' ? 'box' : '' ?> × $<?= number_format($item['price'], 2) ?></span>
                    <?php if (!empty($item['serials'])): ?><br><span style="font-size:0.8rem;"><?= e(implode(', ', $item['serials'])) ?></span><?php endif; ?>
                    <?php if ($itemOff > 0): ?>
                        <br><span style="color:var(--muted); font-size:0.85rem;">Discount <?= ($item['discount_type'] ?? '') === 'percent' ? e((string) $item['discount_value']) . '%' : '$' . number_format($itemOff, 2) ?> −$<?= number_format($itemOff, 2) ?></span>
                    <?php endif; ?>
                </td>
                <td style="text-align:right;">$<?= number_format($item['line_total'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="line"><span>Subtotal</span><span>$<?= number_format($sale['subtotal'], 2) ?></span></div>
    <?php if (array_key_exists('item_discount', $sale)): ?>
        <?php if ((float) $sale['item_discount'] > 0): ?>
            <div class="line"><span>Item discounts</span><span>-$<?= number_format($sale['item_discount'], 2) ?></span></div>
        <?php endif; ?>
        <?php if ((float) ($sale['receipt_discount'] ?? 0) > 0): ?>
            <div class="line"><span>Receipt discount<?= $sale['discount_type'] === 'percent' ? ' (' . e((string) $sale['discount_value']) . '%)' : '' ?></span><span>-$<?= number_format($sale['receipt_discount'], 2) ?></span></div>
        <?php endif; ?>
    <?php else: ?>
        <div class="line"><span>Discount<?= $sale['discount_type'] === 'percent' ? ' (' . e((string) $sale['discount_value']) . '%)' : '' ?></span><span>-$<?= number_format($sale['discount_amount'], 2) ?></span></div>
    <?php endif; ?>
    <div class="line"><span>Tax (<?= e((string) $sale['tax_rate']) ?>%)</span><span>$<?= number_format($sale['tax_amount'], 2) ?></span></div>
    <div class="line total"><span>Total</span><span>$<?= number_format($sale['total'], 2) ?></span></div>
    <div class="line"><span>Payment</span><span><?= e(paymentTypeLabel($sale['payment_type'])) ?></span></div>
    <?php if ($sale['payment_type'] === 'cash'): ?>
        <?php
        $cashReceived = round((float) $sale['amount_paid'], 2);
        $changeDue = max(0, round($cashReceived - (float) $sale['total'], 2));
        ?>
        <div class="line"><span>Cash received</span><span>$<?= number_format($cashReceived, 2) ?></span></div>
        <div class="line"><span>Change</span><span>$<?= number_format($changeDue, 2) ?></span></div>
    <?php else: ?>
        <div class="line"><span>Paid</span><span>$<?= number_format($sale['amount_paid'], 2) ?></span></div>
    <?php endif; ?>

    <?php if (can('view_reports')): ?>
        <p class="no-print" style="margin-top:14px; text-align:center; color:var(--muted);">Profit on this sale: $<?= number_format(saleProfit($sale), 2) ?></p>
    <?php endif; ?>
    <img class="inv-barcode" src="barcode.php?code=<?= urlencode($sale['invoice_no']) ?>&scale=1.1&bar=58&label=0" alt="">
    <p class="inv-no"><?= e($sale['invoice_no']) ?></p>
    <p class="center" style="margin-top:12px;">Thank you</p>
    <div class="no-print" style="display:flex; gap:8px; justify-content:center; margin-top:16px; flex-wrap:wrap;">
        <button class="btn btn-primary" type="button" onclick="window.print()">Print 80mm</button>
        <?php if (empty($sale['voided'])): ?>
            <a class="btn btn-outline" href="sale.php?tab=return&invoice=<?= urlencode($sale['invoice_no']) ?>">Return</a>
        <?php endif; ?>
        <a class="btn btn-outline" href="sale.php">New Sale</a>
        <a class="btn btn-outline" href="sales.php">Sales History</a>
    </div>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
