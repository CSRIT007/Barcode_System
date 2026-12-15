<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('suppliers', 'edit');

$supplier = findSupplier((int) ($_GET['id'] ?? $_POST['supplier_id'] ?? 0));
if ($supplier === null) {
    flash('Supplier not found.', 'error');
    header('Location: warehouses.php?tab=suppliers');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'order') {
        $lines = [];
        foreach ($_POST['code'] ?? [] as $i => $code) {
            $lines[] = ['code' => $code, 'qty' => $_POST['qty'][$i] ?? 0, 'cost' => $_POST['cost'][$i] ?? 0];
        }
        $error = createPurchaseOrder((int) $supplier['id'], trim($_POST['warehouse'] ?? 'Main'), $lines);
    } elseif ($action === 'receive') {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $order = null;
        foreach (loadOrders() as $row) {
            if ((int) $row['id'] === $orderId && (int) $row['supplier_id'] === (int) $supplier['id']) {
                $order = $row;
                break;
            }
        }
        if ($order === null) {
            $error = 'Order not found.';
        } else {
            $lines = [];
            foreach ($order['items'] as $item) {
                $qty = (int) ($_POST['receive_qty'][$item['product_id']] ?? 0);
                $left = (int) $item['quantity'] - (int) $item['received'];
                if ($qty <= 0) {
                    continue;
                }
                if ($qty > $left) {
                    $error = $item['name'] . ' has only ' . $left . ' still on order.';
                    break;
                }
                $serialText = (string) ($_POST['serials'][$item['product_id']] ?? '');
                $serials = preg_split('/\r\n|\r|\n|,/', $serialText) ?: [];
                $lines[] = ['code' => $item['code'], 'qty' => $qty, 'cost' => $item['cost'], 'serials' => $serials];
            }
            if ($error === '' && !$lines) {
                $error = 'Enter a quantity that arrived.';
            }
            if ($error === '') {
                $paidRaw = trim((string) ($_POST['paid_now'] ?? ''));
                $paid = $paidRaw === '' ? -1 : (float) $paidRaw;
                $error = receiveGoods($supplier['name'], (string) $order['warehouse'], $lines, $paid, $orderId);
            }
        }
    } elseif ($action === 'pay') {
        $error = paySupplierBill((int) ($_POST['purchase_id'] ?? 0), (float) ($_POST['amount'] ?? 0));
    }
    if ($error === '') {
        flash('Supplier record saved.');
        header('Location: supplier.php?id=' . (int) $supplier['id']);
        exit;
    }
}

$orders = array_values(array_filter(loadOrders(), function ($row) use ($supplier) {
    return (int) ($row['supplier_id'] ?? 0) === (int) $supplier['id'];
}));
usort($orders, function ($a, $b) {
    return strcmp($b['created_at'], $a['created_at']);
});
$bills = array_values(array_filter(jsonList(PURCHASES_FILE, []), function ($row) use ($supplier) {
    return strcasecmp((string) ($row['supplier'] ?? ''), $supplier['name']) === 0;
}));
usort($bills, function ($a, $b) {
    return strcmp($b['created_at'], $a['created_at']);
});

$pageTitle = $supplier['name'];
require __DIR__ . '/includes/layout_top.php';
?>
<div class="card">
    <div class="toolbar" style="justify-content:space-between;">
        <h2 style="margin:0;"><?= e($supplier['name']) ?></h2>
        <a class="btn btn-outline" href="warehouses.php?tab=suppliers">All suppliers</a>
    </div>
    <p style="color:var(--muted);"><?= e($supplier['phone'] ?? '') ?> · Owed $<?= number_format(supplierBalance($supplier['name']), 2) ?></p>
    <?php if ($error !== ''): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>

    <h3>New order</h3>
    <form method="post">
        <input type="hidden" name="action" value="order">
        <input type="hidden" name="supplier_id" value="<?= (int) $supplier['id'] ?>">
        <label>Deliver to</label>
        <select name="warehouse">
            <?php foreach (warehouseNames() as $name): ?>
                <option value="<?= e($name) ?>"><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
        <table>
            <thead><tr><th>Barcode or code</th><th>Qty ordered</th><th>Purchase price</th></tr></thead>
            <tbody>
            <?php for ($i = 0; $i < 4; $i++): ?>
                <tr>
                    <td><input type="text" name="code[]" placeholder="Scan barcode"></td>
                    <td><input type="number" name="qty[]" min="0" value="0" style="width:90px;"></td>
                    <td><input type="number" name="cost[]" min="0" step="0.01" value="0" style="width:120px;"></td>
                </tr>
            <?php endfor; ?>
            </tbody>
        </table>
        <button class="btn btn-primary" type="submit" style="margin-top:12px;">Save order</button>
    </form>
</div>

<?php foreach ($orders as $order): ?>
    <?php if (($order['status'] ?? '') === 'received') { continue; } ?>
    <div class="card">
        <h3 style="margin-top:0;"><?= e($order['order_no']) ?> · <?= e($order['status']) ?> · <?= e($order['warehouse']) ?></h3>
        <form method="post">
            <input type="hidden" name="action" value="receive">
            <input type="hidden" name="supplier_id" value="<?= (int) $supplier['id'] ?>">
            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
            <table>
                <thead><tr><th>Product</th><th>Ordered</th><th>Arrived</th><th>Arrive now</th><th>Serials</th></tr></thead>
                <tbody>
                <?php foreach ($order['items'] as $item): ?>
                    <?php $left = (int) $item['quantity'] - (int) $item['received']; ?>
                    <tr>
                        <td><?= e($item['name']) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><?= (int) $item['received'] ?></td>
                        <td><input type="number" name="receive_qty[<?= (int) $item['product_id'] ?>]" min="0" max="<?= $left ?>" value="0" style="width:90px;" <?= $left <= 0 ? 'disabled' : '' ?>></td>
                        <td><textarea name="serials[<?= (int) $item['product_id'] ?>]" rows="2" placeholder="One per piece, if this item uses serials"></textarea></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <label style="margin-top:12px;">Paid now <span class="hint">Leave blank to pay this delivery in full. Enter 0 to owe it.</span></label>
            <input type="number" name="paid_now" min="0" step="0.01" style="max-width:180px;">
            <button class="btn btn-primary" type="submit" style="margin-top:12px;">Receive this delivery</button>
        </form>
    </div>
<?php endforeach; ?>

<div class="card">
    <h3 style="margin-top:0;">Receipts</h3>
    <?php if (!$bills): ?>
        <p style="color:var(--muted);">Nothing received from this supplier yet.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>No.</th><th>Date</th><th>Total</th><th>Paid</th><th>Owed</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($bills as $bill): ?>
            <tr>
                <td><code class="code"><?= e($bill['receive_no']) ?></code></td>
                <td><?= e($bill['created_at']) ?></td>
                <td>$<?= number_format((float) ($bill['total'] ?? 0), 2) ?></td>
                <td>$<?= number_format((float) ($bill['paid'] ?? 0), 2) ?></td>
                <td>$<?= number_format((float) ($bill['balance'] ?? 0), 2) ?></td>
                <td>
                    <?php if ((float) ($bill['balance'] ?? 0) > 0): ?>
                    <form method="post" class="toolbar" style="margin:0;">
                        <input type="hidden" name="action" value="pay">
                        <input type="hidden" name="supplier_id" value="<?= (int) $supplier['id'] ?>">
                        <input type="hidden" name="purchase_id" value="<?= (int) $bill['id'] ?>">
                        <input type="number" name="amount" min="0.01" step="0.01" value="<?= e((string) $bill['balance']) ?>" style="width:110px;">
                        <button class="btn btn-outline" type="submit">Pay</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
