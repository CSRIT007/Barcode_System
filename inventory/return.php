<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_GET['tab'] = 'return';
    require __DIR__ . '/sale.php';
    exit;
}
$query = $_GET;
$query['tab'] = 'return';
header('Location: sale.php?' . http_build_query($query));
exit;
