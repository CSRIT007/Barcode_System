<?php
// Router for `php -S` (used only to theme the standalone practice scripts).
// Pages that already have their own layout (index.php, barcode.php,
// barcode_generator.php, everything under inventory/) pass straight through.

$root = __DIR__;
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$path = realpath($root . $uri);

$excluded = ['/index.php', '/barcode.php', '/barcode_generator.php', '/router.php'];

if (
    $path
    && is_file($path)
    && strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'php'
    && dirname($path) === $root
    && !in_array($uri, $excluded, true)
) {
    $pageTitle = basename($path);

    ob_start();
    include $path;
    $output = ob_get_clean();

    include $root . '/lib/script_layout_top.php';
    echo $output;
    include $root . '/lib/script_layout_bottom.php';
    return true;
}

return false;
