<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requireLogin();

$users = loadUsers();
$id = (int) currentUserId();
$index = findUserIndexById($users, $id);
$forced = usingDefaultPassword();
$errors = [];

if ($index === null) {
    flash('Your account was not found.', 'error');
    header('Location: logout.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = (string) ($_POST['current_password'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    $hash = (string) ($users[$index]['password_hash'] ?? '');

    if ($current === '' || !password_verify($current, $hash)) {
        $errors[] = 'Current password is not correct.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $errors[] = 'New passwords do not match.';
    } elseif (strcasecmp($password, 'admin123') === 0) {
        $errors[] = 'Choose a password that is not the old default.';
    } elseif (password_verify($password, $hash)) {
        $errors[] = 'Choose a password that is different from the current one.';
    }

    if (!$errors) {
        $users[$index]['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        saveUsers($users);
        $note = dataDir() . '/FIRST_ADMIN.txt';
        if (is_file($note)) {
            @unlink($note);
        }
        flash('Password updated.');
        header('Location: index.php');
        exit;
    }
}

$pageTitle = 'Change password';
require __DIR__ . '/includes/layout_top.php';
?>

<div class="card user-card" style="max-width:520px;">
    <div class="user-hero">
        <div>
            <h2>Change password</h2>
            <p><?= $forced ? 'The default password must be changed before you can use the shop.' : 'Set a new password for your login.' ?></p>
        </div>
        <?php if (!$forced): ?>
        <a class="btn btn-outline" href="index.php">Back</a>
        <?php endif; ?>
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

    <form class="stack" method="post" autocomplete="off">
        <?= csrfField() ?>
        <div class="user-meta">
            <div>
                <label for="current_password">Current password</label>
                <input type="password" id="current_password" name="current_password" required autofocus>
            </div>
        </div>
        <div class="user-meta">
            <div>
                <label for="password">New password</label>
                <input type="password" id="password" name="password" required minlength="8">
            </div>
            <div>
                <label for="confirm_password">Confirm new password</label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
            </div>
        </div>
        <div style="margin-top:20px; display:flex; gap:8px;">
            <button class="btn btn-primary" type="submit">Save password</button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
