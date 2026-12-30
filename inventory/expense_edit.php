<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('expenses', 'edit');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$expense = findExpense($id);
if ($expense === null) {
    flash('Expense not found.', 'error');
    header('Location: expenses.php');
    exit;
}

$confirming = false;
$error = '';
$spentValue = expenseDatetimeLocalValue((string) ($expense['spent_on'] ?? ''));
$category = (string) ($expense['category'] ?? '');
$postedCategory = $category;
$postedCategoryNew = '';
$amount = (float) ($expense['amount'] ?? 0);
$note = (string) ($expense['note'] ?? '');
$payment = normalizeExpensePayment((string) ($expense['payment_type'] ?? 'cash'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $spentValue = trim((string) ($_POST['spent_on'] ?? ''));
    $postedCategory = trim((string) ($_POST['category'] ?? ''));
    $postedCategoryNew = trim((string) ($_POST['category_new'] ?? ''));
    $category = resolveExpenseCategory($postedCategory, $postedCategoryNew);
    $amount = (float) ($_POST['amount'] ?? 0);
    $note = trim((string) ($_POST['note'] ?? ''));
    $payment = normalizeExpensePayment((string) ($_POST['payment_type'] ?? 'cash'));
    $error = expenseInputError($spentValue, $category, $amount, $payment);
    if ($error === '') {
        if (!empty($_POST['confirm_edit'])) {
            $error = updateExpense($id, $spentValue, $category, $amount, $note, $payment);
            if ($error === '') {
                flash('Expense updated. Profit and loss will use the new amount.');
                header('Location: expenses.php');
                exit;
            }
        } else {
            $confirming = true;
        }
    }
}

$pageTitle = 'Edit Expense';
require __DIR__ . '/includes/layout_top.php';
?>
<style>
    .expense-type-wrap { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; width: 100%; }
    .expense-type-wrap select, .expense-type-wrap input { flex: 1; min-width: 160px; width: auto; }
</style>
<div class="card" style="max-width:640px;">
    <?php if ($confirming): ?>
        <h2 style="margin-top:0;">Do you want to edit this expense?</h2>
        <p style="color:var(--muted);">Profit and loss will use these new values.</p>
        <form method="post" style="display:flex; gap:8px; margin: 0 0 16px; flex-wrap:wrap;">
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="spent_on" value="<?= e($spentValue) ?>">
            <input type="hidden" name="category" value="<?= e($category) ?>">
            <input type="hidden" name="amount" value="<?= e((string) $amount) ?>">
            <input type="hidden" name="payment_type" value="<?= e($payment) ?>">
            <input type="hidden" name="note" value="<?= e($note) ?>">
            <button class="btn btn-primary" type="submit" name="confirm_edit" value="1">Yes, Edit</button>
            <a class="btn btn-outline" href="expenses.php">Cancel</a>
        </form>
        <table>
            <tbody>
                <tr><th>Transaction Date</th><td><?= e(normalizeExpenseDate($spentValue)) ?></td></tr>
                <tr><th>Type</th><td><?= e($category) ?></td></tr>
                <tr><th>Amount</th><td>$<?= number_format($amount, 2) ?></td></tr>
                <tr><th>Payment</th><td><?= e(paymentTypeLabel($payment)) ?></td></tr>
                <tr><th>Note</th><td><?= e($note) !== '' ? e($note) : '—' ?></td></tr>
                <tr><th>Date &amp; Time</th><td><?= e(expenseTrackedAt($expense)) ?></td></tr>
            </tbody>
        </table>
    <?php else: ?>
        <h2 style="margin-top:0;">Edit expense</h2>
        <?php if ($error !== ''): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="stack">
            <input type="hidden" name="id" value="<?= $id ?>">
            <label for="spent_on">Transaction Date</label>
            <input type="datetime-local" id="spent_on" name="spent_on" value="<?= e(expenseDatetimeLocalValue($spentValue)) ?>" required>
            <label>Date &amp; Time</label>
            <input type="text" value="<?= e(expenseTrackedAt($expense)) ?>" readonly title="Created or last edited">
            <label>Type</label>
            <?= expenseTypeSelectHtml(
                $postedCategory === '__new__' ? '__new__' : $category,
                $postedCategoryNew
            ) ?>
            <label for="amount">Amount</label>
            <input type="number" id="amount" name="amount" min="0.01" step="0.01" value="<?= e(number_format($amount, 2, '.', '')) ?>" required>
            <label for="payment_type">Payment</label>
            <?= expensePaymentSelectHtml($payment) ?>
            <label for="note">Note</label>
            <input type="text" id="note" name="note" value="<?= e($note) ?>">
            <div class="toolbar" style="margin-top:16px;">
                <button class="btn btn-primary" type="submit">Save</button>
                <a class="btn btn-outline" href="expenses.php">Back</a>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
