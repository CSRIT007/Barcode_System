<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requireAdmin();

$users = loadUsers();
$errors = [];
$old = ['username' => '', 'role' => 'staff', 'page_access' => defaultStaffPageAccess()];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['username'] = trim($_POST['username'] ?? '');
    $old['role'] = $_POST['role'] ?? 'staff';
    $old['page_access'] = pageAccessFromPost($_POST);
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($old['username'] === '') {
        $errors[] = 'Username is required.';
    } elseif (findUserByUsername($users, $old['username'])) {
        $errors[] = 'That username is already taken.';
    }
    if (!array_key_exists($old['role'], roleOptions())) {
        $errors[] = 'Invalid role.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $users[] = [
            'id' => nextUserId($users),
            'username' => $old['username'],
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $old['role'],
            'permissions' => [],
            'page_access' => $old['role'] === 'admin' ? [] : $old['page_access'],
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
        ];
        saveUsers($users);
        flash("User \"{$old['username']}\" created.");
        header('Location: users.php');
        exit;
    }
}

$pageTitle = 'Add User';
$wideLayout = true;
require __DIR__ . '/includes/layout_top.php';
?>

<div class="card user-card">
    <div class="user-hero">
        <div>
            <h2>Add user</h2>
            <p>Create a login, then tick the pages this person may use.</p>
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
        <div class="user-meta">
            <div>
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= e($old['username']) ?>" required autofocus>
            </div>
            <div>
                <label for="role">Role</label>
                <select id="role" name="role">
                    <?php foreach (roleOptions() as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $value === $old['role'] ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <?php renderPageAccessGrid($old['page_access']); ?>

        <div class="user-meta">
            <div>
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required minlength="6">
            </div>
            <div>
                <label for="confirm_password">Confirm password</label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
            </div>
        </div>

        <div style="margin-top:20px; display:flex; gap:8px;">
            <button class="btn btn-primary" type="submit">Create User</button>
            <a class="btn btn-outline" href="users.php">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
