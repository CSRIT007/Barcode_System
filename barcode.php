<?php
require __DIR__ . '/lib/barcode_lib.php';

$text = $_GET['text'] ?? '';
$scale = isset($_GET['scale']) ? (float) $_GET['scale'] : 1.0;

renderCode39Barcode($text, $scale);
