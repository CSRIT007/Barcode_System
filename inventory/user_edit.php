<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requireAdmin();

$users = loadUsers();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$user = findUserById($users, $id);

if ($user === null) {
    flash('User not found.', 'error');
    header('Location: users.php');
    exit;
}

$isSelf = $id === currentUserId();
$errors = [];
$old = ['role' => $user['role'], 'page_access' => userPageAccess($user)];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['role'] = $isSelf ? $user['role'] : ($_POST['role'] ?? $user['role']);
    $old['page_access'] = pageAccessFromPost($_POST);
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!array_key_exists($old['role'], roleOptions())) {
        $errors[] = 'Invalid role.';
    }
    if ($user['role'] === 'admin' && $old['role'] !== 'admin' && countActiveAdmins($users) <= 1) {
        $errors[] = 'You cannot remove the last remaining admin.';
    }
    if ($password !== '' || $confirm !== '') {
        if (strlen($password) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        } elseif ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }
    }

    if (!$errors) {
        $index = findUserIndexById($users, $id);
        $users[$index]['role'] = $old['role'];
        $users[$index]['permissions'] = [];
        $users[$index]['page_access'] = $old['role'] === 'admin' ? [] : $old['page_access'];
        if ($password !== '') {
            $users[$index]['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        saveUsers($users);
        flash("User \"{$user['username']}\" updated.");
        header('Location: users.php');
        exit;
    }
}

$pageTitle = 'Edit User';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>

<div class="card user-card">
    <div class="user-hero">
        <div>
            <h2>Edit user</h2>
            <p><code class="code"><?= e($user['username']) ?></code> · set role and which pages they can use</p>
        </div>
        <a class="btn btn-outline" href="users.php">Back</a>
    </div>

    <?php if ($errors): ?>
        <div class="errors">
            <ul style="margin:0; padding-left:18px;">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form class="stack" method="post">
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="user-meta">
            <div>
                <label for="role">Role</label>
                <select id="role" name="role" <?= $isSelf ? 'disabled' : '' ?>>
                    <?php foreach (roleOptions() as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $value === $old['role'] ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($isSelf): ?>
                    <input type="hidden" name="role" value="<?= e($old['role']) ?>">
                    <p style="color:var(--muted); font-size:0.8rem; margin-top:4px;">You can't change your own role.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php renderPageAccessGrid($old['page_access']); ?>

        <div class="user-meta">
            <div>
                <label for="password">New password <span style="font-weight:400; color:var(--muted);">(blank = keep)</span></label>
                <input type="password" id="password" name="password" minlength="6">
            </div>
            <div>
                <label for="confirm_password">Confirm new password</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="6">
            </div>
        </div>

        <div style="margin-top:20px; display:flex; gap:8px;">
            <button class="btn btn-primary" type="submit">Save Changes</button>
            <a class="btn btn-outline" href="users.php">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
