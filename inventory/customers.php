<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('customers');

$customers = loadCustomers();
usort($customers, function ($a, $b) {
    return ((int) $b['id']) <=> ((int) $a['id']);
});
$nextNumber = $customers ? max(array_column($customers, 'id')) + 1 : 1;
$createdNow = date('Y-m-d H:i:s');
$q = trim($_GET['q'] ?? '');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'status') {
    if (!userHasPage('customers', 'edit')) {
        flash('You do not have permission to change customer status.', 'error');
        header('Location: customers.php');
        exit;
    }
    $next = toggleCustomerStatus((int) ($_POST['id'] ?? 0));
    if ($next === '') {
        flash('Customer not found.', 'error');
    } else {
        flash($next === 'inactive' ? 'Customer deactivated.' : 'Customer activated.');
    }
    header('Location: customers.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!userHasPage('customers', 'edit')) {
        flash('You do not have permission to add customers.', 'error');
        header('Location: customers.php');
        exit;
    }
    $error = addCustomer(
        trim($_POST['name'] ?? ''),
        trim($_POST['phone'] ?? ''),
        trim($_POST['gender'] ?? ''),
        trim($_POST['address'] ?? '')
    ) ?? '';
    if ($error === '') {
        flash('Customer saved.');
        header('Location: customers.php');
        exit;
    }
}
$canEditCustomers = userHasPage('customers', 'edit');
$pageTitle = 'Customers';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>
<style>
    .customer-bar {
        display: grid;
        grid-template-columns: minmax(88px, 0.7fr) minmax(140px, 1.6fr) minmax(110px, 0.9fr) minmax(120px, 1.2fr) minmax(160px, 1.8fr) minmax(180px, 1.3fr) auto;
        gap: 10px;
        align-items: center;
        width: 100%;
        margin-bottom: 16px;
    }
    .customer-bar input,
    .customer-bar select {
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
        padding: 8px;
        border: 1px solid var(--border-strong);
        border-radius: 6px;
        font-size: 0.9rem;
        background: var(--surface);
        color: var(--text);
    }
    .customer-bar .btn {
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
        text-align: center;
        white-space: nowrap;
    }
    .customer-bar #customer-search { grid-column: 1 / -2; }
    @media (max-width: 900px) {
        .customer-bar { grid-template-columns: 1fr auto; }
        .customer-bar #customer-search { grid-column: 1 / 2; }
    }
</style>
<div class="card">
    <h2 style="margin-top:0;">Customers</h2>
    <p style="color:var(--muted);">Customer ID is created for you, starting at C0001. The next ID is filled in.</p>
    <?php if ($error !== ''): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>
    <div class="customer-bar">
        <?php if ($canEditCustomers): ?>
        <form method="post" style="display:contents;">
            <input type="text" value="<?= e(customerCode((int) $nextNumber)) ?>" readonly title="Next customer ID">
            <input type="text" name="name" placeholder="Name" required>
            <select name="gender" title="Gender">
                <option value="">Gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>
            <input type="text" name="phone" placeholder="Phone">
            <input type="text" name="address" placeholder="Address">
            <input type="text" value="<?= e($createdNow) ?>" readonly title="Date and time">
            <button class="btn btn-primary" type="submit">Add</button>
        </form>
        <?php endif; ?>
        <input type="text" id="customer-search" placeholder="Type to search ID, name, phone, address…" value="<?= e($q) ?>" autocomplete="off">
        <button class="btn btn-outline" type="button" id="customer-search-reset">Reset</button>
    </div>
    <p id="customer-search-meta" style="color:var(--muted); margin:0 0 10px;<?= $q === '' ? ' display:none;' : '' ?>"></p>
    <?php if (!$customers): ?>
        <p style="color:var(--muted);">No customers yet.</p>
    <?php else: ?>
    <table id="customer-table">
        <thead><tr><th>No.</th><th>ID</th><th>Name</th><th>Gender</th><th>Phone</th><th>Address</th><th>Date &amp; time</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php $rowNo = 0; foreach ($customers as $customer): $rowNo++; ?>
            <?php
            $active = customerIsActive($customer);
            $searchText = strtolower(implode(' ', [
                (string) ($customer['id'] ?? ''),
                customerCode((int) ($customer['id'] ?? 0)),
                (string) ($customer['name'] ?? ''),
                (string) ($customer['phone'] ?? ''),
                (string) ($customer['address'] ?? ''),
                (string) ($customer['gender'] ?? ''),
                $active ? 'active' : 'inactive',
                (string) ($customer['created_at'] ?? ''),
            ]));
            ?>
            <tr data-search="<?= e($searchText) ?>">
                <td><?= (int) $rowNo ?></td>
                <td><?= e(customerCode((int) $customer['id'])) ?></td>
                <td><?= e($customer['name']) ?></td>
                <td><?= e($customer['gender'] ?? '') ?></td>
                <td><?= e($customer['phone']) ?></td>
                <td><?= e($customer['address'] ?? '') ?></td>
                <td><?= e($customer['created_at'] ?? '') ?></td>
                <td><span class="status-badge <?= $active ? 'status-active' : 'status-disabled' ?>"><?= $active ? 'Active' : 'Inactive' ?></span></td>
                <td class="actions">
                    <?php if ($canEditCustomers): ?>
                    <a class="btn btn-outline" href="customer_edit.php?id=<?= (int) $customer['id'] ?>">Edit</a>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="id" value="<?= (int) $customer['id'] ?>">
                        <button class="btn <?= $active ? 'btn-outline' : 'btn-primary' ?>" type="submit"><?= $active ? 'Active' : 'Inactive' ?></button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p id="customer-search-empty" style="color:var(--muted); display:none;">No customers match that search.</p>
    <?php endif; ?>
</div>
<?php if ($customers): ?>
<script>
(function () {
    var input = document.getElementById('customer-search');
    var reset = document.getElementById('customer-search-reset');
    var meta = document.getElementById('customer-search-meta');
    var empty = document.getElementById('customer-search-empty');
    var table = document.getElementById('customer-table');
    if (!input || !table) return;
    var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr'));

    function applyFilter() {
        var q = (input.value || '').trim().toLowerCase();
        var shown = 0;
        rows.forEach(function (row) {
            var match = q === '' || (row.getAttribute('data-search') || '').indexOf(q) !== -1;
            row.style.display = match ? '' : 'none';
            if (match) shown += 1;
        });
        table.style.display = shown ? '' : 'none';
        if (empty) empty.style.display = shown ? 'none' : '';
        if (meta) {
            if (q === '') {
                meta.style.display = 'none';
                meta.textContent = '';
            } else {
                meta.style.display = '';
                meta.textContent = shown + ' result' + (shown === 1 ? '' : 's') + ' for “' + input.value.trim() + '”';
            }
        }
    }

    input.addEventListener('input', applyFilter);
    input.addEventListener('search', applyFilter);
    if (reset) {
        reset.addEventListener('click', function () {
            input.value = '';
            applyFilter();
            input.focus();
        });
    }
    applyFilter();
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
