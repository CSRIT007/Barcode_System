<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('suppliers');

$tab = ($_GET['tab'] ?? '') === 'suppliers' ? 'suppliers' : 'warehouses';
$warehouseError = '';
$supplierError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'supplier') {
    if (!userHasPage('suppliers', 'edit')) {
        flash('You do not have permission to add suppliers.', 'error');
        header('Location: warehouses.php?tab=suppliers');
        exit;
    }
    $tab = 'suppliers';
    $supplierError = addSupplier(trim($_POST['name'] ?? ''), trim($_POST['phone'] ?? ''), trim($_POST['note'] ?? '')) ?? '';
    if ($supplierError === '') {
        flash('Supplier saved.');
        header('Location: warehouses.php?tab=suppliers');
        exit;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!userHasPage('suppliers', 'edit')) {
        flash('You do not have permission to add warehouses.', 'error');
        header('Location: warehouses.php');
        exit;
    }
    $tab = 'warehouses';
    $warehouseError = addWarehouse(trim($_POST['name'] ?? '')) ?? '';
    if ($warehouseError === '') {
        flash('Warehouse saved.');
        header('Location: warehouses.php');
        exit;
    }
}

$pageTitle = 'Suppliers-Warehouses';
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
    <strong>Suppliers-Warehouses</strong>
</div>

<div class="page-tabs">
    <a href="warehouses.php?tab=suppliers" class="<?= $tab === 'suppliers' ? 'active' : '' ?>"><?= $navIcon('suppliers') ?>Suppliers</a>
    <a href="warehouses.php" class="<?= $tab === 'warehouses' ? 'active' : '' ?>"><?= $navIcon('warehouses') ?>Warehouses</a>
</div>

<?php if ($tab === 'suppliers'): ?>
<div class="card" style="max-width:860px;">
    <h2 style="margin-top:0;">Suppliers</h2>
    <p style="color:var(--muted);">Orders do not change stock. Stock goes up when the goods arrive, and any unpaid amount stays on the supplier.</p>
    <?php if ($supplierError !== ''): ?><div class="errors"><?= e($supplierError) ?></div><?php endif; ?>
    <?php if (userHasPage('suppliers', 'edit')): ?>
    <form method="post" class="toolbar">
        <input type="hidden" name="form" value="supplier">
        <input type="text" name="name" placeholder="Supplier name" required>
        <input type="text" name="phone" placeholder="Phone">
        <input type="text" name="note" placeholder="Note">
        <button class="btn btn-primary" type="submit">Add</button>
    </form>
    <?php endif; ?>
    <table>
        <thead><tr><th>Supplier</th><th>Phone</th><th>Owed</th><th></th></tr></thead>
        <tbody>
        <?php foreach (loadSuppliers() as $supplier): ?>
            <tr>
                <td><?= e($supplier['name']) ?></td>
                <td><?= e($supplier['phone'] ?? '') ?></td>
                <td>$<?= number_format(supplierBalance($supplier['name']), 2) ?></td>
                <td><?php if (userHasPage('suppliers', 'edit')): ?><a class="btn btn-outline" href="supplier.php?id=<?= (int) $supplier['id'] ?>">Bills</a><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
<div class="card" style="max-width:640px;">
    <h2 style="margin-top:0;">Warehouses</h2>
    <p style="color:var(--muted);">Each product keeps its own quantity in a warehouse. Sales, receiving, returns, and stock counts use the warehouse you pick.</p>
    <?php if ($warehouseError !== ''): ?><div class="errors"><?= e($warehouseError) ?></div><?php endif; ?>
    <?php if (userHasPage('suppliers', 'edit')): ?>
    <form method="post" class="toolbar">
        <input type="hidden" name="form" value="warehouse">
        <input type="text" name="name" placeholder="Warehouse name" required>
        <button class="btn btn-primary" type="submit">Add</button>
    </form>
    <?php endif; ?>
    <ul>
        <?php foreach (warehouseNames() as $name): ?>
            <li><?= e($name) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
