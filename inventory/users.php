<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requireAdmin();

$users = loadUsers();
usort($users, function ($a, $b) {
    return strcasecmp($a['username'], $b['username']);
});

$pageTitle = 'User Accounts';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';

$iconEdit = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>';
$iconOff = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M4.9 4.9l14.2 14.2"/></svg>';
$iconOn = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 12l3 3 7-7"/><circle cx="12" cy="12" r="9"/></svg>';
$iconDel = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>';
?>

<style>
    .users-page { max-width: 1180px; margin: 0 auto; }
    .users-hero { margin-bottom: 18px; }
    .users-hero-top {
        display: flex; justify-content: space-between; align-items: center;
        gap: 12px; flex-wrap: wrap;
    }
    .users-hero h2 { margin: 0; font-size: 1.4rem; display: flex; align-items: center; gap: 10px; }
    .users-count {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 28px; height: 28px; padding: 0 8px; border-radius: 999px;
        background: rgba(47, 111, 237, 0.12); color: var(--primary);
        font-size: 0.82rem; font-weight: 700;
    }
    .users-hero p { margin: 6px 0 0; color: var(--muted); font-size: 0.9rem; }
    .users-hero-actions { display: flex; gap: 8px; flex-shrink: 0; }
    .users-card {
        padding: 0;
        overflow: hidden;
        border-radius: 14px;
        box-shadow: 0 10px 28px rgba(20, 22, 28, 0.06);
    }
    .users-table-wrap { overflow-x: auto; }
    .users-table { width: 100%; table-layout: fixed; border-collapse: separate; border-spacing: 0; }
    .users-table thead th {
        text-align: left; font-size: 0.72rem; font-weight: 700;
        letter-spacing: 0.06em; text-transform: uppercase; color: var(--muted);
        background: var(--bg); border-bottom: 1px solid var(--border);
        padding: 12px 14px; white-space: nowrap;
    }
    .users-table tbody td {
        padding: 14px; border-bottom: 1px solid var(--border);
        vertical-align: middle; font-size: 0.92rem;
    }
    .users-table tbody tr:last-child td { border-bottom: none; }
    .users-table tbody tr { transition: background 0.12s ease; }
    .users-table tbody tr:hover td { background: var(--row-hover); }
    .users-table tbody tr.is-you td { background: rgba(47, 111, 237, 0.05); }
    .users-table tbody tr.is-disabled td { opacity: 0.72; }
    .users-table .col-no { width: 48px; color: var(--muted); font-variant-numeric: tabular-nums; }
    .users-table .col-user { width: 7.8cm; }
    .users-table .col-role { width: 5.4cm; padding-left: 0; }
    .users-table .col-status { width: 92px; }
    .users-table .col-actions { width: 112px; white-space: nowrap; }
    .user-cell { display: flex; align-items: center; gap: 12px; min-width: 160px; }
    .user-avatar {
        width: 38px; height: 38px; border-radius: 50%; flex: 0 0 38px;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 0.92rem; color: #fff;
        background: var(--primary);
        box-shadow: 0 4px 10px rgba(47, 111, 237, 0.28);
    }
    .user-avatar.role-admin { background: var(--accent-purple); box-shadow: 0 4px 10px rgba(139, 92, 246, 0.3); }
    .user-name { font-weight: 700; line-height: 1.2; }
    .user-meta-line { margin-top: 3px; color: var(--muted); font-size: 0.78rem; }
    .you-tag {
        display: inline-block; margin-left: 6px; padding: 1px 7px; border-radius: 999px;
        background: rgba(47, 111, 237, 0.12); color: var(--primary);
        font-size: 0.7rem; font-weight: 700; vertical-align: 1px;
    }
    .users-page { padding-bottom: 12px; }
    .access-chips { display: flex; flex-wrap: wrap; gap: 5px; max-width: 320px; }
    .access-chips .chip { white-space: nowrap; }
    .chip-all { background: rgba(139, 92, 246, 0.14); color: var(--accent-purple); }
    .chip-more { background: transparent; border: 1px dashed var(--border-strong); color: var(--muted); }
    .chip-empty { color: var(--muted); font-size: 0.84rem; }
    .status-dot {
        display: inline-flex; align-items: center; gap: 7px;
        font-size: 0.82rem; font-weight: 650;
    }
    .status-dot::before {
        content: ''; width: 8px; height: 8px; border-radius: 50%;
        background: currentColor; box-shadow: 0 0 0 3px rgba(26, 122, 62, 0.16);
    }
    .status-dot.on { color: var(--success-text); }
    .status-dot.off { color: var(--error-text); }
    .status-dot.off::before { box-shadow: 0 0 0 3px rgba(192, 57, 43, 0.14); }
    .ua-btns { display: flex; align-items: center; justify-content: flex-end; gap: 2px; }
    .ua-btns form { margin: 0; display: inline-flex; }
    .ua-btn {
        box-sizing: border-box;
        width: 32px; height: 32px; padding: 0; margin: 0;
        display: inline-flex; align-items: center; justify-content: center;
        border: none; border-radius: 50%;
        background: transparent; color: var(--muted);
        cursor: pointer; text-decoration: none; line-height: 0;
        flex: 0 0 32px;
    }
    .ua-btn svg { width: 16px; height: 16px; display: block; }
    .ua-btn.edit { color: var(--primary); }
    .ua-btn.mute { color: var(--accent-amber); }
    .ua-btn.ok { color: var(--success-text); }
    .ua-btn.danger { color: var(--danger); }
    .ua-btn:hover { background: var(--row-hover); color: var(--text); }
    .ua-btn.edit:hover { background: rgba(47, 111, 237, 0.12); color: var(--primary); }
    .ua-btn.mute:hover { background: rgba(217, 119, 6, 0.12); color: var(--accent-amber); }
    .ua-btn.ok:hover { background: var(--success-bg); color: var(--success-text); }
    .ua-btn.danger:hover { background: var(--danger-bg); color: var(--danger); }
    .users-legend {
        display: flex; gap: 14px; flex-wrap: wrap; align-items: center;
        padding: 10px 14px; border-top: 1px solid var(--border);
        color: var(--muted); font-size: 0.75rem;
    }
    .users-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .users-legend i { width: 7px; height: 7px; border-radius: 50%; display: inline-block; }
    .users-legend .on-view { background: var(--primary); }
    .users-legend .on-edit { background: var(--success-text); }
    .users-legend .on-delete { background: var(--danger); }
    @media (max-width: 760px) {
        .users-hero-actions { width: 100%; }
        .users-hero-actions .btn { flex: 1; text-align: center; }
        .users-table .col-no { display: none; }
        .access-chips { max-width: 240px; }
    }
</style>

<div class="users-page">
    <div class="users-hero">
        <div class="users-hero-top">
            <h2>User Accounts <span class="users-count"><?= count($users) ?></span></h2>
            <div class="users-hero-actions">
                <a class="btn btn-outline" href="settings.php">Back to Settings</a>
                <a class="btn btn-primary" href="user_add.php">+ Add User</a>
            </div>
        </div>
        <p>Control who can open each page, and whether they may edit or delete.</p>
    </div>

    <div class="card users-card">
        <div class="users-table-wrap">
        <table class="users-table">
            <thead>
                <tr>
                    <th class="col-no">No.</th>
                    <th class="col-user">User</th>
                    <th class="col-role">Role</th>
                    <th>Page access</th>
                    <th class="col-status">Status</th>
                    <th class="col-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $i => $u):
                $status = userStatus($u);
                $isYou = $u['id'] === currentUserId();
                $created = strtotime((string) ($u['created_at'] ?? ''));
                $createdLabel = $created ? date('d M Y', $created) : '—';
                $initial = strtoupper(substr((string) $u['username'], 0, 1));
                $rowClass = trim(($isYou ? 'is-you' : '') . ' ' . ($status === 'disabled' ? 'is-disabled' : ''));
            ?>
                <tr class="<?= e($rowClass) ?>">
                    <td class="col-no"><?= $i + 1 ?></td>
                    <td class="col-user">
                        <div class="user-cell">
                            <span class="user-avatar role-<?= e($u['role']) ?>"><?= e($initial) ?></span>
                            <div>
                                <div class="user-name">
                                    <?= e($u['username']) ?>
                                    <?php if ($isYou): ?><span class="you-tag">You</span><?php endif; ?>
                                </div>
                                <div class="user-meta-line">Joined <?= e($createdLabel) ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="col-role"><span class="role-pill <?= e($u['role']) ?>"><?= e(roleLabel($u['role'])) ?></span></td>
                    <td>
                        <div class="access-chips"><?php renderAccessChips($u, 3); ?></div>
                    </td>
                    <td>
                        <span class="status-dot <?= $status === 'active' ? 'on' : 'off' ?>">
                            <?= $status === 'active' ? 'Active' : 'Disabled' ?>
                        </span>
                    </td>
                    <td class="col-actions">
                        <div class="ua-btns">
                            <a class="ua-btn edit" href="user_edit.php?id=<?= $u['id'] ?>" title="Edit" aria-label="Edit"><?= $iconEdit ?></a>
                            <?php if (!$isYou): ?>
                                <form method="post" action="user_toggle_status.php">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <?php if ($status === 'active'): ?>
                                        <button class="ua-btn mute" type="submit" title="Disable" aria-label="Disable"><?= $iconOff ?></button>
                                    <?php else: ?>
                                        <button class="ua-btn ok" type="submit" title="Enable" aria-label="Enable"><?= $iconOn ?></button>
                                    <?php endif; ?>
                                </form>
                                <form method="post" action="user_delete.php" onsubmit="return confirm('Delete user &quot;<?= e($u['username']) ?>&quot;?');">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <button class="ua-btn danger" type="submit" title="Delete" aria-label="Delete"><?= $iconDel ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="users-legend">
            <span>Access dots</span>
            <span><i class="on-view"></i> View</span>
            <span><i class="on-edit"></i> Edit</span>
            <span><i class="on-delete"></i> Delete</span>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
