<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('sale');

$tab = ($_GET['tab'] ?? $_POST['tab'] ?? '') === 'return' ? 'return' : 'sale';

if ($tab === 'return') {
    $sales = loadSales();
    $invoice = strtoupper(trim($_POST['invoice'] ?? $_GET['invoice'] ?? '', " \t\r\n*"));
    $sale = null;
    if ($invoice !== '') {
        foreach ($sales as $row) {
            if (strcasecmp($row['invoice_no'], $invoice) === 0 || (string) $row['id'] === $invoice) {
                $sale = $row;
                break;
            }
        }
    }

    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'return' && $sale) {
        if (!userHasPage('sale', 'edit')) {
            flash('You do not have permission to save a return.', 'error');
            header('Location: sale.php?tab=return');
            exit;
        }
        $error = createReturn((int) $sale['id'], $_POST['qty'] ?? [], trim($_POST['warehouse'] ?? ''), $_POST['serials'] ?? []);
        if ($error === '') {
            flash('Return saved for ' . $sale['invoice_no'] . '. Stock is back on the shelf.');
            header('Location: sale.php?tab=return&invoice=' . urlencode($sale['invoice_no']));
            exit;
        }
        $sale = findSaleById(loadSales(), (int) $sale['id']);
    }

    $pageTitle = 'Sale & Return';
    $wideLayout = true;
    require __DIR__ . '/includes/layout_top.php';
    ?>
<style>
    .page-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
    .page-tabs a {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 9px 14px; border-radius: 999px; text-decoration: none;
        border: 1px solid var(--border-strong); color: var(--text); background: var(--surface);
        font-size: 0.9rem; font-weight: 600;
    }
    .page-tabs a.active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .page-tabs a .nav-ico { width: 15px; height: 15px; }
</style>
<div class="toolbar" style="justify-content:space-between;">
    <a class="btn btn-outline" href="index.php">Back</a>
    <strong>Sale &amp; Return</strong>
    <a class="btn btn-outline" href="sales.php">Sales History</a>
</div>
<div class="page-tabs">
    <a href="sale.php"><?= $navIcon('sale') ?>Sale</a>
    <a href="sale.php?tab=return" class="active"><?= $navIcon('return') ?>Return</a>
</div>
<div class="card" style="max-width:820px;">
    <h2 style="margin-top:0;">Return items</h2>
    <p style="color:var(--muted);">Scan the barcode on the receipt, or type the invoice number. Stock goes back to the warehouse you choose.</p>
    <form class="toolbar" method="get">
        <input type="hidden" name="tab" value="return">
        <input type="text" name="invoice" placeholder="Scan receipt barcode" value="<?= e($invoice) ?>" <?= $sale ? '' : 'autofocus' ?>>
        <button class="btn btn-outline" type="submit">Find</button>
    </form>
    <?php if ($error !== ''): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>
    <?php if ($invoice !== '' && !$sale): ?>
        <p>No sale matches that invoice.</p>
    <?php elseif ($sale): ?>
        <?php if (!empty($sale['voided'])): ?>
            <p>This sale was voided and cannot be returned.</p>
        <?php else: ?>
        <form method="post">
            <input type="hidden" name="tab" value="return">
            <input type="hidden" name="action" value="return">
            <input type="hidden" name="invoice" value="<?= e($sale['invoice_no']) ?>">
            <p><strong><?= e($sale['invoice_no']) ?></strong> · <?= e($sale['created_at']) ?> · <?= e(paymentTypeLabel($sale['payment_type'])) ?></p>
            <label>Put stock back in</label>
            <select name="warehouse">
                <?php foreach (warehouseNames() as $name): ?>
                    <option value="<?= e($name) ?>" <?= $name === ($sale['warehouse'] ?? 'Main') ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
            <table>
                <thead><tr><th>Product</th><th>Sold</th><th>Already returned</th><th>Return now</th></tr></thead>
                <tbody>
                <?php foreach ($sale['items'] as $item): ?>
                    <?php
                    $left = (int) $item['quantity'] - saleReturnedQty($item);
                    $unit = (($item['sell_as'] ?? '') === 'box') ? ' box' : '';
                    $openSerials = array_values(array_diff($item['serials'] ?? [], $item['returned_serials'] ?? []));
                    ?>
                    <tr>
                        <td><?= e($item['name']) ?> <code class="code"><?= e($item['code']) ?></code></td>
                        <td><?= (int) $item['quantity'] ?><?= e($unit) ?></td>
                        <td><?= saleReturnedQty($item) ?><?= e($unit) ?></td>
                        <td>
                            <?php if ($openSerials): ?>
                                <?php foreach ($openSerials as $serial): ?>
                                    <label style="display:block;"><input type="checkbox" name="serials[<?= (int) $item['product_id'] ?>][]" value="<?= e($serial) ?>"> <?= e($serial) ?></label>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <input type="number" name="qty[<?= (int) $item['product_id'] ?>]" min="0" max="<?= $left ?>" value="0" style="width:80px;">
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <button class="btn btn-primary" type="submit" style="margin-top:12px;">Save return</button>
        </form>
        <?php endif; ?>
    <?php endif; ?>
</div>
    <?php
    require __DIR__ . '/includes/layout_bottom.php';
    exit;
}

$products = loadProducts();
$cart = getSaleCart();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['code'])) {
    $code = trim($_GET['code']);
    $found = lookupSaleCode($products, $code);
    $product = $found['product'];
    $onHand = $product ? productWarehouseQty($product, (string) ($cart['warehouse'] ?? 'Main')) : 0;
    if ($found['error'] !== '') {
        flash($found['error'], 'error');
    } elseif ($product === null) {
        flash('No product matches code ' . $code . '.', 'error');
    } elseif ($onHand < 1) {
        flash($product['name'] . ' is out of stock in ' . ($cart['warehouse'] ?? 'Main') . '.', 'error');
    } else {
        $cart = addProductToCart($cart, $product, 1, $found['serial']);
        $need = cartItemPieces($cart['items'][$product['id']]);
        if ($need > $onHand) {
            $per = piecesPerBox($product);
            $cart['items'][$product['id']]['quantity'] = (($cart['items'][$product['id']]['sell_as'] ?? '') === 'box' && $per > 1) ? intdiv($onHand, $per) : $onHand;
            flash('Only ' . $onHand . ' ' . $product['name'] . ' are on hand.', 'error');
        }
        saveSaleCart($cart);
    }
    header('Location: sale.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!userHasPage('sale', 'edit')) {
        flash('You do not have permission to complete a sale.', 'error');
        header('Location: sale.php');
        exit;
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $cart = applyCartMeta($cart, $_POST);
        saveSaleCart($cart);
        $code = trim($_POST['code'] ?? '');
        $found = lookupSaleCode($products, $code);
        $product = $found['product'];
        $onHand = $product ? productWarehouseQty($product, (string) ($cart['warehouse'] ?? 'Main')) : 0;
        if ($found['error'] !== '') {
            flash($found['error'], 'error');
        } elseif ($product === null) {
            flash('No product matches that barcode.', 'error');
        } elseif ($onHand < 1) {
            flash($product['name'] . ' is out of stock in ' . ($cart['warehouse'] ?? 'Main') . '.', 'error');
        } else {
            $cart = addProductToCart($cart, $product, 1, $found['serial']);
            $need = cartItemPieces($cart['items'][$product['id']]);
            if ($need > $onHand) {
                $per = piecesPerBox($product);
                $cart['items'][$product['id']]['quantity'] = (($cart['items'][$product['id']]['sell_as'] ?? '') === 'box' && $per > 1) ? intdiv($onHand, $per) : $onHand;
                flash('Only ' . $onHand . ' ' . $product['name'] . ' are on hand.', 'error');
            }
            saveSaleCart($cart);
        }
        header('Location: sale.php');
        exit;
    }

    if ($action === 'clear') {
        saveSaleCart(emptySaleCart((float) ($cart['tax_rate'] ?? defaultTaxRate())));
        header('Location: sale.php');
        exit;
    }

    $cart = applyCartQuantities($cart, $_POST['qty'] ?? []);
    $cart = applyCartLineDiscounts($cart, $_POST['line_discount_type'] ?? [], $_POST['line_discount_value'] ?? []);
    $cart = applyCartMeta($cart, $_POST);
    $cart = applyCartSellUnits($cart, $_POST['sell_as'] ?? [], $products);

    if (isset($_POST['remove_id'])) {
        unset($cart['items'][(int) $_POST['remove_id']]);
        saveSaleCart($cart);
        header('Location: sale.php');
        exit;
    }

    if ($action === 'checkout') {
        $errors = validateSale($cart, $products);
        if ($errors) {
            saveSaleCart($cart);
            flash(implode(' ', $errors), 'error');
            header('Location: sale.php');
            exit;
        }
        $movements = loadMovements();
        $sales = loadSales();
        $sale = completeSale($products, $movements, $sales, $cart);
        saveSaleCart(emptySaleCart((float) $sale['tax_rate']));
        header('Location: receipt.php?id=' . $sale['id']);
        exit;
    }

    saveSaleCart($cart);
    header('Location: sale.php');
    exit;
}

$totals = saleTotals($cart);
$stockLeft = [];
foreach ($products as $product) {
    $stockLeft[$product['id']] = productWarehouseQty($product, (string) ($cart['warehouse'] ?? 'Main'));
}

$pageTitle = 'Sale & Return';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>

<style>
    .page-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
    .page-tabs a {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 9px 14px; border-radius: 999px; text-decoration: none;
        border: 1px solid var(--border-strong); color: var(--text); background: var(--surface);
        font-size: 0.9rem; font-weight: 600;
    }
    .page-tabs a.active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .page-tabs a .nav-ico { width: 15px; height: 15px; }
    .pos-grid { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(280px, 0.7fr); gap: 16px; align-items: start; }
    @media (max-width: 980px) { .pos-grid { grid-template-columns: 1fr; } }
    .money-row { display: flex; justify-content: space-between; margin: 8px 0; font-size: 0.95rem; }
    .money-row.total { font-size: 1.25rem; font-weight: 700; margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--border); }
    .pos-field { margin-top: 12px; }
    .pos-field label { display: block; font-size: 0.82rem; font-weight: 600; margin-bottom: 4px; }
    .pos-field input, .pos-field select { width: 100%; padding: 8px; border: 1px solid var(--border-strong); border-radius: 6px; background: var(--surface); color: var(--text); font-size: 0.95rem; }
    .qty-input, .disc-input { width: 72px; padding: 6px; border: 1px solid var(--border-strong); border-radius: 6px; background: var(--surface); color: var(--text); }
    .disc-cell { display: flex; gap: 6px; align-items: center; }
    .disc-type { width: 64px; padding: 6px; border: 1px solid var(--border-strong); border-radius: 6px; background: var(--surface); color: var(--text); }
</style>

<div class="toolbar" style="justify-content: space-between;">
    <a class="btn btn-outline" href="index.php">Back</a>
    <strong>Sale &amp; Return</strong>
    <a class="btn btn-outline" href="sales.php">Sales History</a>
</div>
<div class="page-tabs">
    <a href="sale.php" class="active"><?= $navIcon('sale') ?>Sale</a>
    <a href="sale.php?tab=return"><?= $navIcon('return') ?>Return</a>
</div>
<div class="toolbar" style="justify-content: space-between;">
    <h2 style="margin:0;">Checkout</h2>
</div>

<div class="card">
    <form class="toolbar" method="post" style="margin:0; flex-wrap:wrap;">
        <input type="hidden" name="action" value="add">
        <select name="warehouse" title="Warehouse">
            <?php foreach (warehouseNames() as $name): ?>
                <option value="<?= e($name) ?>" <?= $name === ($cart['warehouse'] ?? 'Main') ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="customer_id" title="Customer">
            <option value="0">Walk-in</option>
            <?php foreach (loadCustomers() as $customer): ?>
                <?php if (!customerIsActive($customer) && (int) ($cart['customer_id'] ?? 0) !== (int) $customer['id']) { continue; } ?>
                <option value="<?= (int) $customer['id'] ?>" <?= (int) ($cart['customer_id'] ?? 0) === (int) $customer['id'] ? 'selected' : '' ?>><?= e($customer['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="code" placeholder="Scan or type a barcode" autofocus style="flex:1; min-width:180px;">
        <button class="btn btn-primary" type="submit">Add</button>
    </form>
</div>

<?php if (!$cart['items']): ?>
    <div class="card"><p style="margin:0; color:var(--muted);">The cart is empty. Scan a product code such as PRD000001.</p></div>
<?php else: ?>
<form method="post" id="cart-form">
<div class="pos-grid">
    <div class="card">
        <table>
            <thead>
            <tr><th>Code</th><th>Product</th><th>Price</th><th>Qty</th><th>Discount</th><th>Line</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($cart['items'] as $item): ?>
                <?php
                $line = (float) $item['price'] * (int) $item['quantity'];
                $lineType = ($item['discount_type'] ?? 'percent') === 'amount' ? 'amount' : 'percent';
                $lineValue = (float) ($item['discount_value'] ?? 0);
                $pid = (int) $item['product_id'];
                $lineProduct = findProductById($products, $pid);
                $piecePrice = is_array($lineProduct) ? $lineProduct['price'] : $item['price'];
                $boxUnitPrice = $lineProduct ? boxPrice($lineProduct) : $item['price'];
                ?>
                <tr data-price="<?= e((string) $item['price']) ?>" data-piece-price="<?= e((string) $piecePrice) ?>" data-box-price="<?= e((string) $boxUnitPrice) ?>">
                    <td><code class="code"><?= e($item['code']) ?></code></td>
                    <td>
                        <?= e($item['name']) ?>
                        <div style="color:var(--muted); font-size:0.8rem;"><?= productWarehouseQty(findProductById($products, (int) $item['product_id']) ?? ['quantity' => 0], (string) ($cart['warehouse'] ?? 'Main')) ?> on hand in <?= e((string) ($cart['warehouse'] ?? 'Main')) ?></div>
                    </td>
                    <td class="unit-price">$<?= number_format($item['price'], 2) ?></td>
                    <td>
                        <?php
                        $perBox = $lineProduct ? piecesPerBox($lineProduct) : 0;
                        $tracked = $lineProduct && !empty($lineProduct['track_serial']);
                        $onHandLine = (int) ($stockLeft[$item['product_id']] ?? 0);
                        $maxQty = (($item['sell_as'] ?? '') === 'box' && $perBox > 1) ? max(1, intdiv($onHandLine, $perBox)) : max(1, $onHandLine);
                        ?>
                        <?php if ($tracked): ?>
                            <input type="hidden" name="qty[<?= $pid ?>]" value="<?= (int) $item['quantity'] ?>">
                            <div><?= (int) $item['quantity'] ?> serial<?= (int) $item['quantity'] === 1 ? '' : 's' ?></div>
                            <div style="color:var(--muted); font-size:0.75rem;"><?= e(implode(', ', $item['serials'] ?? [])) ?></div>
                        <?php else: ?>
                            <input class="qty-input" type="number" name="qty[<?= $pid ?>]" min="1" max="<?= $maxQty ?>" value="<?= (int) $item['quantity'] ?>">
                            <?php if ($perBox > 1): ?>
                                <select class="sell-unit" name="sell_as[<?= $pid ?>]" style="margin-top:4px;">
                                    <option value="piece" <?= ($item['sell_as'] ?? 'piece') !== 'box' ? 'selected' : '' ?>>piece</option>
                                    <option value="box" <?= ($item['sell_as'] ?? '') === 'box' ? 'selected' : '' ?>>box of <?= $perBox ?></option>
                                </select>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="disc-cell">
                            <input class="disc-input" type="number" name="line_discount_value[<?= $pid ?>]" min="0" step="0.01" value="<?= e((string) $lineValue) ?>">
                            <select class="disc-type" name="line_discount_type[<?= $pid ?>]">
                                <option value="percent" <?= $lineType === 'percent' ? 'selected' : '' ?>>%</option>
                                <option value="amount" <?= $lineType === 'amount' ? 'selected' : '' ?>>$</option>
                            </select>
                        </div>
                    </td>
                    <td class="line-total">$<?= number_format($line - lineDiscountAmount($item), 2) ?></td>
                    <td><button class="btn btn-danger" type="submit" name="remove_id" value="<?= $pid ?>">Remove</button></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="toolbar" style="margin:16px 0 0;">
            <button class="btn btn-outline" type="submit" name="action" value="update">Update Cart</button>
            <button class="btn btn-outline" type="submit" name="action" value="clear">Clear</button>
        </div>
    </div>

    <div class="card">
        <h2 style="margin-top:0;">Payment</h2>
        <div class="pos-field">
            <label>Warehouse</label>
            <select name="warehouse">
                <?php foreach (warehouseNames() as $name): ?>
                    <option value="<?= e($name) ?>" <?= $name === ($cart['warehouse'] ?? 'Main') ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="pos-field">
            <label>Customer</label>
            <select name="customer_id">
                <option value="0">Walk-in</option>
                <?php foreach (loadCustomers() as $customer): ?>
                    <?php if (!customerIsActive($customer) && (int) ($cart['customer_id'] ?? 0) !== (int) $customer['id']) { continue; } ?>
                    <option value="<?= (int) $customer['id'] ?>" <?= (int) ($cart['customer_id'] ?? 0) === (int) $customer['id'] ? 'selected' : '' ?>><?= e($customer['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="pos-field">
            <label>Whole receipt discount</label>
            <div style="display:flex; gap:8px;">
                <input type="number" name="discount_value" id="discount-value" min="0" step="0.01" value="<?= e((string) $cart['discount_value']) ?>">
                <select name="discount_type" id="discount-type" style="width:120px;">
                    <option value="percent" <?= $cart['discount_type'] === 'percent' ? 'selected' : '' ?>>%</option>
                    <option value="amount" <?= $cart['discount_type'] === 'amount' ? 'selected' : '' ?>>$</option>
                </select>
            </div>
            <div style="color:var(--muted); font-size:0.78rem; margin-top:4px;">Leave at 0 to discount only the items you choose.</div>
        </div>
        <div class="pos-field">
            <label>Tax rate (%)</label>
            <input type="number" name="tax_rate" id="tax-rate" min="0" max="100" step="0.01" value="<?= e((string) $cart['tax_rate']) ?>">
        </div>
        <div class="pos-field">
            <label>Payment</label>
            <select name="payment_type" id="payment-type">
                <?php foreach (paymentTypeOptions() as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $cart['payment_type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="pos-field" id="cash-field">
            <label>Cash received</label>
            <input type="number" name="amount_paid" id="amount-paid" min="0" step="0.01" inputmode="decimal" value="<?= e((string) $cart['amount_paid']) ?>">
        </div>

        <div class="money-row"><span>Subtotal</span><strong id="subtotal">$<?= number_format($totals['subtotal'], 2) ?></strong></div>
        <div class="money-row"><span>Item discounts</span><strong id="item-discount">-$<?= number_format($totals['item_discount'], 2) ?></strong></div>
        <div class="money-row"><span>Receipt discount</span><strong id="discount">-$<?= number_format($totals['receipt_discount'], 2) ?></strong></div>
        <div class="money-row"><span>Tax</span><strong id="tax">$<?= number_format($totals['tax'], 2) ?></strong></div>
        <div class="money-row total"><span>Total</span><span id="grand-total">$<?= number_format($totals['total'], 2) ?></span></div>
        <div class="money-row" id="change-row"><span>Change</span><strong id="change-due">$0.00</strong></div>

        <button class="btn btn-primary" type="submit" name="action" value="checkout" style="width:100%; margin-top:16px;">Complete Sale</button>
    </div>
</div>
</form>
<?php endif; ?>

<script>
(function () {
    var form = document.getElementById('cart-form');
    if (!form) return;
    var cashField = document.getElementById('cash-field');
    var changeRow = document.getElementById('change-row');

    function cents(n) {
        return Math.round((Math.round(n * 1000) / 1000) * 100);
    }
    function money(n) {
        return '$' + (cents(n) / 100).toFixed(2);
    }
    form.querySelectorAll('input[type="number"]').forEach(function (input) {
        input.addEventListener('wheel', function (event) {
            event.preventDefault();
        }, { passive: false });
    });
    function refresh() {
        var subtotal = 0;
        var itemDiscount = 0;
        form.querySelectorAll('tr[data-price]').forEach(function (row) {
            var unit = row.querySelector('.sell-unit');
            if (unit) {
                row.setAttribute('data-price', unit.value === 'box' ? row.getAttribute('data-box-price') : row.getAttribute('data-piece-price'));
                var priceCell = row.querySelector('.unit-price');
                if (priceCell) priceCell.textContent = money(parseFloat(row.getAttribute('data-price')) || 0);
            }
            var price = parseFloat(row.getAttribute('data-price')) || 0;
            var qtyEl = row.querySelector('.qty-input') || row.querySelector('input[name^="qty"]');
            var qty = parseInt(qtyEl ? qtyEl.value : '0', 10) || 0;
            var gross = cents(price * qty) / 100;
            var discInput = row.querySelector('.disc-input');
            var discType = row.querySelector('.disc-type');
            var discValue = parseFloat(discInput ? discInput.value : '0') || 0;
            var lineOff = discType && discType.value === 'amount'
                ? Math.min(Math.max(discValue, 0), gross)
                : gross * Math.min(Math.max(discValue, 0), 100) / 100;
            lineOff = cents(lineOff) / 100;
            subtotal += gross;
            itemDiscount += lineOff;
            var cell = row.querySelector('.line-total');
            if (cell) cell.textContent = money(gross - lineOff);
        });
        subtotal = cents(subtotal) / 100;
        itemDiscount = cents(itemDiscount) / 100;
        var afterItems = cents(subtotal - itemDiscount) / 100;
        var discountValue = parseFloat(document.getElementById('discount-value').value) || 0;
        var discountType = document.getElementById('discount-type').value;
        var receiptDiscount = discountType === 'percent'
            ? afterItems * Math.min(Math.max(discountValue, 0), 100) / 100
            : Math.min(Math.max(discountValue, 0), afterItems);
        receiptDiscount = cents(receiptDiscount) / 100;
        var discount = cents(itemDiscount + receiptDiscount) / 100;
        var taxRate = Math.min(100, Math.max(0, parseFloat(document.getElementById('tax-rate').value) || 0));
        var tax = cents((subtotal - discount) * taxRate / 100) / 100;
        var total = cents(subtotal - discount + tax) / 100;
        document.getElementById('subtotal').textContent = money(subtotal);
        document.getElementById('item-discount').textContent = '-' + money(itemDiscount);
        document.getElementById('discount').textContent = '-' + money(receiptDiscount);
        document.getElementById('tax').textContent = money(tax);
        document.getElementById('grand-total').textContent = money(total);

        var isCash = document.getElementById('payment-type').value === 'cash';
        cashField.style.display = isCash ? '' : 'none';
        changeRow.style.display = isCash ? '' : 'none';
        var paid = parseFloat(document.getElementById('amount-paid').value) || 0;
        var change = Math.max(0, (cents(paid) - cents(total)) / 100);
        document.getElementById('change-due').textContent = money(change);
    }
    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    refresh();
})();
</script>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
