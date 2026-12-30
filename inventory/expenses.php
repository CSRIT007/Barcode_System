<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('expenses');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!userHasPage('expenses', 'edit')) {
        flash('You do not have permission to add expenses.', 'error');
        header('Location: expenses.php');
        exit;
    }
    $payment = normalizeExpensePayment((string) ($_POST['payment_type'] ?? 'cash'));
    $error = addExpense(
        trim($_POST['spent_on'] ?? ''),
        resolveExpenseCategory((string) ($_POST['category'] ?? ''), (string) ($_POST['category_new'] ?? '')),
        (float) ($_POST['amount'] ?? 0),
        trim($_POST['note'] ?? ''),
        $payment
    );
    if ($error === '') {
        flash($payment === 'cash'
            ? 'Expense saved. Profit and loss and the cash drawer will subtract it.'
            : 'Expense saved. Profit and loss will subtract it.');
        header('Location: expenses.php');
        exit;
    }
}

$rows = loadExpenses();
usort($rows, function ($a, $b) {
    return strcmp((string) $b['spent_on'], (string) $a['spent_on']);
});
$spentValue = date('Y-m-d\TH:i');
$postedCategory = '';
$postedCategoryNew = '';
$postedPayment = 'cash';
if ($error !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['spent_on'])) {
        $spentValue = str_replace(' ', 'T', substr(trim((string) $_POST['spent_on']), 0, 16));
    }
    $postedCategory = trim((string) ($_POST['category'] ?? ''));
    $postedCategoryNew = trim((string) ($_POST['category_new'] ?? ''));
    $postedPayment = normalizeExpensePayment((string) ($_POST['payment_type'] ?? 'cash'));
}
$canEditExpenses = userHasPage('expenses', 'edit');
$canDeleteExpenses = userHasPage('expenses', 'delete');
$showExpenseActions = $canEditExpenses || $canDeleteExpenses;

$pageTitle = 'Expenses';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>
<style>
    .expense-bar {
        width: 100%;
        justify-content: space-between;
        gap: 12px;
    }
    .expense-bar input[type=datetime-local] {
        width: 240px;
        min-width: 240px;
        flex: 0 0 auto;
    }
    .expense-bar .expense-type-wrap {
        display: flex;
        align-items: center;
        gap: 8px;
        flex: 0 0 auto;
    }
    .expense-bar .expense-type-wrap select {
        width: 150px;
        min-width: 150px;
        flex: 0 0 auto;
    }
    .expense-bar .expense-type-wrap input[name=category_new] {
        width: 160px;
        min-width: 140px;
        flex: 0 0 auto;
    }
    .expense-bar select {
        width: 150px;
        min-width: 150px;
        flex: 0 0 auto;
    }
    .expense-bar select[name=payment_type] {
        width: 110px;
        min-width: 110px;
    }
    .expense-bar input[type=number] {
        width: 120px;
        min-width: 120px;
        flex: 0 0 auto;
    }
    .expense-bar input[type=text] {
        flex: 1 1 auto;
        min-width: 220px;
        width: auto;
    }
    .expense-bar .btn {
        height: 38px;
        min-height: 38px;
        box-sizing: border-box;
        padding: 0 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        line-height: 1;
        flex: 0 0 auto;
    }
    .expense-table {
        width: 100%;
        table-layout: fixed;
    }
    .expense-table .col-no { width: 48px; white-space: nowrap; }
    .expense-table .col-when { width: 210px; }
    .expense-table .col-type { width: 120px; }
    .expense-table .col-amount { width: 100px; }
    .expense-table .col-pay { width: 90px; white-space: nowrap; }
    .expense-table .col-tracked { width: 180px; white-space: nowrap; }
    .expense-table .col-user { width: 110px; white-space: nowrap; }
    .expense-table .col-note {
        width: auto;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .expense-table th.col-actions,
    .expense-table td.col-actions {
        width: 132px;
        text-align: center;
        white-space: nowrap;
        padding-right: 0;
        vertical-align: middle;
    }
    .expense-table .row-actions {
        display: inline-flex;
        justify-content: center;
        gap: 6px;
        width: 100%;
    }
</style>
<div class="card">
    <h2 style="margin-top:0;">Expenses</h2>
    <p style="color:var(--muted);">Rent, salary, electricity, and other shop costs. Profit and loss subtracts these from gross profit. Cash comes out of the open cash drawer.</p>
    <?php if ($error !== ''): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>
    <?php if ($canEditExpenses): ?>
    <form method="post" class="toolbar expense-bar">
        <input type="datetime-local" name="spent_on" title="Transaction Date" value="<?= e($spentValue) ?>" required>
        <?= expenseTypeSelectHtml($postedCategory, $postedCategoryNew) ?>
        <input type="number" name="amount" min="0.01" step="0.01" placeholder="Amount" required>
        <?= expensePaymentSelectHtml($postedPayment) ?>
        <input type="text" name="note" placeholder="Note">
        <button class="btn btn-primary" type="submit">Save</button>
    </form>
    <?php endif; ?>
    <table class="expense-table">
        <thead>
            <tr>
                <th class="col-no">No.</th>
                <th class="col-when">Transaction Date</th>
                <th class="col-type">Type</th>
                <th class="col-amount">Amount</th>
                <th class="col-pay">Payment</th>
                <th class="col-note">Note</th>
                <th class="col-tracked">Date &amp; Time</th>
                <th class="col-user">User</th>
                <?php if ($showExpenseActions): ?><th class="col-actions">Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php $rowNo = 0; foreach (array_slice($rows, 0, 80) as $row): $rowNo++; ?>
            <tr>
                <td class="col-no"><?= (int) $rowNo ?></td>
                <td class="col-when nowrap"><?= e(expenseDisplayWhen($row)) ?></td>
                <td class="col-type"><?= e($row['category']) ?></td>
                <td class="col-amount">$<?= number_format((float) $row['amount'], 2) ?></td>
                <td class="col-pay"><?= e(expensePaymentLabel($row)) ?></td>
                <td class="col-note" title="<?= e($row['note'] ?? '') ?>"><?= e($row['note'] ?? '') ?></td>
                <td class="col-tracked nowrap"><?= e(expenseTrackedAt($row)) ?></td>
                <td class="col-user"><?= e($row['user'] ?? '') ?></td>
                <?php if ($showExpenseActions): ?>
                <td class="col-actions">
                    <span class="row-actions">
                    <?php if ($canEditExpenses): ?>
                        <a class="btn btn-outline" href="expense_edit.php?id=<?= (int) $row['id'] ?>">Edit</a>
                    <?php endif; ?>
                    <?php if ($canDeleteExpenses): ?>
                        <a class="btn btn-danger" href="expense_delete.php?id=<?= (int) $row['id'] ?>">Delete</a>
                    <?php endif; ?>
                    </span>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
