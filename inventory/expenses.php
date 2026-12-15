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
require __DIR__ . '/includes/layout_top.php';
?>
<div class="card" style="max-width:980px;">
    <h2 style="margin-top:0;">Expenses</h2>
    <p style="color:var(--muted);">Rent, salary, electricity, and other shop costs. Profit and loss subtracts these from gross profit. They are not tied to one product.</p>
    <?php if ($error !== ''): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>
    <?php if ($canEditExpenses): ?>
    <form method="post" class="toolbar" style="flex-wrap:wrap;">
        <input type="datetime-local" name="spent_on" title="Date and time" value="<?= e($spentValue) ?>" required style="width:210px;">
        <select name="category">
            <?php foreach (expenseCategories() as $category): ?>
                <option value="<?= e($category) ?>"><?= e($category) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="amount" min="0.01" step="0.01" placeholder="Amount" required style="width:120px;">
        <input type="text" name="note" placeholder="Note">
        <button class="btn btn-primary" type="submit">Save</button>
    </form>
    <?php endif; ?>
    <table>
        <thead>
            <tr>
                <th>Date &amp; time</th>
                <th>Type</th>
                <th>Amount</th>
                <th>Note</th>
                <th>User</th>
                <?php if ($showExpenseActions): ?><th>Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach (array_slice($rows, 0, 80) as $row): ?>
            <tr>
                <td class="nowrap"><?= e(expenseDisplayWhen($row)) ?></td>
                <td><?= e($row['category']) ?></td>
                <td>$<?= number_format((float) $row['amount'], 2) ?></td>
                <td><?= e($row['note'] ?? '') ?></td>
                <td><?= e($row['user'] ?? '') ?></td>
                <?php if ($showExpenseActions): ?>
                <td class="actions">
                    <?php if ($canEditExpenses): ?>
                        <a class="btn btn-outline" href="expense_edit.php?id=<?= (int) $row['id'] ?>">Edit</a>
                    <?php endif; ?>
                    <?php if ($canDeleteExpenses): ?>
                        <a class="btn btn-danger" href="expense_delete.php?id=<?= (int) $row['id'] ?>">Delete</a>
                    <?php endif; ?>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
