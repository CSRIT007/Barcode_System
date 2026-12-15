<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('shift');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!userHasPage('shift', 'edit')) {
        flash('You do not have permission to open or close a shift.', 'error');
        header('Location: shift.php');
        exit;
    }
    if (($_POST['action'] ?? '') === 'open') {
        $error = openCashShift((float) ($_POST['float'] ?? 0));
    } elseif (($_POST['action'] ?? '') === 'close') {
        $error = closeCashShift((float) ($_POST['counted'] ?? 0));
    }
    if ($error === '') {
        flash(($_POST['action'] ?? '') === 'open' ? 'Shift opened.' : 'Shift closed.');
        header('Location: shift.php');
        exit;
    }
}
$open = openShiftForUser();
$shifts = loadShifts();
usort($shifts, function ($a, $b) {
    return strcmp($b['opened_at'], $a['opened_at']);
});

$pageTitle = 'Cash Shift';
require __DIR__ . '/includes/layout_top.php';
?>
<div class="card" style="max-width:720px;">
    <h2 style="margin-top:0;">Cash shift</h2>
    <?php if ($error !== ''): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>
    <?php if (!$open): ?>
        <?php if (userHasPage('shift', 'edit')): ?>
        <form method="post" class="form-grid">
            <input type="hidden" name="action" value="open">
            <div>
                <label>Opening cash in the drawer</label>
                <input type="number" name="float" min="0" step="0.01" value="0" required>
            </div>
            <div class="full"><button class="btn btn-primary" type="submit">Open shift</button></div>
        </form>
        <?php else: ?>
        <p style="color:var(--muted);">No shift is open. You can view history only.</p>
        <?php endif; ?>
    <?php else: ?>
        <p>Opened <?= e($open['opened_at']) ?> with $<?= number_format((float) $open['opening_float'], 2) ?>.</p>
        <?php if (userHasPage('shift', 'edit')): ?>
        <form method="post" class="form-grid">
            <input type="hidden" name="action" value="close">
            <div>
                <label>Cash counted now</label>
                <input type="number" name="counted" min="0" step="0.01" required>
            </div>
            <div class="full"><button class="btn btn-primary" type="submit">Close shift</button></div>
        </form>
        <?php endif; ?>
    <?php endif; ?>
</div>
<div class="card">
    <h2 style="margin-top:0;">Shift history</h2>
    <?php if (!$shifts): ?>
        <p style="color:var(--muted);">No shifts yet.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Opened</th><th>Closed</th><th>User</th><th>Float</th><th>Expected</th><th>Counted</th><th>Difference</th></tr></thead>
        <tbody>
        <?php foreach (array_slice($shifts, 0, 20) as $shift): ?>
            <tr>
                <td><?= e($shift['opened_at']) ?></td>
                <td><?= e($shift['closed_at'] ?: 'Open') ?></td>
                <td><?= e($shift['user']) ?></td>
                <td>$<?= number_format((float) $shift['opening_float'], 2) ?></td>
                <td><?= $shift['closed_at'] ? '$' . number_format((float) $shift['expected_cash'], 2) : '' ?></td>
                <td><?= $shift['closed_at'] ? '$' . number_format((float) $shift['counted_cash'], 2) : '' ?></td>
                <td><?= $shift['closed_at'] ? '$' . number_format((float) $shift['difference'], 2) : '' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
