<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('customers', 'edit');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$customer = findCustomer($id);
if ($customer === null) {
    flash('Customer not found.', 'error');
    header('Location: customers.php');
    exit;
}

$error = '';
$name = $customer['name'];
$gender = $customer['gender'] ?? '';
$phone = $customer['phone'] ?? '';
$address = $customer['address'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $error = updateCustomer($id, $name, $phone, $gender, $address);
    if ($error === '') {
        flash('Customer updated.');
        header('Location: customers.php');
        exit;
    }
}

$pageTitle = 'Edit Customer';
require __DIR__ . '/includes/layout_top.php';
?>
<div class="card" style="max-width:640px;">
    <h2 style="margin-top:0;">Edit customer <?= e(customerCode((int) $customer['id'])) ?></h2>
    <?php if ($error !== ''): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="stack">
        <input type="hidden" name="id" value="<?= (int) $customer['id'] ?>">
        <label for="customer_id">ID</label>
        <input type="text" id="customer_id" value="<?= e(customerCode((int) $customer['id'])) ?>" readonly>
        <label for="name">Name</label>
        <input type="text" id="name" name="name" value="<?= e($name) ?>" required>
        <label for="gender">Gender</label>
        <select id="gender" name="gender">
            <option value="">Gender</option>
            <option value="Male" <?= $gender === 'Male' ? 'selected' : '' ?>>Male</option>
            <option value="Female" <?= $gender === 'Female' ? 'selected' : '' ?>>Female</option>
        </select>
        <label for="phone">Phone</label>
        <input type="text" id="phone" name="phone" value="<?= e($phone) ?>">
        <label for="address">Address</label>
        <input type="text" id="address" name="address" value="<?= e($address) ?>">
        <label>Date &amp; time</label>
        <input type="text" value="<?= e($customer['created_at'] ?? '') ?>" readonly>
        <label>Status</label>
        <input type="text" value="<?= customerIsActive($customer) ? 'Active' : 'Inactive' ?>" readonly>
        <div class="toolbar" style="margin-top:16px;">
            <button class="btn btn-primary" type="submit">Save</button>
            <a class="btn btn-outline" href="customers.php">Back</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
