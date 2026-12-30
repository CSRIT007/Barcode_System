<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('expenses', 'delete');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$expense = findExpense($id);
if ($expense === null) {
    flash('Expense not found.', 'error');
    header('Location: expenses.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['confirm_delete'])) {
    $error = deleteExpense($id);
    if ($error === '') {
        flash('Expense deleted. Profit and loss will no longer include it.');
    } else {
        flash($error, 'error');
    }
    header('Location: expenses.php');
    exit;
}

$pageTitle = 'Delete Expense';
require __DIR__ . '/includes/layout_top.php';
?>
<div class="card" style="max-width:640px;">
    <h2 style="margin-top:0;">Do you want to delete this expense?</h2>
    <p style="color:var(--muted);">This cost will be removed from profit and loss.</p>
    <form method="post" style="display:flex; gap:8px; margin: 0 0 16px; flex-wrap:wrap;">
        <input type="hidden" name="id" value="<?= $id ?>">
        <button class="btn btn-danger" type="submit" name="confirm_delete" value="1">Yes, Delete</button>
        <a class="btn btn-outline" href="expenses.php">Cancel</a>
    </form>
    <table>
        <tbody>
            <tr><th>Transaction Date</th><td><?= e(expenseDisplayWhen($expense)) ?></td></tr>
            <tr><th>Type</th><td><?= e((string) ($expense['category'] ?? '')) ?></td></tr>
            <tr><th>Amount</th><td>$<?= number_format((float) ($expense['amount'] ?? 0), 2) ?></td></tr>
            <tr><th>Payment</th><td><?= e(expensePaymentLabel($expense)) ?></td></tr>
            <tr><th>Note</th><td><?= e((string) ($expense['note'] ?? '')) !== '' ? e((string) ($expense['note'] ?? '')) : '—' ?></td></tr>
            <tr><th>Date &amp; Time</th><td><?= e(expenseTrackedAt($expense)) ?></td></tr>
            <tr><th>User</th><td><?= e((string) ($expense['user'] ?? '')) ?></td></tr>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
