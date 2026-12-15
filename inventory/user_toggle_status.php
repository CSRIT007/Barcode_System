<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: users.php');
    exit;
}

$users = loadUsers();
$id = (int) ($_POST['id'] ?? 0);
$user = findUserById($users, $id);

if ($user === null) {
    flash('User not found.', 'error');
    header('Location: users.php');
    exit;
}

$newStatus = userStatus($user) === 'active' ? 'disabled' : 'active';

if ($newStatus === 'disabled') {
    if ($id === currentUserId()) {
        flash('You cannot disable your own account.', 'error');
        header('Location: users.php');
        exit;
    }
    if ($user['role'] === 'admin' && countActiveAdmins($users) <= 1) {
        flash('You cannot disable the last active admin.', 'error');
        header('Location: users.php');
        exit;
    }
}

$index = findUserIndexById($users, $id);
$users[$index]['status'] = $newStatus;
saveUsers($users);

$verb = $newStatus === 'active' ? 'enabled' : 'disabled';
flash("User \"{$user['username']}\" {$verb}.");
header('Location: users.php');
exit;
