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
?>

<div class="card">
    <div class="user-hero">
        <div>
            <h2>User Accounts <span style="color:var(--muted); font-weight:400;">(<?= count($users) ?>)</span></h2>
            <p>Control who can open each page, and whether they may edit or delete.</p>
        </div>
        <span style="display:flex; gap:8px;">
            <a class="btn btn-outline" href="settings.php">Back to Settings</a>
            <a class="btn btn-primary" href="user_add.php">+ Add User</a>
        </span>
    </div>
    <table>
        <thead><tr><th>No.</th><th>Username</th><th>Role</th><th>Page access</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $i => $u): $status = userStatus($u); ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td>
                    <?= e($u['username']) ?>
                    <?php if ($u['id'] === currentUserId()): ?>
                        <span style="color:var(--muted); font-size:0.8em;">(you)</span>
                    <?php endif; ?>
                </td>
                <td><span class="role-pill <?= e($u['role']) ?>"><?= e(roleLabel($u['role'])) ?></span></td>
                <td><?php renderAccessChips($u); ?></td>
                <td><span class="status-badge status-<?= $status ?>"><?= $status === 'active' ? 'Active' : 'Disabled' ?></span></td>
                <td class="nowrap"><?= e($u['created_at']) ?></td>
                <td class="actions">
                    <a class="btn btn-outline" href="user_edit.php?id=<?= $u['id'] ?>">Edit</a>
                    <?php if ($u['id'] !== currentUserId()): ?>
                        <form method="post" action="user_toggle_status.php" style="display:inline;">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button class="btn btn-outline" type="submit"><?= $status === 'active' ? 'Disable' : 'Enable' ?></button>
                        </form>
                        <form method="post" action="user_delete.php" onsubmit="return confirm('Delete user &quot;<?= e($u['username']) ?>&quot;?');" style="display:inline;">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button class="btn btn-danger" type="submit">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
