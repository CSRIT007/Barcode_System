<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('products', 'edit');

$products = loadProducts();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$product = findProductById($products, $id);

if ($product === null) {
    flash('Product not found.', 'error');
    header('Location: index.php');
    exit;
}

$categories = categoryNames();
$suppliers = getSuppliers($products);
$units = unitOptions();

$errors = [];
$old = [
    'name' => $product['name'],
    'category' => $product['category'],
    'model' => $product['model'] ?? '',
    'unit' => $product['unit'] ?? 'pcs',
    'cost' => productCost($product),
    'price' => $product['price'],
    'reorder_level' => productReorderLevel($product),
    'supplier' => $product['supplier'] ?? '',
    'description' => $product['description'] ?? '',
    'retail_barcode' => $product['retail_barcode'] ?? '',
    'expiry_date' => $product['expiry_date'] ?? '',
    'warehouse' => $product['warehouse'] ?? 'Main',
    'pieces_per_box' => (int) ($product['pieces_per_box'] ?? 0) > 1 ? (string) $product['pieces_per_box'] : '',
    'box_price' => (float) ($product['box_price'] ?? 0) > 0 ? (string) $product['box_price'] : '',
    'track_serial' => !empty($product['track_serial']) ? '1' : '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['name'] = trim($_POST['name'] ?? '');
    $old['model'] = trim($_POST['model'] ?? '');

    $old['category'] = trim($_POST['category'] ?? '');

    $supplierSelected = trim($_POST['supplier'] ?? '');
    $newSupplier = trim($_POST['new_supplier'] ?? '');
    $old['supplier'] = $newSupplier !== '' ? $newSupplier : $supplierSelected;

    $old['unit'] = trim($_POST['unit'] ?? '');
    $old['cost'] = trim($_POST['cost'] ?? '');
    $old['price'] = trim($_POST['price'] ?? '');
    $old['reorder_level'] = trim($_POST['reorder_level'] ?? '');
    $old['description'] = trim($_POST['description'] ?? '');
    $old['retail_barcode'] = trim($_POST['retail_barcode'] ?? '');
    $old['expiry_date'] = trim($_POST['expiry_date'] ?? '');
    $old['warehouse'] = trim($_POST['warehouse'] ?? 'Main');
    $old['pieces_per_box'] = trim($_POST['pieces_per_box'] ?? '');
    $old['box_price'] = trim($_POST['box_price'] ?? '');
    $old['track_serial'] = isset($_POST['track_serial']) ? '1' : '';

    if ($old['name'] === '') {
        $errors[] = 'Name is required.';
    }
    if ($old['category'] === '' || !in_array($old['category'], categoryNames(), true)) {
        $errors[] = 'Choose a category. Add one from the Categories page if it is missing.';
    }
    if ($old['cost'] === '') {
        $old['cost'] = '0';
    }
    if (!is_numeric($old['cost']) || $old['cost'] < 0) {
        $errors[] = 'Purchase price must be a non-negative number.';
    }
    if (!is_numeric($old['price']) || $old['price'] < 0) {
        $errors[] = 'Sale price must be a non-negative number.';
    }
    if ($old['reorder_level'] === '' || !ctype_digit((string) $old['reorder_level'])) {
        $errors[] = 'Reorder level must be a non-negative whole number.';
    }
    $barcodeError = retailBarcodeError($old['retail_barcode'], $products, $id);
    if ($barcodeError !== null) {
        $errors[] = $barcodeError;
    }
    if ($old['pieces_per_box'] === '') {
        $old['pieces_per_box'] = '0';
    }
    if (!ctype_digit((string) $old['pieces_per_box']) || (int) $old['pieces_per_box'] === 1) {
        $errors[] = 'Pieces per box must be blank, or 2 or more.';
    }
    if ($old['box_price'] === '') {
        $old['box_price'] = '0';
    }
    if (!is_numeric($old['box_price']) || (float) $old['box_price'] < 0) {
        $errors[] = 'Box price must be a non-negative number.';
    }

    if (!$errors) {
        updateProduct($products, $id, $old);
        flash("Product \"{$old['name']}\" updated.");
        header('Location: index.php');
        exit;
    }
}

$movements = loadMovements();
$history = array_slice(movementsForProduct($movements, $id), 0, 10);

$pageTitle = 'Edit Product';
require __DIR__ . '/includes/layout_top.php';
?>

<div class="card" style="max-width:720px;">
    <h2 style="margin-top:0;">Edit Product <code class="code"><?= e($product['code']) ?></code></h2>

    <?php if ($errors): ?>
        <div class="errors">
            <ul style="margin:0; padding-left:18px;">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form class="form-grid" method="post">
        <input type="hidden" name="id" value="<?= $id ?>">

        <div class="full">
            <label for="name">Product name</label>
            <input type="text" id="name" name="name" value="<?= e((string) $old['name']) ?>" required>
        </div>

        <div class="full">
            <label for="category">Category <span class="hint"><a href="add.php?tab=categories">Manage categories</a></span></label>
            <select id="category" name="category">
                <option value="">-- Select category --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $cat === $old['category'] ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="full">
            <label for="supplier">Supplier <span class="hint">(optional)</span></label>
            <div style="display:flex; gap:8px;">
                <select id="supplier" name="supplier" style="flex:1;">
                    <option value="">-- Select existing --</option>
                    <?php foreach ($suppliers as $sup): ?>
                        <option value="<?= e($sup) ?>" <?= $sup === $old['supplier'] ? 'selected' : '' ?>><?= e($sup) ?></option>
                    <?php endforeach; ?>
                    <?php if (!$suppliers): ?>
                        <option value="" disabled>No suppliers yet</option>
                    <?php endif; ?>
                </select>
                <button class="btn btn-outline" type="button" id="new-supplier-toggle">+ New Supplier</button>
            </div>
            <input type="text" id="new_supplier" name="new_supplier" placeholder="New supplier name" style="margin-top:6px; display:none;">
        </div>

        <div>
            <label for="unit">Unit</label>
            <select id="unit" name="unit">
                <?php foreach ($units as $u): ?>
                    <option value="<?= e($u) ?>" <?= $u === $old['unit'] ? 'selected' : '' ?>><?= e($u) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="model">Model <span class="hint">(optional)</span></label>
            <input type="text" id="model" name="model" value="<?= e((string) $old['model']) ?>">
        </div>

        <div>
            <label for="cost">Purchase price</label>
            <input type="number" id="cost" name="cost" step="0.01" min="0" value="<?= e((string) $old['cost']) ?>">
        </div>

        <div>
            <label for="price">Sale price</label>
            <input type="number" id="price" name="price" step="0.01" min="0" value="<?= e((string) $old['price']) ?>" required>
        </div>

        <div>
            <label for="retail_barcode">Shop barcode <span class="hint">EAN-13, UPC-A, or EAN-8</span></label>
            <input type="text" id="retail_barcode" name="retail_barcode" value="<?= e((string) $old['retail_barcode']) ?>">
        </div>
        <div>
            <label for="expiry_date">Expiry date</label>
            <input type="date" id="expiry_date" name="expiry_date" value="<?= e((string) $old['expiry_date']) ?>">
        </div>
        <div>
            <label for="warehouse">Home warehouse</label>
            <select id="warehouse" name="warehouse">
                <?php foreach (warehouseNames() as $name): ?>
                    <option value="<?= e($name) ?>" <?= $name === $old['warehouse'] ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="pieces_per_box">Pieces per box <span class="hint">Stock stays in pieces.</span></label>
            <input type="number" id="pieces_per_box" name="pieces_per_box" min="2" step="1" value="<?= e((string) $old['pieces_per_box']) ?>">
        </div>
        <div>
            <label for="box_price">Box price</label>
            <input type="number" id="box_price" name="box_price" min="0" step="0.01" value="<?= e((string) $old['box_price']) ?>">
        </div>
        <div class="full">
            <label><input type="checkbox" name="track_serial" value="1" <?= ($old['track_serial'] ?? '') === '1' ? 'checked' : '' ?>> Track IMEI or serial number</label>
        </div>

        <div>
            <label>Quantity</label>
            <div style="display:flex; align-items:center; gap:10px; padding:7px 0;">
                <strong><?= (int) $product['quantity'] ?> <?= e($product['unit'] ?? 'pcs') ?></strong>
                <a class="btn btn-outline" href="adjust_stock.php?id=<?= $id ?>" style="font-size:0.85rem; padding:5px 10px;">Adjust Stock</a>
            </div>
        </div>

        <div class="full">
            <label for="reorder_level">Reorder Level <span class="hint">(low-stock alert threshold)</span></label>
            <input type="number" id="reorder_level" name="reorder_level" step="1" min="0" value="<?= e((string) $old['reorder_level']) ?>" required style="max-width:200px;">
        </div>

        <div class="full">
            <label for="description">Description / Notes <span class="hint">(optional)</span></label>
            <textarea id="description" name="description" rows="2"><?= e((string) $old['description']) ?></textarea>
        </div>

        <div class="full actions-row">
            <button class="btn btn-primary" type="submit">Save Changes</button>
            <a class="btn btn-outline" href="index.php">Cancel</a>
        </div>
    </form>
</div>

<div class="card" style="max-width:720px;">
    <h2 style="margin-top:0; display:flex; align-items:center; justify-content:space-between;">
        Recent Stock History
        <a class="btn btn-outline" href="adjust_stock.php?id=<?= $id ?>" style="font-size:0.85rem;">Adjust Stock</a>
    </h2>
    <?php if (!$history): ?>
        <p style="color:var(--muted);">No stock movements recorded yet.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Date</th><th>Type</th><th>Change</th><th>Resulting Qty</th><th>User</th><th>Note</th></tr></thead>
        <tbody>
        <?php foreach ($history as $m): ?>
            <tr>
                <td><?= e($m['created_at']) ?></td>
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
</div>

<script>
    (function () {
        function attachNewToggle(toggleId, inputId, selectId) {
            var toggle = document.getElementById(toggleId);
            var input = document.getElementById(inputId);
            var select = document.getElementById(selectId);
            toggle.addEventListener('click', function () {
                var showing = input.style.display !== 'none';
                input.style.display = showing ? 'none' : 'block';
                if (!showing) {
                    select.value = '';
                    input.focus();
                } else {
                    input.value = '';
                }
            });
            select.addEventListener('change', function () {
                if (select.value !== '') {
                    input.style.display = 'none';
                    input.value = '';
                }
            });
        }
        attachNewToggle('new-supplier-toggle', 'new_supplier', 'supplier');
    })();
</script>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
