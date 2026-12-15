<?php
$query = $_GET;
$query['tab'] = 'scan';
header('Location: stocktake.php?' . http_build_query($query));
exit;
