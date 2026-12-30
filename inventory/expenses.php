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
    $error = addExpense(
        trim($_POST['spent_on'] ?? ''),
        trim($_POST['category'] ?? ''),
        (float) ($_POST['amount'] ?? 0),
        trim($_POST['note'] ?? '')
    );
    if ($error === '') {
        flash('Expense saved. Profit and loss will subtract it.');
        header('Location: expenses.php');
        exit;
    }
}

$rows = loadExpenses();
usort($rows, function ($a, $b) {
    return strcmp((string) $b['spent_on'], (string) $a['spent_on']);
});
$spentValue = date('Y-m-d\TH:i');
if ($error !== '' && isset($_POST['spent_on'])) {
    $spentValue = str_replace(' ', 'T', substr(trim((string) $_POST['spent_on']), 0, 16));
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
    .expense-bar select {
        width: 150px;
        min-width: 150px;
        flex: 0 0 auto;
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
    .expense-table .col-when { width: 210px; }
    .expense-table .col-type { width: 130px; }
    .expense-table .col-amount { width: 110px; }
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
        text-align: right;
        white-space: nowrap;
        padding-right: 0;
        vertical-align: middle;
    }
    .expense-table .row-actions {
        display: inline-flex;
        justify-content: flex-end;
        gap: 6px;
        width: 100%;
    }
</style>
<div class="card">
    <h2 style="margin-top:0;">Expenses</h2>
    <p style="color:var(--muted);">Rent, salary, electricity, and other shop costs. Profit and loss subtracts these from gross profit. They are not tied to one product.</p>
    <?php if ($error !== ''): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>
    <?php if ($canEditExpenses): ?>
    <form method="post" class="toolbar expense-bar">
        <input type="datetime-local" name="spent_on" title="Transaction Date" value="<?= e($spentValue) ?>" required>
        <select name="category">
            <?php foreach (expenseCategories() as $category): ?>
                <option value="<?= e($category) ?>"><?= e($category) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="amount" min="0.01" step="0.01" placeholder="Amount" required>
        <input type="text" name="note" placeholder="Note">
        <button class="btn btn-primary" type="submit">Save</button>
    </form>
    <?php endif; ?>
    <table class="expense-table">
        <thead>
            <tr>
                <th class="col-when">Transaction Date</th>
                <th class="col-type">Type</th>
                <th class="col-amount">Amount</th>
                <th class="col-note">Note</th>
                <th class="col-tracked">Date &amp; Time</th>
                <th class="col-user">User</th>
                <?php if ($showExpenseActions): ?><th class="col-actions">Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach (array_slice($rows, 0, 80) as $row): ?>
            <tr>
                <td class="col-when nowrap"><?= e(expenseDisplayWhen($row)) ?></td>
                <td class="col-type"><?= e($row['category']) ?></td>
                <td class="col-amount">$<?= number_format((float) $row['amount'], 2) ?></td>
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
