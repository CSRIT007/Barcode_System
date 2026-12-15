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

$canEdit = userHasPage('suppliers', 'edit');
$suppliers = loadSuppliers();
$warehouseList = warehouseNames();
$owedTotal = 0.0;
foreach ($suppliers as $supplier) {
    $owedTotal += supplierBalance($supplier['name']);
}

$pageTitle = 'Suppliers-Warehouses';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>

<style>
    .sw-page { max-width: 1100px; margin: 0 auto; }
    .sw-hero { margin-bottom: 16px; }
    .sw-hero-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .sw-hero h2 { margin: 0; font-size: 1.4rem; }
    .sw-hero p { margin: 6px 0 0; color: var(--muted); font-size: 0.9rem; max-width: 64ch; }
    .page-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
    .page-tabs a {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 9px 14px; border-radius: 999px; text-decoration: none;
        border: 1px solid var(--border-strong); color: var(--text); background: var(--surface);
        font-size: 0.9rem; font-weight: 600;
    }
    .page-tabs a.active { background: var(--primary); border-color: var(--primary); color: #fff; }
    .page-tabs a .nav-ico { width: 15px; height: 15px; }
    .sw-cta {
        display: flex; align-items: flex-start; gap: 18px; flex-wrap: wrap;
        padding: 22px; margin-bottom: 16px; border-radius: 14px; border: 1px solid var(--border);
        background: linear-gradient(155deg, rgba(47, 111, 237, 0.14) 0%, rgba(47, 111, 237, 0.03) 55%, transparent 80%), var(--surface);
        box-shadow: 0 10px 28px rgba(20, 22, 28, 0.06);
    }
    .sw-ico {
        width: 52px; height: 52px; border-radius: 50%; flex: 0 0 52px;
        display: flex; align-items: center; justify-content: center;
        background: var(--primary); color: #fff; box-shadow: 0 6px 14px rgba(47, 111, 237, 0.32);
    }
    .sw-ico svg { width: 24px; height: 24px; }
    .sw-cta-copy { flex: 1 1 220px; min-width: 0; }
    .sw-cta h3 { margin: 0 0 4px; font-size: 1.12rem; }
    .sw-cta p { margin: 0; color: var(--muted); font-size: 0.88rem; }
    .sw-form { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-left: auto; }
    .sw-form input[type=text] {
        height: 38px; box-sizing: border-box; padding: 8px 10px;
        border: 1px solid var(--border-strong); border-radius: 6px;
        background: var(--surface); color: var(--text); font-size: 0.9rem;
    }
    .sw-form input[name=name] { width: 200px; }
    .sw-form input[name=phone] { width: 140px; }
    .sw-form input[name=note] { width: 160px; }
    .sw-form .btn {
        height: 38px; min-height: 38px; box-sizing: border-box; padding: 0 16px;
        display: inline-flex; align-items: center; justify-content: center; font-size: 0.9rem; line-height: 1;
    }
    .sw-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    .sw-stat { padding: 16px; border: 1px solid var(--border); border-radius: 12px; background: var(--surface); min-width: 0; }
    .sw-stat .label { font-size: 0.75rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 700; }
    .sw-stat .value { margin-top: 6px; font-size: 1.15rem; font-weight: 750; color: var(--text); }
    .sw-card { padding: 0; overflow: hidden; border-radius: 14px; box-shadow: 0 10px 28px rgba(20, 22, 28, 0.06); }
    .sw-card h3 {
        margin: 0; padding: 14px 16px; font-size: 0.95rem; border-bottom: 1px solid var(--border);
        display: flex; align-items: center; justify-content: space-between;
    }
    .sw-card h3 span { color: var(--muted); font-weight: 600; font-size: 0.78rem; }
    .sw-table { width: 100%; border-collapse: separate; border-spacing: 0; }
    .sw-table th {
        text-align: left; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.06em;
        text-transform: uppercase; color: var(--muted); background: var(--bg);
        border-bottom: 1px solid var(--border); padding: 12px 16px; white-space: nowrap;
    }
    .sw-table td { padding: 12px 16px; border-bottom: 1px solid var(--border); vertical-align: middle; font-size: 0.92rem; }
    .sw-table tr:last-child td { border-bottom: none; }
    .sw-table tbody tr:hover td { background: var(--row-hover); }
    .sw-table .num { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .sw-table .col-actions { text-align: right; white-space: nowrap; }
    .sw-who { display: flex; align-items: center; gap: 10px; }
    .sw-avatar {
        width: 34px; height: 34px; border-radius: 50%; flex: 0 0 34px;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 0.82rem; color: #fff; background: var(--primary);
    }
    .sw-name { font-weight: 650; }
    .sw-sub { color: var(--muted); font-size: 0.78rem; margin-top: 2px; }
    .pill { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; }
    .pill.ok { background: var(--success-bg); color: var(--success-text); }
    .pill.due { background: var(--danger-bg); color: var(--danger); }
    .sw-empty { padding: 28px 16px; text-align: center; color: var(--muted); }
    @media (max-width: 760px) {
        .sw-stats { grid-template-columns: 1fr; }
        .sw-form { margin-left: 0; width: 100%; }
        .sw-form input[type=text], .sw-form .btn { width: 100%; }
    }
</style>

<div class="sw-page">
    <div class="sw-hero">
        <div class="sw-hero-top">
            <h2>Suppliers-Warehouses</h2>
            <a class="btn btn-outline" href="index.php">Back</a>
        </div>
        <p><?= $tab === 'suppliers'
            ? 'Orders do not change stock. Stock goes up when the goods arrive, and any unpaid amount stays on the supplier.'
            : 'Each product keeps its own quantity in a warehouse. Sales, receiving, returns, and stock counts use the warehouse you pick.' ?></p>
    </div>
    <div class="page-tabs">
        <a href="warehouses.php?tab=suppliers" class="<?= $tab === 'suppliers' ? 'active' : '' ?>"><?= $navIcon('suppliers') ?>Suppliers</a>
        <a href="warehouses.php" class="<?= $tab === 'warehouses' ? 'active' : '' ?>"><?= $navIcon('warehouses') ?>Warehouses</a>
    </div>

<?php if ($tab === 'suppliers'): ?>
    <div class="sw-cta">
        <span class="sw-ico" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 3h5v5"/><path d="M21 3l-7 7"/><path d="M8 21H3v-5"/><path d="M3 21l7-7"/></svg>
        </span>
        <div class="sw-cta-copy">
            <h3>Add a supplier</h3>
            <p>Keep their phone and a short note. Open Bills to receive goods or record a payment.</p>
        </div>
        <?php if ($canEdit): ?>
        <form method="post" class="sw-form">
            <input type="hidden" name="form" value="supplier">
            <input type="text" name="name" placeholder="Supplier name" required>
            <input type="text" name="phone" placeholder="Phone">
            <input type="text" name="note" placeholder="Note">
            <button class="btn btn-primary" type="submit">Add</button>
        </form>
        <?php endif; ?>
    </div>
    <?php if ($supplierError !== ''): ?><div class="errors"><?= e($supplierError) ?></div><?php endif; ?>
    <div class="sw-stats">
        <div class="sw-stat">
            <div class="label">Suppliers</div>
            <div class="value"><?= count($suppliers) ?></div>
        </div>
        <div class="sw-stat">
            <div class="label">Amount owed</div>
            <div class="value">$<?= number_format($owedTotal, 2) ?></div>
        </div>
        <div class="sw-stat">
            <div class="label">Warehouses</div>
            <div class="value"><?= count($warehouseList) ?></div>
        </div>
    </div>
    <div class="card sw-card">
        <h3>Supplier list <span><?= count($suppliers) ?></span></h3>
        <?php if (!$suppliers): ?>
            <div class="sw-empty">No suppliers yet. Add one above.</div>
        <?php else: ?>
        <table class="sw-table">
            <thead>
                <tr>
                    <th>Supplier</th>
                    <th>Phone</th>
                    <th class="num">Owed</th>
                    <?php if ($canEdit): ?><th class="col-actions">Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($suppliers as $supplier): ?>
                <?php
                    $owed = supplierBalance($supplier['name']);
                    $initial = strtoupper(substr((string) ($supplier['name'] ?? '?'), 0, 1));
                    $note = trim((string) ($supplier['note'] ?? ''));
                ?>
                <tr>
                    <td>
                        <div class="sw-who">
                            <span class="sw-avatar"><?= e($initial) ?></span>
                            <div>
                                <div class="sw-name"><?= e($supplier['name']) ?></div>
                                <?php if ($note !== ''): ?><div class="sw-sub"><?= e($note) ?></div><?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><?= e($supplier['phone'] ?? '') !== '' ? e($supplier['phone']) : '—' ?></td>
                    <td class="num">
                        <span class="pill <?= $owed > 0.005 ? 'due' : 'ok' ?>">$<?= number_format($owed, 2) ?></span>
                    </td>
                    <?php if ($canEdit): ?>
                    <td class="col-actions">
                        <a class="btn btn-outline" href="supplier.php?id=<?= (int) $supplier['id'] ?>">Bills</a>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="sw-cta">
        <span class="sw-ico" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/></svg>
        </span>
        <div class="sw-cta-copy">
            <h3>Add a warehouse</h3>
            <p>Stock is counted separately in each location you add.</p>
        </div>
        <?php if ($canEdit): ?>
        <form method="post" class="sw-form">
            <input type="hidden" name="form" value="warehouse">
            <input type="text" name="name" placeholder="Warehouse name" required>
            <button class="btn btn-primary" type="submit">Add</button>
        </form>
        <?php endif; ?>
    </div>
    <?php if ($warehouseError !== ''): ?><div class="errors"><?= e($warehouseError) ?></div><?php endif; ?>
    <div class="sw-stats">
        <div class="sw-stat">
            <div class="label">Locations</div>
            <div class="value"><?= count($warehouseList) ?></div>
        </div>
        <div class="sw-stat">
            <div class="label">Suppliers</div>
            <div class="value"><?= count($suppliers) ?></div>
        </div>
        <div class="sw-stat">
            <div class="label">Amount owed</div>
            <div class="value">$<?= number_format($owedTotal, 2) ?></div>
        </div>
    </div>
    <div class="card sw-card">
        <h3>Warehouse list <span><?= count($warehouseList) ?></span></h3>
        <?php if (!$warehouseList): ?>
            <div class="sw-empty">No warehouses yet. Add one above.</div>
        <?php else: ?>
        <table class="sw-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Warehouse</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($warehouseList as $i => $name): ?>
                <tr>
                    <td class="num"><?= $i + 1 ?></td>
                    <td>
                        <div class="sw-who">
                            <span class="sw-avatar"><?= e(strtoupper(substr($name, 0, 1))) ?></span>
                            <div class="sw-name"><?= e($name) ?></div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
