<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('products', 'delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$products = loadProducts();
$id = (int) ($_POST['id'] ?? 0);
$product = findProductById($products, $id);

if ($product !== null && deleteProduct($products, $id)) {
    flash("Product \"{$product['name']}\" deleted.");
} else {
    flash('Product not found.', 'error');
}

header('Location: index.php');
exit;
