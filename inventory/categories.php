<?php
$query = $_GET;
$query['tab'] = 'categories';
header('Location: add.php?' . http_build_query($query));
exit;
