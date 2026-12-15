<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requireLogin();

// Step 2: the confirmation form below submits here to actually log out.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_logout'])) {
    logoutUser();
    session_start();
    flash('You have been logged out.');
    header('Location: login.php');
    exit;
}

// Step 1: show the confirmation screen.
$pageTitle = 'Log Out';
require __DIR__ . '/includes/layout_top.php';
?>

<div class="card" style="max-width:420px; margin-left:4cm;">
    <h2 style="margin-top:0;">Log Out</h2>
    <p>Are you sure you want to log out, <strong><?= e(currentUser()) ?></strong>?</p>
    <form method="post" style="display:flex; gap:8px;">
        <button class="btn btn-danger" type="submit" name="confirm_logout" value="1">Yes, Log Out</button>
        <a class="btn btn-outline" href="index.php">Cancel</a>
    </form>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
