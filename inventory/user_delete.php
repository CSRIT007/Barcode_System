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
} elseif ($id === currentUserId()) {
    flash('You cannot delete your own account while logged in.', 'error');
} elseif ($user['role'] === 'admin' && countActiveAdmins($users) <= 1) {
    flash('You cannot delete the last remaining admin.', 'error');
} else {
    $index = findUserIndexById($users, $id);
    array_splice($users, $index, 1);
    saveUsers($users);
    flash("User \"{$user['username']}\" deleted.");
}

header('Location: users.php');
exit;
