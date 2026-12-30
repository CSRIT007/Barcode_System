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
$openId = $open ? (int) $open['id'] : 0;
$shifts = loadShifts();
usort($shifts, function ($a, $b) {
    return strcmp($b['opened_at'], $a['opened_at']);
});

$canEditShift = userHasPage('shift', 'edit');
$openMove = ['cash_sales' => 0.0, 'cash_refunds' => 0.0, 'cash_expenses' => 0.0];
$openExpected = 0.0;
if ($open) {
    $openMove = shiftCashMovement((int) $open['id']);
    $openExpected = shiftExpectedCash($open, $openMove);
}

$money = static function ($n): string {
    return '$' . number_format((float) $n, 2);
};
$fmtWhen = static function (string $value): array {
    if ($value === '') {
        return ['main' => 'Open', 'sub' => ''];
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return ['main' => $value, 'sub' => ''];
    }
    return ['main' => date('d M Y', $ts), 'sub' => date('H:i', $ts)];
};
$diffClass = static function ($n): string {
    $n = (float) $n;
    if (abs($n) < 0.005) {
        return 'even';
    }
    return $n > 0 ? 'over' : 'short';
};
$diffLabel = static function ($n) use ($money): string {
    $n = (float) $n;
    if (abs($n) < 0.005) {
        return $money(0);
    }
    return ($n > 0 ? '+' : '') . $money($n);
};

$pageTitle = 'Cash Shift';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>
<style>
    .shift-page { max-width: 1100px; margin: 0 auto; }
    .shift-hero { margin-bottom: 18px; }
    .shift-hero-top {
        display: flex; justify-content: space-between; align-items: center;
        gap: 12px; flex-wrap: wrap;
    }
    .shift-hero h2 { margin: 0; font-size: 1.4rem; display: flex; align-items: center; gap: 10px; }
    .shift-hero p { margin: 6px 0 0; color: var(--muted); font-size: 0.9rem; max-width: 64ch; }
    .shift-status {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 4px 12px; border-radius: 999px; font-size: 0.78rem; font-weight: 700;
    }
    .shift-status::before {
        content: ''; width: 8px; height: 8px; border-radius: 50%;
        background: currentColor;
    }
    .shift-status.open { background: var(--success-bg); color: var(--success-text); }
    .shift-status.open::before { box-shadow: 0 0 0 3px rgba(26, 122, 62, 0.16); }
    .shift-status.idle { background: var(--code-bg); color: var(--muted); }
    .shift-cta {
        display: flex; align-items: flex-start; gap: 18px; flex-wrap: wrap;
        padding: 22px; margin-bottom: 16px;
        border-radius: 14px; border: 1px solid var(--border);
        background:
            linear-gradient(155deg, rgba(47, 111, 237, 0.14) 0%, rgba(47, 111, 237, 0.03) 55%, transparent 80%),
            var(--surface);
        box-shadow: 0 10px 28px rgba(20, 22, 28, 0.06);
    }
    .shift-cta.is-open {
        background:
            linear-gradient(155deg, rgba(26, 122, 62, 0.16) 0%, rgba(26, 122, 62, 0.03) 55%, transparent 80%),
            var(--surface);
    }
    .shift-ico {
        width: 52px; height: 52px; border-radius: 50%; flex: 0 0 52px;
        display: flex; align-items: center; justify-content: center;
        background: var(--primary); color: #fff;
        box-shadow: 0 6px 14px rgba(47, 111, 237, 0.32);
    }
    .shift-cta.is-open .shift-ico {
        background: var(--success-text);
        box-shadow: 0 6px 14px rgba(26, 122, 62, 0.32);
    }
    .shift-ico svg { width: 24px; height: 24px; }
    .shift-cta-copy { flex: 1 1 240px; min-width: 0; }
    .shift-cta h3 { margin: 0 0 4px; font-size: 1.12rem; }
    .shift-cta p { margin: 0; color: var(--muted); font-size: 0.88rem; }
    .shift-form {
        display: flex; align-items: flex-end; gap: 10px; flex-wrap: wrap;
        margin-left: auto;
    }
    .shift-form label {
        display: block; font-size: 0.78rem; font-weight: 700; color: var(--muted);
        margin-bottom: 4px; letter-spacing: 0.04em; text-transform: uppercase;
    }
    .shift-form input[type=number] {
        width: 160px; height: 38px; box-sizing: border-box; padding: 8px 10px;
        border: 1px solid var(--border-strong); border-radius: 6px;
        font-size: 0.95rem; background: var(--surface); color: var(--text);
    }
    .shift-form .btn {
        height: 38px; min-height: 38px; box-sizing: border-box; padding: 0 16px;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 0.9rem; line-height: 1;
    }
    .shift-diff-live { font-size: 0.8rem; font-weight: 700; min-height: 1.2em; margin-top: 6px; }
    .shift-diff-live.even { color: var(--success-text); }
    .shift-diff-live.over { color: var(--accent-amber); }
    .shift-diff-live.short { color: var(--danger); }
    .shift-stats {
        display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px;
        margin-bottom: 16px;
    }
    .shift-stat {
        padding: 16px; border: 1px solid var(--border); border-radius: 12px;
        background: var(--surface); min-width: 0;
    }
    .shift-stat .label { font-size: 0.75rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 700; }
    .shift-stat .value { margin-top: 6px; font-size: 1.15rem; font-weight: 750; color: var(--text); font-variant-numeric: tabular-nums; }
    .shift-stat .hint { margin-top: 2px; font-size: 0.78rem; color: var(--muted); }
    .shift-card { padding: 0; overflow: hidden; border-radius: 14px; box-shadow: 0 10px 28px rgba(20, 22, 28, 0.06); }
    .shift-card h3 {
        margin: 0; padding: 14px 16px; font-size: 0.95rem;
        border-bottom: 1px solid var(--border);
        display: flex; align-items: center; justify-content: space-between; gap: 8px;
    }
    .shift-card h3 span { color: var(--muted); font-weight: 600; font-size: 0.78rem; }
    .shift-table-wrap { overflow-x: auto; }
    .shift-table { width: 100%; border-collapse: separate; border-spacing: 0; }
    .shift-table th {
        text-align: left; font-size: 0.72rem; font-weight: 700;
        letter-spacing: 0.06em; text-transform: uppercase; color: var(--muted);
        background: var(--bg); border-bottom: 1px solid var(--border);
        padding: 12px 16px; white-space: nowrap;
    }
    .shift-table td {
        padding: 12px 16px; border-bottom: 1px solid var(--border);
        vertical-align: middle; font-size: 0.92rem;
    }
    .shift-table tr:last-child td { border-bottom: none; }
    .shift-table tbody tr:hover td { background: var(--row-hover); }
    .shift-table .num { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .shift-table .col-diff { text-align: right; }
    .when-main { font-weight: 650; }
    .when-sub { color: var(--muted); font-size: 0.78rem; margin-top: 2px; }
    .shift-user { display: flex; align-items: center; gap: 10px; }
    .shift-avatar {
        width: 32px; height: 32px; border-radius: 50%; flex: 0 0 32px;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 0.82rem; color: #fff; background: var(--primary);
    }
    .pill {
        display: inline-block; padding: 2px 10px; border-radius: 999px;
        font-size: 0.75rem; font-weight: 700;
    }
    .pill.open { background: var(--success-bg); color: var(--success-text); }
    .pill.closed { background: var(--code-bg); color: var(--muted); }
    .pill.even { background: var(--success-bg); color: var(--success-text); }
    .pill.over { background: rgba(217, 119, 6, 0.14); color: var(--accent-amber); }
    .pill.short { background: var(--danger-bg); color: var(--danger); }
    .shift-empty { padding: 28px 16px; text-align: center; color: var(--muted); }
    @media (max-width: 900px) {
        .shift-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .shift-form { margin-left: 0; width: 100%; }
    }
    @media (max-width: 560px) {
        .shift-stats { grid-template-columns: 1fr; }
        .shift-form input[type=number] { width: 100%; }
        .shift-form .btn { width: 100%; }
    }
</style>

<div class="shift-page">
    <div class="shift-hero">
        <div class="shift-hero-top">
            <h2>Cash Shift</h2>
            <?php if ($open): ?>
                <span class="shift-status open">Drawer open</span>
            <?php else: ?>
                <span class="shift-status idle">No open shift</span>
            <?php endif; ?>
        </div>
        <p>Count the cash in the drawer when you start, then count again when you finish. The difference is counted cash minus expected cash.</p>
    </div>

    <?php if ($error !== ''): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>

    <?php if (!$open): ?>
        <div class="shift-cta">
            <span class="shift-ico" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/></svg>
            </span>
            <div class="shift-cta-copy">
                <h3>Open the cash drawer</h3>
                <p>Enter the cash already in the drawer. Cash sales add to it. Cash refunds and cash expenses come out.</p>
            </div>
            <?php if ($canEditShift): ?>
            <form method="post" class="shift-form">
                <input type="hidden" name="action" value="open">
                <div>
                    <label for="float">Opening cash</label>
                    <input type="number" id="float" name="float" min="0" step="0.01" value="0" required>
                </div>
                <button class="btn btn-primary" type="submit">Open shift</button>
            </form>
            <?php else: ?>
            <p class="shift-cta-copy" style="flex:0 0 auto; margin:0;">You can view history only.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php $opened = $fmtWhen((string) $open['opened_at']); ?>
        <div class="shift-cta is-open">
            <span class="shift-ico" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/></svg>
            </span>
            <div class="shift-cta-copy">
                <h3>Shift is open</h3>
                <p>Started <?= e($opened['main']) ?> at <?= e($opened['sub']) ?> · <?= e((string) $open['user']) ?></p>
            </div>
            <?php if ($canEditShift): ?>
            <form method="post" class="shift-form">
                <input type="hidden" name="action" value="close">
                <div>
                    <label for="counted">Cash counted now</label>
                    <input type="number" id="counted" name="counted" min="0" step="0.01" required>
                    <div class="shift-diff-live" id="shift-diff-live"></div>
                </div>
                <button class="btn btn-primary" type="submit">Close shift</button>
            </form>
            <?php endif; ?>
        </div>
        <div class="shift-stats">
            <div class="shift-stat">
                <div class="label">Opening cash</div>
                <div class="value"><?= e($money($open['opening_float'])) ?></div>
                <div class="hint">Float in the drawer</div>
            </div>
            <div class="shift-stat">
                <div class="label">Cash sales</div>
                <div class="value"><?= e($money($openMove['cash_sales'])) ?></div>
                <div class="hint">Paid in this shift</div>
            </div>
            <div class="shift-stat">
                <div class="label">Cash refunds</div>
                <div class="value"><?= e($money($openMove['cash_refunds'])) ?></div>
                <div class="hint">Returned this shift</div>
            </div>
            <div class="shift-stat">
                <div class="label">Cash expenses</div>
                <div class="value"><?= e($money($openMove['cash_expenses'])) ?></div>
                <div class="hint">Paid from the drawer</div>
            </div>
            <div class="shift-stat">
                <div class="label">Expected in drawer</div>
                <div class="value"><?= e($money($openExpected)) ?></div>
                <div class="hint">Float + sales − refunds − expenses</div>
            </div>
        </div>
    <?php endif; ?>

    <div class="card shift-card">
        <h3>Shift history <span><?= count($shifts) ?> shift<?= count($shifts) === 1 ? '' : 's' ?></span></h3>
        <?php if (!$shifts): ?>
            <div class="shift-empty">No shifts yet. Open the drawer to start the first one.</div>
        <?php else: ?>
        <div class="shift-table-wrap">
        <table class="shift-table">
            <thead>
                <tr>
                    <th>Opened</th>
                    <th>Closed</th>
                    <th>User</th>
                    <th class="num">Float</th>
                    <th class="num">Expected</th>
                    <th class="num">Counted</th>
                    <th class="num col-diff">Difference</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach (array_slice($shifts, 0, 20) as $shift): ?>
                <?php
                    $isOpen = empty($shift['closed_at']);
                    $opened = $fmtWhen((string) ($shift['opened_at'] ?? ''));
                    $closed = $fmtWhen((string) ($shift['closed_at'] ?? ''));
                    $initial = strtoupper(substr((string) ($shift['user'] ?? '?'), 0, 1));
                    if ($isOpen) {
                        $move = ((int) ($shift['id'] ?? 0) === $openId)
                            ? $openMove
                            : shiftCashMovement((int) $shift['id']);
                        $expected = shiftExpectedCash($shift, $move);
                        $counted = null;
                        $diff = null;
                    } else {
                        $expected = (float) ($shift['expected_cash'] ?? 0);
                        $counted = (float) ($shift['counted_cash'] ?? 0);
                        $diff = (float) ($shift['difference'] ?? 0);
                    }
                ?>
                <tr>
                    <td>
                        <div class="when-main"><?= e($opened['main']) ?></div>
                        <div class="when-sub"><?= e($opened['sub']) ?></div>
                    </td>
                    <td>
                        <?php if ($isOpen): ?>
                            <span class="pill open">Open</span>
                        <?php else: ?>
                            <div class="when-main"><?= e($closed['main']) ?></div>
                            <div class="when-sub"><?= e($closed['sub']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="shift-user">
                            <span class="shift-avatar"><?= e($initial) ?></span>
                            <?= e((string) ($shift['user'] ?? '')) ?>
                        </div>
                    </td>
                    <td class="num"><?= e($money($shift['opening_float'] ?? 0)) ?></td>
                    <td class="num"><?= e($money($expected)) ?></td>
                    <td class="num"><?= $counted === null ? '—' : e($money($counted)) ?></td>
                    <td class="num col-diff">
                        <?php if ($diff === null): ?>
                            —
                        <?php else: ?>
                            <span class="pill <?= e($diffClass($diff)) ?>"><?= e($diffLabel($diff)) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php if ($open && $canEditShift): ?>
<script>
(function () {
    var input = document.getElementById('counted');
    var live = document.getElementById('shift-diff-live');
    var expected = <?= json_encode($openExpected) ?>;
    if (!input || !live) return;
    function money(n) {
        var abs = Math.abs(n).toFixed(2);
        return (n < 0 ? '-$' : '$') + abs;
    }
    function update() {
        var counted = parseFloat(input.value);
        if (isNaN(counted)) {
            live.textContent = '';
            live.className = 'shift-diff-live';
            return;
        }
        var diff = Math.round((counted - expected) * 100) / 100;
        if (Math.abs(diff) < 0.005) {
            live.textContent = 'Matches expected';
            live.className = 'shift-diff-live even';
        } else if (diff > 0) {
            live.textContent = 'Over by ' + money(diff);
            live.className = 'shift-diff-live over';
        } else {
            live.textContent = 'Short by ' + money(Math.abs(diff));
            live.className = 'shift-diff-live short';
        }
    }
    input.addEventListener('input', update);
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
