<?php
$query = $_GET;
$query['tab'] = 'suppliers';
header('Location: warehouses.php?' . http_build_query($query));
exit;
