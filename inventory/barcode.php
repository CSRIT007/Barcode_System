<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/../lib/barcode_lib.php';
requireLoginOrFail();

$code = $_GET['code'] ?? '';
$scale = isset($_GET['scale']) ? (float) $_GET['scale'] : 1.0;
$barHeight = isset($_GET['bar']) ? (int) $_GET['bar'] : 0;
$withLabel = ($_GET['label'] ?? '1') !== '0';

renderBarcode($code, $scale, $barHeight, $withLabel);
