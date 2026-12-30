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
    $canEditSale = userHasPage('sale', 'edit');
    require __DIR__ . '/includes/layout_top.php';
    ?>
<style>
    .sr-page { max-width: 1100px; margin: 0 auto; }
    .sr-hero { margin-bottom: 16px; }
    .sr-hero-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .sr-hero h2 { margin: 0; font-size: 1.4rem; }
    .sr-hero p { margin: 6px 0 0; color: var(--muted); font-size: 0.9rem; white-space: nowrap; }
    .page-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
    .page-tabs a {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 9px 14px; border-radius: 999px; text-decoration: none;
        border: 1px solid var(--border-strong); color: var(--text); background: var(--surface);
        font-size: 0.9rem; font-weight: 600;
    }
    .page-tabs a.active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .page-tabs a .nav-ico { width: 15px; height: 15px; }
    .sr-cta {
        display: flex; align-items: flex-start; gap: 18px; flex-wrap: wrap;
        padding: 22px; margin-bottom: 16px; border-radius: 14px; border: 1px solid var(--border);
        background: linear-gradient(155deg, rgba(47, 111, 237, 0.14) 0%, rgba(47, 111, 237, 0.03) 55%, transparent 80%), var(--surface);
        box-shadow: 0 10px 28px rgba(20, 22, 28, 0.06);
    }
    .sr-ico {
        width: 52px; height: 52px; border-radius: 50%; flex: 0 0 52px;
        display: flex; align-items: center; justify-content: center;
        background: var(--primary); color: #fff; box-shadow: 0 6px 14px rgba(47, 111, 237, 0.32);
    }
    .sr-ico svg { width: 24px; height: 24px; }
    .sr-cta-copy { flex: 1 1 240px; min-width: 0; }
    .sr-cta h3 { margin: 0 0 4px; font-size: 1.12rem; }
    .sr-cta p { margin: 0; color: var(--muted); font-size: 0.88rem; }
    .sr-find { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-left: auto; }
    .sr-find input[type=text] {
        width: 280px; height: 38px; box-sizing: border-box; padding: 8px 12px;
        border: 1px solid var(--border-strong); border-radius: 6px; font-size: 0.95rem;
        background: var(--surface); color: var(--text);
    }
    .sr-find .btn, .sr-actions .btn {
        height: 38px; min-height: 38px; box-sizing: border-box; padding: 0 16px;
        display: inline-flex; align-items: center; justify-content: center; font-size: 0.9rem; line-height: 1;
    }
    .sr-card { padding: 0; overflow: hidden; border-radius: 14px; box-shadow: 0 10px 28px rgba(20, 22, 28, 0.06); }
    .sr-invoice {
        display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap;
        padding: 16px 18px; border-bottom: 1px solid var(--border);
    }
    .sr-invoice h3 { margin: 0 0 4px; font-size: 1.15rem; }
    .sr-meta { color: var(--muted); font-size: 0.85rem; }
    .sr-pills { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .sr-pill { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; background: var(--code-bg); color: var(--text); }
    .sr-pill.warn { background: var(--danger-bg); color: var(--danger); }
    .sr-wh { display: flex; flex-direction: column; gap: 4px; }
    .sr-wh label { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); }
    .sr-wh select {
        height: 38px; min-width: 160px; padding: 8px; border: 1px solid var(--border-strong);
        border-radius: 6px; background: var(--surface); color: var(--text); font-size: 0.9rem;
    }
    .sr-table { width: 100%; border-collapse: separate; border-spacing: 0; }
    .sr-table th {
        text-align: left; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.06em;
        text-transform: uppercase; color: var(--muted); background: var(--bg);
        border-bottom: 1px solid var(--border); padding: 12px 16px; white-space: nowrap;
    }
    .sr-table td { padding: 12px 16px; border-bottom: 1px solid var(--border); vertical-align: middle; font-size: 0.92rem; }
    .sr-table tr:last-child td { border-bottom: none; }
    .sr-table tbody tr:hover td { background: var(--row-hover); }
    .sr-table .num { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .sr-prod { font-weight: 650; }
    .sr-code { margin-top: 2px; }
    .sr-qty {
        width: 88px; height: 38px; box-sizing: border-box; padding: 8px;
        border: 1px solid var(--border-strong); border-radius: 6px; background: var(--surface); color: var(--text);
    }
    .sr-serials { display: flex; flex-direction: column; gap: 6px; }
    .sr-serials label { display: flex; align-items: center; gap: 8px; font-size: 0.88rem; }
    .sr-actions { padding: 14px 18px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; }
    .sr-empty { padding: 28px 16px; text-align: center; color: var(--muted); }
    @media (max-width: 700px) {
        .sr-find { margin-left: 0; width: 100%; }
        .sr-find input[type=text] { width: 100%; flex: 1; }
        .sr-find .btn { width: 100%; }
    }
</style>
<div class="sr-page">
    <div class="sr-hero">
        <div class="sr-hero-top">
            <h2>Sale &amp; Return</h2>
            <span style="display:flex; gap:8px; flex-wrap:wrap;">
                <a class="btn btn-outline" href="index.php">Back</a>
                <a class="btn btn-outline" href="sales.php">Sales History</a>
            </span>
        </div>
        <p>Scan the receipt barcode or type the invoice number. Returned items go back into the warehouse you choose.</p>
    </div>
    <div class="page-tabs">
        <a href="sale.php"><?= $navIcon('sale') ?>Sale</a>
        <a href="sale.php?tab=return" class="active"><?= $navIcon('return') ?>Return</a>
    </div>
    <div class="sr-cta">
        <span class="sr-ico" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 3v6h6"/></svg>
        </span>
        <div class="sr-cta-copy">
            <h3>Find a receipt</h3>
            <p>Use the barcode on the printed receipt, or type INV… / the sale number.</p>
        </div>
        <form class="sr-find" method="get">
            <input type="hidden" name="tab" value="return">
            <input type="text" name="invoice" placeholder="Scan receipt barcode" value="<?= e($invoice) ?>" <?= $sale ? '' : 'autofocus' ?>>
            <button class="btn btn-primary" type="submit">Find</button>
        </form>
    </div>
    <?php if ($error !== ''): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>
    <?php if ($invoice !== '' && !$sale): ?>
        <div class="card sr-card"><div class="sr-empty">No sale matches <code class="code"><?= e($invoice) ?></code>.</div></div>
    <?php elseif ($sale): ?>
        <?php if (!empty($sale['voided'])): ?>
            <div class="card sr-card"><div class="sr-empty">This sale was voided and cannot be returned.</div></div>
        <?php else: ?>
        <form method="post" class="card sr-card">
            <input type="hidden" name="tab" value="return">
            <input type="hidden" name="action" value="return">
            <input type="hidden" name="invoice" value="<?= e($sale['invoice_no']) ?>">
            <div class="sr-invoice">
                <div>
                    <h3><?= e($sale['invoice_no']) ?></h3>
                    <div class="sr-meta"><?= e($sale['created_at']) ?><?= !empty($sale['customer_name']) ? ' · ' . e($sale['customer_name']) : '' ?></div>
                    <div class="sr-pills">
                        <span class="sr-pill"><?= e(paymentTypeLabel($sale['payment_type'] ?? '')) ?></span>
                        <span class="sr-pill">$<?= number_format((float) ($sale['total'] ?? 0), 2) ?></span>
                    </div>
                </div>
                <div class="sr-wh">
                    <label for="return-wh">Put stock back in</label>
                    <select id="return-wh" name="warehouse">
                        <?php foreach (warehouseNames() as $name): ?>
                            <option value="<?= e($name) ?>" <?= $name === ($sale['warehouse'] ?? 'Main') ? 'selected' : '' ?>><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <table class="sr-table">
                <thead><tr><th>Product</th><th class="num">Sold</th><th class="num">Already returned</th><th class="num">Return now</th></tr></thead>
                <tbody>
                <?php foreach ($sale['items'] as $item): ?>
                    <?php
                    $left = (int) $item['quantity'] - saleReturnedQty($item);
                    $unit = (($item['sell_as'] ?? '') === 'box') ? ' box' : '';
                    $openSerials = array_values(array_diff($item['serials'] ?? [], $item['returned_serials'] ?? []));
                    ?>
                    <tr>
                        <td>
                            <div class="sr-prod"><?= e($item['name']) ?></div>
                            <div class="sr-code"><code class="code"><?= e($item['code']) ?></code></div>
                        </td>
                        <td class="num"><?= (int) $item['quantity'] ?><?= e($unit) ?></td>
                        <td class="num"><?= saleReturnedQty($item) ?><?= e($unit) ?></td>
                        <td class="num">
                            <?php if ($openSerials): ?>
                                <div class="sr-serials">
                                <?php foreach ($openSerials as $serial): ?>
                                    <label><input type="checkbox" name="serials[<?= (int) $item['product_id'] ?>][]" value="<?= e($serial) ?>"> <?= e($serial) ?></label>
                                <?php endforeach; ?>
                                </div>
                            <?php elseif ($left < 1): ?>
                                <span class="sr-pill">All back</span>
                            <?php else: ?>
                                <input class="sr-qty" type="number" name="qty[<?= (int) $item['product_id'] ?>]" min="0" max="<?= $left ?>" value="0">
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($canEditSale): ?>
            <div class="sr-actions"><button class="btn btn-primary" type="submit">Save return</button></div>
            <?php endif; ?>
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
        try {
            $sale = completeSale($products, $movements, $sales, $cart);
        } catch (RuntimeException $e) {
            saveSaleCart($cart);
            flash($e->getMessage(), 'error');
            header('Location: sale.php');
            exit;
        }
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
    .sr-page { margin: 0 auto; }
    .sr-hero { margin-bottom: 16px; }
    .sr-hero-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .sr-hero h2 { margin: 0; font-size: 1.4rem; }
    .sr-hero p { margin: 6px 0 0; color: var(--muted); font-size: 0.9rem; white-space: nowrap; }
    .page-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
    .page-tabs a {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 9px 14px; border-radius: 999px; text-decoration: none;
        border: 1px solid var(--border-strong); color: var(--text); background: var(--surface);
        font-size: 0.9rem; font-weight: 600;
    }
    .page-tabs a.active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .page-tabs a .nav-ico { width: 15px; height: 15px; }
    .sr-scan {
        display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
        padding: 16px 18px; margin-bottom: 16px; border-radius: 14px; border: 1px solid var(--border);
        background: linear-gradient(155deg, rgba(26, 122, 62, 0.14) 0%, rgba(26, 122, 62, 0.03) 55%, transparent 80%), var(--surface);
        box-shadow: 0 10px 28px rgba(20, 22, 28, 0.06);
    }
    .sr-scan select, .sr-scan input[type=text] {
        height: 38px; box-sizing: border-box; padding: 8px 10px;
        border: 1px solid var(--border-strong); border-radius: 6px;
        background: var(--surface); color: var(--text); font-size: 0.9rem;
    }
    .sr-scan select { min-width: 140px; }
    .sr-scan input[type=text] { flex: 1 1 220px; min-width: 180px; }
    .sr-scan .btn {
        height: 38px; min-height: 38px; box-sizing: border-box; padding: 0 16px;
        display: inline-flex; align-items: center; justify-content: center; font-size: 0.9rem; line-height: 1;
    }
    .pos-grid { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(280px, 0.7fr); gap: 16px; align-items: start; }
    @media (max-width: 980px) { .pos-grid { grid-template-columns: 1fr; } }
    .pos-card { padding: 0; overflow: hidden; border-radius: 14px; box-shadow: 0 10px 28px rgba(20, 22, 28, 0.06); }
    .pos-card h3 {
        margin: 0; padding: 14px 16px; font-size: 0.95rem; border-bottom: 1px solid var(--border);
        display: flex; align-items: center; justify-content: space-between;
    }
    .pos-card h3 span { color: var(--muted); font-weight: 600; font-size: 0.78rem; }
    .pos-table { width: 100%; border-collapse: separate; border-spacing: 0; }
    .pos-table th {
        text-align: left; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.06em;
        text-transform: uppercase; color: var(--muted); background: var(--bg);
        border-bottom: 1px solid var(--border); padding: 12px 14px; white-space: nowrap;
    }
    .pos-table td { padding: 12px 14px; border-bottom: 1px solid var(--border); vertical-align: middle; font-size: 0.92rem; }
    .pos-table tbody tr:last-child td { border-bottom: none; }
    .pos-table tbody tr:hover td { background: var(--row-hover); }
    .pos-table .num { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .pos-prod { font-weight: 650; }
    .pos-sub { color: var(--muted); font-size: 0.78rem; margin-top: 3px; }
    .pos-foot { padding: 12px 16px; border-top: 1px solid var(--border); display: flex; gap: 8px; flex-wrap: wrap; }
    .pos-pay { padding: 16px 18px 18px; }
    .money-row { display: flex; justify-content: space-between; margin: 8px 0; font-size: 0.95rem; }
    .money-row.total { font-size: 1.25rem; font-weight: 700; margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--border); }
    .pos-field { margin-top: 12px; }
    .pos-field label { display: block; font-size: 0.82rem; font-weight: 600; margin-bottom: 4px; }
    .pos-field input, .pos-field select { width: 100%; height: 38px; box-sizing: border-box; padding: 8px; border: 1px solid var(--border-strong); border-radius: 6px; background: var(--surface); color: var(--text); font-size: 0.95rem; }
    .qty-input, .disc-input { width: 72px; height: 34px; box-sizing: border-box; padding: 6px; border: 1px solid var(--border-strong); border-radius: 6px; background: var(--surface); color: var(--text); }
    .disc-cell { display: flex; gap: 6px; align-items: center; }
    .disc-type, .sell-unit { width: 64px; height: 34px; box-sizing: border-box; padding: 6px; border: 1px solid var(--border-strong); border-radius: 6px; background: var(--surface); color: var(--text); }
    .sell-unit { width: auto; margin-top: 4px; }
    .ua-btn {
        box-sizing: border-box; width: 32px; height: 32px; padding: 0;
        display: inline-flex; align-items: center; justify-content: center;
        border: none; border-radius: 50%; background: transparent; color: var(--danger);
        cursor: pointer; line-height: 0;
    }
    .ua-btn svg { width: 16px; height: 16px; display: block; }
    .ua-btn:hover { background: var(--danger-bg); }
    .sr-empty { padding: 28px 16px; text-align: center; color: var(--muted); }
    .pay-go { width: 100%; margin-top: 16px; height: 42px; font-size: 1rem; }
</style>

<div class="sr-page">
    <div class="sr-hero">
        <div class="sr-hero-top">
            <h2>Sale &amp; Return</h2>
            <span style="display:flex; gap:8px; flex-wrap:wrap;">
                <a class="btn btn-outline" href="index.php">Back</a>
                <a class="btn btn-outline" href="sales.php">Sales History</a>
            </span>
        </div>
        <p>Scan a product into the cart, then take payment. Use Return to put items back on the shelf.</p>
    </div>
<div class="page-tabs">
    <a href="sale.php" class="active"><?= $navIcon('sale') ?>Sale</a>
    <a href="sale.php?tab=return"><?= $navIcon('return') ?>Return</a>
</div>

<form class="sr-scan" method="post">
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
            <option value="<?= (int) $customer['id'] ?>" <?= (int) ($cart['customer_id'] ?? 0) === (int) $customer['id'] ? 'selected' : '' ?>><?= e(customerCode((int) $customer['id']) . ' · ' . $customer['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <input type="text" name="code" placeholder="Scan or type a barcode" autofocus>
    <button class="btn btn-primary" type="submit">Add</button>
</form>

<?php if (!$cart['items']): ?>
    <div class="card pos-card"><div class="sr-empty">The cart is empty. Scan a product code such as PRD000001.</div></div>
<?php else: ?>
<form method="post" id="cart-form">
<div class="pos-grid">
    <div class="card pos-card">
        <h3>Cart <span><?= count($cart['items']) ?> item<?= count($cart['items']) === 1 ? '' : 's' ?></span></h3>
        <table class="pos-table">
            <thead>
            <tr><th>Code</th><th>Product</th><th class="num">Price</th><th>Qty</th><th>Discount</th><th class="num">Line</th><th></th></tr>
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
                        <div class="pos-prod"><?= e($item['name']) ?></div>
                        <div class="pos-sub"><?= productWarehouseQty(findProductById($products, (int) $item['product_id']) ?? ['quantity' => 0], (string) ($cart['warehouse'] ?? 'Main')) ?> on hand in <?= e((string) ($cart['warehouse'] ?? 'Main')) ?></div>
                    </td>
                    <td class="unit-price num">$<?= number_format($item['price'], 2) ?></td>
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
                    <td class="line-total num">$<?= number_format($line - lineDiscountAmount($item), 2) ?></td>
                    <td>
                        <button class="ua-btn" type="submit" name="remove_id" value="<?= $pid ?>" title="Remove" aria-label="Remove">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="pos-foot">
            <button class="btn btn-outline" type="submit" name="action" value="update">Update Cart</button>
            <button class="btn btn-outline" type="submit" name="action" value="clear">Clear</button>
        </div>
    </div>

    <div class="card pos-card">
        <h3>Payment</h3>
        <div class="pos-pay">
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
                    <option value="<?= (int) $customer['id'] ?>" <?= (int) ($cart['customer_id'] ?? 0) === (int) $customer['id'] ? 'selected' : '' ?>><?= e(customerCode((int) $customer['id']) . ' · ' . $customer['name']) ?></option>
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

        <button class="btn btn-primary pay-go" type="submit" name="action" value="checkout">Complete Sale</button>
        </div>
    </div>
</div>
</form>
<?php endif; ?>
</div>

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
