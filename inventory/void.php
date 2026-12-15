<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('sale', 'delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: sales.php');
    exit;
}
$error = voidSale((int) ($_POST['id'] ?? 0));
if ($error === '') {
    flash('Sale voided. Remaining stock was put back.');
} else {
    flash($error, 'error');
}
header('Location: sales.php');
exit;
