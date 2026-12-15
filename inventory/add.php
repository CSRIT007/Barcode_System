<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('products');
$canManageProducts = userHasPage('products', 'edit');
$canDeleteProducts = userHasPage('products', 'delete');

$products = loadProducts();
$categories = categoryNames();
$suppliers = getSuppliers($products);
$units = unitOptions();

$errors = [];
$categoryErrors = [];
$tab = ($_GET['tab'] ?? '') === 'categories' ? 'categories' : 'products';
$editId = (int) ($_GET['edit'] ?? 0);
$editingCategory = ($tab === 'categories' && $editId) ? findCategoryById(loadCategoryRecords(), $editId) : null;
$old = [
    'name' => '', 'category' => '', 'model' => '', 'unit' => 'pcs', 'cost' => '', 'price' => '',
    'quantity' => '', 'reorder_level' => '5', 'supplier' => '', 'description' => '',
    'retail_barcode' => '', 'expiry_date' => '', 'warehouse' => 'Main',
    'pieces_per_box' => '', 'box_price' => '', 'track_serial' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'category') {
    if (!$canManageProducts) {
        flash('You do not have permission to manage categories.', 'error');
        header('Location: add.php?tab=categories');
        exit;
    }
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['name'] ?? '');
    if ($action === 'delete') {
        if (!userHasPage('products', 'delete')) {
            flash('You do not have permission to delete categories.', 'error');
            header('Location: add.php?tab=categories');
            exit;
        }
        $id = (int) ($_POST['id'] ?? 0);
        if (!deleteCategory($id)) {
            flash('That category is still used by a product, so it was not deleted.', 'error');
        } else {
            flash('Category deleted.');
        }
        header('Location: add.php?tab=categories');
        exit;
    }
    if ($name === '') {
        $categoryErrors[] = 'Category name is required.';
        $tab = 'categories';
        if ($action === 'update') {
            $editingCategory = findCategoryById(loadCategoryRecords(), (int) ($_POST['id'] ?? 0));
        }
    } elseif ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        if (!renameCategory($id, $name)) {
            $categoryErrors[] = 'That category name is already in use.';
            $tab = 'categories';
            $editingCategory = findCategoryById(loadCategoryRecords(), $id);
        } else {
            flash('Category updated.');
            header('Location: add.php?tab=categories');
            exit;
        }
    } elseif (!addCategory($name)) {
        $categoryErrors[] = 'That category already exists.';
        $tab = 'categories';
    } else {
        flash('Category added.');
        header('Location: add.php?tab=categories');
        exit;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManageProducts) {
        flash('You do not have permission to add a product.', 'error');
        header('Location: add.php');
        exit;
    }
    $old['name'] = trim($_POST['name'] ?? '');
    $old['model'] = trim($_POST['model'] ?? '');

    $old['category'] = trim($_POST['category'] ?? '');

    $supplierSelected = trim($_POST['supplier'] ?? '');
    $newSupplier = trim($_POST['new_supplier'] ?? '');
    $old['supplier'] = $newSupplier !== '' ? $newSupplier : $supplierSelected;

    $old['unit'] = trim($_POST['unit'] ?? '');
    $old['cost'] = trim($_POST['cost'] ?? '');
    $old['price'] = trim($_POST['price'] ?? '');
    $old['quantity'] = trim($_POST['quantity'] ?? '');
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
        $errors[] = 'Choose a category. Add one under the Categories tab if it is missing.';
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
    if (!ctype_digit($old['quantity'])) {
        $errors[] = 'Quantity must be a non-negative whole number.';
    }
    if ($old['reorder_level'] === '' || !ctype_digit($old['reorder_level'])) {
        $errors[] = 'Reorder level must be a non-negative whole number.';
    }
    $barcodeError = retailBarcodeError($old['retail_barcode'], $products);
    if ($barcodeError !== null) {
        $errors[] = $barcodeError;
    }
    if ($old['expiry_date'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['expiry_date'])) {
        $errors[] = 'Expiry date is not valid.';
    }
    if ($old['pieces_per_box'] === '') {
        $old['pieces_per_box'] = '0';
    }
    if (!ctype_digit($old['pieces_per_box']) || ((int) $old['pieces_per_box'] === 1)) {
        $errors[] = 'Pieces per box must be blank, or 2 or more.';
    }
    if ($old['box_price'] === '') {
        $old['box_price'] = '0';
    }
    if (!is_numeric($old['box_price']) || (float) $old['box_price'] < 0) {
        $errors[] = 'Box price must be a non-negative number.';
    }

    if (!$errors) {
        $product = addProduct($products, $old);
        flash("Product \"{$product['name']}\" added with barcode {$product['code']}.");
        header('Location: add.php');
        exit;
    }
}

$q = trim($_GET['q'] ?? '');
$categoryFilter = $_GET['category'] ?? '';
$view = $_GET['view'] ?? '';
if (!in_array($view, ['low', 'expiring', 'value'], true)) {
    $view = '';
}
$sort = $_GET['sort'] ?? ($view === 'value' ? 'value' : 'name');
$dir = $_GET['dir'] ?? ($view === 'value' ? 'desc' : 'asc');
$catalog = searchProducts(loadProducts(), $q);
$catalog = filterByCategory($catalog, $categoryFilter);
if ($view === 'low') {
    $catalog = array_values(array_filter($catalog, function ($product) {
        return (int) $product['quantity'] <= productReorderLevel($product);
    }));
} elseif ($view === 'expiring') {
    $expiringIds = array_map('intval', array_column(expiringProducts(loadProducts()), 'id'));
    $catalog = array_values(array_filter($catalog, function ($product) use ($expiringIds) {
        return in_array((int) $product['id'], $expiringIds, true);
    }));
}
if ($sort === 'value') {
    usort($catalog, function ($a, $b) use ($dir) {
        $left = (float) $a['price'] * (int) $a['quantity'];
        $right = (float) $b['price'] * (int) $b['quantity'];
        return $dir === 'asc' ? $left <=> $right : $right <=> $left;
    });
} else {
    $catalog = sortProducts($catalog, $sort, $dir);
}
$catalogCategories = getCategories(loadProducts());
$listTitle = $view === 'low' ? 'Low stock' : ($view === 'expiring' ? 'Expiring soon' : ($view === 'value' ? 'Shelf value' : 'Product barcodes'));
$categoryRecords = loadCategoryRecords();
usort($categoryRecords, function ($a, $b) {
    return strcasecmp($a['name'], $b['name']);
});

if (!function_exists('sortLink')) {
    function sortLink(string $field, string $label, string $sort, string $dir, string $q, string $category, string $view): string
    {
        $newDir = ($sort === $field && $dir === 'asc') ? 'desc' : 'asc';
        $params = http_build_query(['tab' => 'products', 'sort' => $field, 'dir' => $newDir, 'q' => $q, 'category' => $category, 'view' => $view]);
        $arrow = $sort === $field ? ($dir === 'asc' ? ' &#9650;' : ' &#9660;') : '';
        return '<a href="?' . $params . '">' . e($label) . $arrow . '</a>';
    }
}

$pageTitle = $tab === 'categories'
    ? 'Products & Categories'
    : ($view !== '' ? $listTitle : 'Products & Categories');
$fullWidth = true;
$categoryNow = date('Y-m-d H:i:s');
require __DIR__ . '/includes/layout_top.php';
?>

<style>
    .pc-top {
        display: flex; justify-content: space-between; align-items: flex-end;
        gap: 12px; flex-wrap: wrap; margin-bottom: 16px;
    }
    .pc-title { display: flex; flex-direction: column; align-items: flex-end; gap: 8px; }
    .page-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin: 0; }
    .page-tabs a {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 9px 14px; border-radius: 999px; text-decoration: none;
        border: 1px solid var(--border-strong); color: var(--text); background: var(--surface);
        font-size: 0.9rem; font-weight: 600;
    }
    .page-tabs a.active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .page-tabs a .nav-ico { width: 15px; height: 15px; }
    .pc-table-card { margin-top: 0; }
    .pc-table-card .barcode-thumb { width: 1%; white-space: nowrap; vertical-align: middle; }
    .pc-table-card .barcode-thumb img {
        display: block; height: 38px; width: auto; max-width: 150px; object-fit: contain;
    }
    .pc-table-card table { width: 100%; }
    .pc-table-card th.col-actions,
    .pc-table-card td.col-actions {
        width: 1%;
        white-space: nowrap;
        padding-right: 8px;
        vertical-align: middle;
    }
    .pc-table-card th.col-actions {
        text-align: center;
        padding-left: 8px;
    }
    .pc-table-card td.col-actions {
        text-align: right;
    }
    .pc-table-card .row-actions {
        display: inline-flex;
        justify-content: flex-end;
        align-items: center;
        gap: 6px;
        width: 100%;
    }
    .pc-table-card .row-actions form { margin: 0; display: inline-flex; }
    .cat-section { width: 100%; }
    .cat-section .cat-form-card { max-width: 760px; width: 100%; margin-left: 3.2cm; margin-right: auto; }
    .add-panel { display: flex; flex-direction: column; margin-bottom: 20px; min-height: calc(75vh - 48px); }
    .add-panel.is-closed { display: none; }
    .add-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 18px; }
    .add-head h2 { margin: 0; }
    .add-head .actions-row { display: flex; gap: 8px; margin-left: auto; align-items: center; }
    .add-form { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px 18px; align-content: start; }
    .add-form label { display: block; margin: 0 0 6px; font-size: 0.82rem; font-weight: 600; }
    .add-form label .hint { font-weight: 400; color: var(--muted); }
    .add-form input, .add-form select, .add-form textarea { width: 100%; padding: 9px 10px; border: 1px solid var(--border-strong); border-radius: 6px; font-size: 0.92rem; background: var(--surface); color: var(--text); font-family: inherit; }
    .add-form textarea { min-height: 74px; resize: vertical; }
    .add-form .span-2 { grid-column: span 2; }
    .add-form .span-all { grid-column: 1 / -1; }
    .serial-check { display: flex; align-items: center; gap: 10px; margin: 0; min-height: 42px; font-size: 0.95rem; font-weight: 600; white-space: nowrap; }
    .serial-check input { width: 18px; height: 18px; margin: 0; padding: 0; flex: 0 0 auto; }
    .supplier-line { display: flex; gap: 8px; }
    .supplier-line select { flex: 1; }
    .add-note { margin: auto 0 0; padding-top: 16px; color: var(--muted); font-size: 0.85rem; }
    @media (max-width: 1100px) {
        .add-form { grid-template-columns: 1fr 1fr; }
        .add-form .span-2 { grid-column: span 2; }
    }
    @media (max-width: 700px) {
        .add-head { align-items: flex-start; flex-direction: column; }
        .add-form { grid-template-columns: 1fr; }
        .add-form .span-2 { grid-column: auto; }
    }
</style>

<div class="pc-top">
    <div class="page-tabs">
        <a href="add.php" class="<?= $tab === 'products' ? 'active' : '' ?>"><?= $navIcon('product') ?>Products</a>
        <a href="add.php?tab=categories" class="<?= $tab === 'categories' ? 'active' : '' ?>"><?= $navIcon('categories') ?>Categories</a>
    </div>
    <div class="pc-title">
        <strong><?= e($tab === 'categories' || $view === '' ? 'Products & Categories' : $listTitle) ?></strong>
        <a class="btn btn-outline" href="index.php">Back</a>
    </div>
</div>

<?php if ($tab === 'categories'): ?>
<div class="cat-section">
    <?php if ($canManageProducts): ?>
    <div class="card cat-form-card">
        <h2 style="margin-top:0;"><?= $editingCategory ? 'Edit Category' : 'Add Category' ?></h2>
        <p style="color:var(--muted);">Categories appear in the product form and on the dashboard chart.</p>
        <?php if ($categoryErrors): ?>
            <div class="errors">
                <ul style="margin:0; padding-left:18px;">
                    <?php foreach ($categoryErrors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form class="toolbar" method="post">
            <input type="hidden" name="form" value="category">
            <?php if ($editingCategory): ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= (int) $editingCategory['id'] ?>">
            <?php else: ?>
                <input type="hidden" name="action" value="add">
            <?php endif; ?>
            <input type="text" name="name" placeholder="Category name" value="<?= e($editingCategory['name'] ?? '') ?>" required style="flex:1;">
            <input type="text" value="<?= e($categoryNow) ?>" readonly title="Date and time" style="width:180px;">
            <button class="btn btn-primary" type="submit"><?= $editingCategory ? 'Save' : 'Add' ?></button>
            <?php if ($editingCategory): ?>
                <a class="btn btn-outline" href="add.php?tab=categories">Cancel</a>
            <?php endif; ?>
        </form>
    </div>
    <?php endif; ?>

    <div class="card pc-table-card">
        <h2 style="margin-top:0;">Categories</h2>
        <?php if (!$categoryRecords): ?>
            <p style="color:var(--muted);">No categories yet.</p>
        <?php else: ?>
        <table>
            <thead><tr><th>No.</th><th>Name</th><th>Products</th><th>Date &amp; time</th><th>User</th><?php if ($canManageProducts || !empty($canDeleteProducts)): ?><th class="col-actions">Actions</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($categoryRecords as $number => $record): ?>
                <?php
                $count = categoryProductCount($record['name']);
                $when = (string) ($record['updated_at'] ?? $record['created_at'] ?? '');
                ?>
                <tr>
                    <td><?= $number + 1 ?></td>
                    <td><?= e($record['name']) ?></td>
                    <td><?= $count ?></td>
                    <td><?= e($when) ?></td>
                    <td><?= e((string) ($record['updated_by'] ?? '')) ?></td>
                    <?php if ($canManageProducts || !empty($canDeleteProducts)): ?>
                    <td class="col-actions">
                        <span class="row-actions">
                        <?php if ($canManageProducts): ?>
                        <a class="btn btn-outline" href="add.php?tab=categories&edit=<?= (int) $record['id'] ?>">Edit</a>
                        <?php endif; ?>
                        <?php if (!empty($canDeleteProducts)): ?>
                        <form method="post" onsubmit="return confirm('Delete this category?');">
                            <input type="hidden" name="form" value="category">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
                            <button class="btn btn-danger" type="submit" <?= $count > 0 ? 'disabled title="Remove its products first"' : '' ?>>Delete</button>
                        </form>
                        <?php endif; ?>
                        </span>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php else: ?>
<?php $addFormOpen = $errors !== []; ?>

<?php if ($canManageProducts): ?>
<div class="card add-panel <?= $addFormOpen ? 'is-open' : 'is-closed' ?>" id="add-product-panel">
    <form method="post">
        <input type="hidden" name="form" value="product">
        <div class="add-head">
            <h2>Add Product</h2>
            <div class="actions-row">
                <button class="btn btn-outline" type="button" id="hide-add-product">Hide</button>
                <button class="btn btn-primary" type="submit">Save Product</button>
            </div>
        </div>

        <?php if ($errors): ?>
            <div class="errors">
                <ul style="margin:0; padding-left:18px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="add-form">
            <div class="span-2">
                <label for="name">Product name</label>
                <input type="text" id="name" name="name" value="<?= e($old['name']) ?>" required>
            </div>
            <div>
                <label for="category">Category <span class="hint"><a href="add.php?tab=categories">Manage</a></span></label>
                <select id="category" name="category">
                    <option value="">Select category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $cat === $old['category'] ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="unit">Unit</label>
                <select id="unit" name="unit">
                    <?php foreach ($units as $u): ?>
                        <option value="<?= e($u) ?>" <?= $u === $old['unit'] ? 'selected' : '' ?>><?= e($u) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="span-2">
                <label for="supplier">Supplier <span class="hint">(optional)</span></label>
                <div class="supplier-line">
                    <select id="supplier" name="supplier">
                        <option value="">Select existing</option>
                        <?php foreach ($suppliers as $sup): ?>
                            <option value="<?= e($sup) ?>" <?= $sup === $old['supplier'] ? 'selected' : '' ?>><?= e($sup) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-outline" type="button" id="new-supplier-toggle">+ New</button>
                </div>
                <input type="text" id="new_supplier" name="new_supplier" placeholder="New supplier name" style="margin-top:6px; display:none;">
            </div>
            <div>
                <label for="model">Model <span class="hint">(optional)</span></label>
                <input type="text" id="model" name="model" value="<?= e($old['model']) ?>">
            </div>
            <div>
                <label for="warehouse">Warehouse</label>
                <select id="warehouse" name="warehouse">
                    <?php foreach (warehouseNames() as $name): ?>
                        <option value="<?= e($name) ?>" <?= $name === $old['warehouse'] ? 'selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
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
                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" step="1" min="0" value="<?= e($old['quantity']) ?>" required>
            </div>
            <div>
                <label for="reorder_level">Reorder level</label>
                <input type="number" id="reorder_level" name="reorder_level" step="1" min="0" value="<?= e($old['reorder_level']) ?>" required>
            </div>

            <div>
                <label for="retail_barcode">Shop barcode <span class="hint">EAN-13, UPC, or EAN-8</span></label>
                <input type="text" id="retail_barcode" name="retail_barcode" value="<?= e($old['retail_barcode']) ?>">
            </div>
            <div>
                <label for="expiry_date">Expiry date</label>
                <input type="date" id="expiry_date" name="expiry_date" value="<?= e($old['expiry_date']) ?>">
            </div>
            <div>
                <label for="pieces_per_box">Pieces per box</label>
                <input type="number" id="pieces_per_box" name="pieces_per_box" min="2" step="1" value="<?= e($old['pieces_per_box'] === '0' ? '' : (string) $old['pieces_per_box']) ?>">
            </div>
            <div>
                <label for="box_price">Box price</label>
                <input type="number" id="box_price" name="box_price" min="0" step="0.01" value="<?= e($old['box_price'] === '0' ? '' : (string) $old['box_price']) ?>">
            </div>

            <div class="span-all">
                <label for="description">Description <span class="hint">(optional)</span></label>
                <textarea id="description" name="description" rows="2"><?= e($old['description']) ?></textarea>
            </div>
            <div class="span-all">
                <label class="serial-check"><input type="checkbox" name="track_serial" value="1" <?= $old['track_serial'] === '1' ? 'checked' : '' ?>> Track IMEI or serial number</label>
            </div>
        </div>
        <p class="add-note">A barcode is generated when the product is saved. It appears in the list below. Leave pieces per box blank to sell one unit only. Leave box price blank to use the piece price times the pieces in a box.</p>
    </form>
</div>
<?php endif; ?>

<div class="card pc-table-card">
    <div class="toolbar" style="justify-content:space-between;">
        <h2 style="margin:0;"><?= e($listTitle) ?></h2>
        <?php if ($canManageProducts): ?>
            <button class="btn btn-primary" type="button" id="toggle-add-product" aria-expanded="<?= $addFormOpen ? 'true' : 'false' ?>">
                <?= $addFormOpen ? 'Hide form' : '+ Add Product' ?>
            </button>
        <?php endif; ?>
    </div>
    <div class="dash-bar">
        <form class="dash-filters" method="get">
            <input type="text" name="q" placeholder="Search name, category, or code" value="<?= e($q) ?>">
            <select name="category">
                <option value="">All categories</option>
                <?php foreach ($catalogCategories as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $cat === $categoryFilter ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="sort" value="<?= e($sort) ?>">
            <input type="hidden" name="dir" value="<?= e($dir) ?>">
            <input type="hidden" name="view" value="<?= e($view) ?>">
            <button class="btn btn-outline" type="submit">Filter</button>
            <a class="btn btn-outline" href="add.php<?= $view !== '' ? '?view=' . e($view) : '' ?>">Reset</a>
        </form>
        <div class="dash-actions">
            <?php if (can('view_reports')): ?>
            <form method="get" action="export.php">
                <select name="exported_by" title="Exported by">
                    <?php foreach (exportUserOptions() as $user): ?>
                        <option value="<?= e($user) ?>" <?= $user === currentUser() ? 'selected' : '' ?>><?= e($user) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-outline" type="submit">Export Excel</button>
            </form>
            <?php endif; ?>
            <a class="btn btn-outline" href="print_labels.php">Print Labels</a>
            <?php if ($canManageProducts): ?><a class="btn btn-outline" href="import.php">Import</a><?php endif; ?>
        </div>
    </div>
    <?php if (!$catalog): ?>
        <p>No products found.</p>
    <?php else: ?>
    <table>
        <thead>
        <tr>
            <th>Barcode</th>
            <th><?= sortLink('code', 'Code', $sort, $dir, $q, $categoryFilter, $view) ?></th>
            <th><?= sortLink('name', 'Name', $sort, $dir, $q, $categoryFilter, $view) ?></th>
            <th><?= sortLink('category', 'Category', $sort, $dir, $q, $categoryFilter, $view) ?></th>
            <th><?= sortLink('price', 'Sale Price', $sort, $dir, $q, $categoryFilter, $view) ?></th>
            <?php if ($view === 'value'): ?><th><?= sortLink('value', 'Shelf value', $sort, $dir, $q, $categoryFilter, $view) ?></th><?php endif; ?>
            <th><?= sortLink('quantity', 'Qty', $sort, $dir, $q, $categoryFilter, $view) ?></th>
            <th class="col-actions">Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($catalog as $product): ?>
            <tr class="<?= $product['quantity'] <= productReorderLevel($product) ? 'low-stock' : '' ?>">
                <td class="barcode-thumb"><img src="barcode.php?code=<?= urlencode(productBarcodeValue($product)) ?>&scale=0.45&bar=28" alt="<?= e(productBarcodeValue($product)) ?>"></td>
                <td><code class="code"><?= e($product['code']) ?></code></td>
                <td><?= e($product['name']) ?></td>
                <td><?= e($product['category']) ?></td>
                <td>$<?= number_format($product['price'], 2) ?></td>
                <?php if ($view === 'value'): ?><td>$<?= number_format((float) $product['price'] * (int) $product['quantity'], 2) ?></td><?php endif; ?>
                <td class="qty"><?= e(formatStockQty($product)) ?></td>
                <td class="col-actions">
                    <span class="row-actions">
                    <a class="btn btn-outline" href="adjust_stock.php?id=<?= $product['id'] ?>">Stock</a>
                    <a class="btn btn-outline" href="print.php?id=<?= $product['id'] ?>">Print</a>
                    <?php if ($canManageProducts): ?>
                    <a class="btn btn-outline" href="edit.php?id=<?= $product['id'] ?>">Edit</a>
                    <?php endif; ?>
                    <?php if (!empty($canDeleteProducts)): ?>
                    <form method="post" action="delete.php" onsubmit="return confirm('Delete this product?');">
                        <input type="hidden" name="id" value="<?= $product['id'] ?>">
                        <button class="btn btn-danger" type="submit">Delete</button>
                    </form>
                    <?php endif; ?>
                    </span>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($tab === 'products' && $canManageProducts): ?>
<script>
    (function () {
        var panel = document.getElementById('add-product-panel');
        var openBtn = document.getElementById('toggle-add-product');
        var hideBtn = document.getElementById('hide-add-product');

        function setOpen(open) {
            if (!panel || !openBtn) return;
            panel.classList.toggle('is-open', open);
            panel.classList.toggle('is-closed', !open);
            openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            openBtn.textContent = open ? 'Hide form' : '+ Add Product';
            if (open) {
                var name = document.getElementById('name');
                if (name) name.focus();
            }
        }

        if (openBtn) {
            openBtn.addEventListener('click', function () {
                setOpen(!panel.classList.contains('is-open'));
            });
        }
        if (hideBtn) {
            hideBtn.addEventListener('click', function () {
                setOpen(false);
            });
        }

        function attachNewToggle(toggleId, inputId, selectId) {
            var toggle = document.getElementById(toggleId);
            var input = document.getElementById(inputId);
            var select = document.getElementById(selectId);
            if (!toggle || !input || !select) return;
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
<?php endif; ?>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
