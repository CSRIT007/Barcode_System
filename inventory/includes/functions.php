<?php
date_default_timezone_set('Asia/Phnom_Penh');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/db_repository.php';

function localDataDir(): string
{
    return __DIR__ . '/../data';
}

function loadMachine(): array
{
    $defaults = ['counter_name' => 'Counter 1', 'shared_data_dir' => ''];
    $file = localDataDir() . '/machine.json';
    if (!file_exists($file)) {
        return $defaults;
    }
    $data = json_decode((string) file_get_contents($file), true);
    return is_array($data) ? array_merge($defaults, $data) : $defaults;
}

function saveMachine(array $machine): void
{
    $dir = localDataDir();
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $name = trim((string) ($machine['counter_name'] ?? ''));
    $payload = [
        'counter_name' => $name !== '' ? $name : 'Counter 1',
        'shared_data_dir' => trim((string) ($machine['shared_data_dir'] ?? '')),
    ];
    file_put_contents($dir . '/machine.json', json_encode($payload, JSON_PRETTY_PRINT));
}

function counterName(): string
{
    $name = trim((string) (loadMachine()['counter_name'] ?? ''));
    return $name !== '' ? $name : 'Counter 1';
}

function dataDir(): string
{
    static $resolved = null;
    if ($resolved !== null) {
        return $resolved;
    }
    $shared = rtrim(trim((string) (loadMachine()['shared_data_dir'] ?? '')), "\\/");
    if ($shared !== '' && is_dir($shared) && is_writable($shared)) {
        $resolved = $shared;
        return $resolved;
    }
    $resolved = localDataDir();
    return $resolved;
}

function sharedDataWarning(): string
{
    $shared = rtrim(trim((string) (loadMachine()['shared_data_dir'] ?? '')), "\\/");
    if ($shared === '') {
        return '';
    }
    if (!is_dir($shared)) {
        return 'The shared folder was not found. This counter is using its own data until that folder is available.';
    }
    if (!is_writable($shared)) {
        return 'The shared folder cannot be written. This counter is using its own data.';
    }
    return '';
}

function copyLocalDataToShared(string $shared): array
{
    $shared = rtrim(trim($shared), "\\/");
    if ($shared === '' || !is_dir($shared) || !is_writable($shared)) {
        return ['ok' => false, 'message' => 'Choose a folder that exists and can be written.'];
    }
    $local = localDataDir();
    $localReal = realpath($local);
    $sharedReal = realpath($shared);
    if ($localReal !== false && $sharedReal !== false && strcasecmp($localReal, $sharedReal) === 0) {
        return ['ok' => false, 'message' => 'That folder is already this computer\'s own data folder. Pick a shared folder both counters can open.'];
    }
    if (is_file($shared . '/products.json')) {
        return ['ok' => true, 'message' => 'This counter now uses the shop data already in that folder.'];
    }
    foreach (glob($local . '/*.json') ?: [] as $file) {
        if (strcasecmp(basename($file), 'machine.json') === 0) {
            continue;
        }
        if (!copy($file, $shared . '/' . basename($file))) {
            return ['ok' => false, 'message' => 'Could not copy ' . basename($file) . '.'];
        }
    }
    return ['ok' => true, 'message' => 'Copied this computer\'s shop data into the shared folder.'];
}

define('DATA_FILE', dataDir() . '/products.json');
define('MOVEMENTS_FILE', dataDir() . '/stock_movements.json');

function loadProducts(): array
{
    if (dbReady()) {
        return dbLoadProducts();
    }
    if (!file_exists(DATA_FILE)) {
        return [];
    }
    $data = json_decode(file_get_contents(DATA_FILE), true);
    return is_array($data) ? $data : [];
}

const DEFAULT_REORDER_LEVEL = 5;

function unitOptions(): array
{
    return ['pcs', 'box', 'pack', 'dozen', 'kg', 'g', 'ltr', 'ml'];
}

function productReorderLevel(array $product): int
{
    return isset($product['reorder_level']) ? (int) $product['reorder_level'] : DEFAULT_REORDER_LEVEL;
}

function productCost(array $product): float
{
    return isset($product['cost']) ? (float) $product['cost'] : 0.0;
}

function exportUserOptions(): array
{
    if (!function_exists('loadUsers')) {
        return ['System User'];
    }
    $names = [];
    foreach (loadUsers() as $user) {
        $status = function_exists('userStatus') ? userStatus($user) : ($user['status'] ?? 'active');
        if ($status !== 'active') {
            continue;
        }
        $names[] = $user['username'];
    }
    $current = function_exists('currentUser') ? currentUser() : null;
    if ($current && in_array($current, $names, true)) {
        $names = array_values(array_unique(array_merge([$current], $names)));
    }
    return $names ?: ['System User'];
}

function resolveExportedBy(?string $requested): string
{
    $options = exportUserOptions();
    $requested = trim((string) $requested);
    if ($requested !== '' && in_array($requested, $options, true)) {
        return $requested;
    }
    return $options[0];
}

function saveJsonFile(string $file, $data, bool $reindex = true): void
{
    if (function_exists('dbReady') && dbReady() && is_array($data) && function_exists('jsonListSaveDb')) {
        $key = function_exists('jsonListDbKey') ? jsonListDbKey($file) : strtolower(pathinfo($file, PATHINFO_FILENAME));
        $known = [
            'warehouses', 'customers', 'returns', 'suppliers', 'expenses', 'activity',
            'orders', 'purchases', 'serials', 'shifts', 'stocktakes',
        ];
        if (in_array($key, $known, true)) {
            jsonListSaveDb($key, $reindex ? array_values($data) : $data);
            return;
        }
    }
    $dir = dirname($file);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $payload = json_encode($reindex && is_array($data) ? array_values($data) : $data, JSON_PRETTY_PRINT);
    $fp = fopen($file, 'c+');
    if ($fp === false) {
        file_put_contents($file, $payload);
        return;
    }
    flock($fp, LOCK_EX);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, $payload === false ? '[]' : $payload);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

function withDataLock(callable $callback)
{
    static $depth = 0;
    if ($depth > 0) {
        return $callback();
    }
    $depth++;
    try {
        if (function_exists('dbReady') && dbReady()) {
            $got = db()->query("SELECT GET_LOCK('smile_barcode_data', 15)")->fetchColumn();
            if ((int) $got !== 1) {
                throw new RuntimeException('Shop is busy. Try the sale again.');
            }
            try {
                return $callback();
            } finally {
                db()->query("SELECT RELEASE_LOCK('smile_barcode_data')");
            }
        }
        $dir = dataDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $fp = fopen($dir . '/.lock', 'c');
        if ($fp === false) {
            return $callback();
        }
        flock($fp, LOCK_EX);
        try {
            return $callback();
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    } finally {
        $depth--;
    }
}

function saveProducts(array $products): void
{
    if (dbReady()) {
        dbSaveProducts($products);
        return;
    }
    saveJsonFile(DATA_FILE, $products);
}

function nextProductId(array $products): int
{
    $ids = array_column($products, 'id');
    return $ids ? max($ids) + 1 : 1;
}

function makeProductCode(int $id): string
{
    return 'PRD' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
}

function findProductIndex(array $products, int $id)
{
    foreach ($products as $index => $product) {
        if ($product['id'] === $id) {
            return $index;
        }
    }
    return null;
}

function findProductById(array $products, int $id): ?array
{
    $index = findProductIndex($products, $id);
    return $index === null ? null : $products[$index];
}

function findProductByCode(array $products, string $code): ?array
{
    $code = trim($code);
    $matches = array_values(array_filter($products, function ($product) use ($code) {
        if (strcasecmp((string) $product['code'], $code) === 0) {
            return true;
        }
        return strcasecmp(trim((string) ($product['retail_barcode'] ?? '')), $code) === 0;
    }));
    return $matches[0] ?? null;
}

function productBarcodeValue(array $product): string
{
    $retail = trim((string) ($product['retail_barcode'] ?? ''));
    return $retail !== '' ? $retail : (string) $product['code'];
}

function productWarehouseQty(array $product, string $warehouse): int
{
    $warehouse = trim($warehouse) !== '' ? trim($warehouse) : 'Main';
    if (isset($product['stock']) && is_array($product['stock'])) {
        return (int) ($product['stock'][$warehouse] ?? 0);
    }
    $home = trim((string) ($product['warehouse'] ?? 'Main'));
    if ($home === '') {
        $home = 'Main';
    }
    return $home === $warehouse ? (int) $product['quantity'] : 0;
}

function addProduct(array &$products, array $fields): array
{
    $id = nextProductId($products);
    $product = [
        'id' => $id,
        'code' => makeProductCode($id),
        'name' => $fields['name'],
        'category' => $fields['category'],
        'model' => $fields['model'],
        'unit' => $fields['unit'] !== '' ? $fields['unit'] : 'pcs',
        'cost' => (float) ($fields['cost'] ?? 0),
        'price' => (float) $fields['price'],
        'quantity' => (int) $fields['quantity'],
        'reorder_level' => (int) $fields['reorder_level'],
        'supplier' => $fields['supplier'],
        'description' => $fields['description'],
        'retail_barcode' => trim((string) ($fields['retail_barcode'] ?? '')),
        'expiry_date' => trim((string) ($fields['expiry_date'] ?? '')),
        'warehouse' => trim((string) ($fields['warehouse'] ?? '')) !== '' ? trim((string) $fields['warehouse']) : 'Main',
        'pieces_per_box' => (int) ($fields['pieces_per_box'] ?? 0) > 1 ? (int) $fields['pieces_per_box'] : 0,
        'box_price' => round(max(0, (float) ($fields['box_price'] ?? 0)), 2),
        'track_serial' => !empty($fields['track_serial']),
        'created_at' => date('Y-m-d H:i:s'),
    ];
    $product['stock'] = [$product['warehouse'] => (int) $product['quantity']];
    $products[] = $product;
    saveProducts($products);

    if ($product['quantity'] > 0) {
        $movements = loadMovements();
        logMovement($movements, [
            'product_id' => $id,
            'product_code' => $product['code'],
            'product_name' => $product['name'],
            'type' => 'initial',
            'change' => $product['quantity'],
            'quantity_after' => $product['quantity'],
            'note' => 'Initial stock on product creation',
        ]);
    }

    return $product;
}

// Editable product info only — quantity changes must go through adjustStock() so every change is logged.
function updateProduct(array &$products, int $id, array $fields): bool
{
    $index = findProductIndex($products, $id);
    if ($index === null) {
        return false;
    }
    $oldPrice = (float) $products[$index]['price'];
    $oldCost = (float) ($products[$index]['cost'] ?? 0);
    $products[$index]['name'] = $fields['name'];
    $products[$index]['category'] = $fields['category'];
    $products[$index]['model'] = $fields['model'];
    $products[$index]['unit'] = $fields['unit'] !== '' ? $fields['unit'] : 'pcs';
    $products[$index]['cost'] = (float) ($fields['cost'] ?? 0);
    $products[$index]['price'] = (float) $fields['price'];
    $products[$index]['reorder_level'] = (int) $fields['reorder_level'];
    $products[$index]['supplier'] = $fields['supplier'];
    $products[$index]['description'] = $fields['description'];
    $products[$index]['retail_barcode'] = trim((string) ($fields['retail_barcode'] ?? ''));
    $products[$index]['expiry_date'] = trim((string) ($fields['expiry_date'] ?? ''));
    $warehouse = trim((string) ($fields['warehouse'] ?? ''));
    if ($warehouse !== '') {
        $products[$index]['warehouse'] = $warehouse;
    }
    $products[$index]['pieces_per_box'] = (int) ($fields['pieces_per_box'] ?? 0) > 1 ? (int) $fields['pieces_per_box'] : 0;
    $products[$index]['box_price'] = round(max(0, (float) ($fields['box_price'] ?? 0)), 2);
    $products[$index]['track_serial'] = !empty($fields['track_serial']);
    saveProducts($products);
    if (function_exists('logActivity')) {
        $name = (string) $products[$index]['name'];
        if (round($oldPrice, 2) !== round((float) $fields['price'], 2)) {
            logActivity('price', $name . ' sale price $' . number_format($oldPrice, 2) . ' to $' . number_format((float) $fields['price'], 2));
        }
        if (round($oldCost, 2) !== round((float) ($fields['cost'] ?? 0), 2)) {
            logActivity('price', $name . ' purchase price $' . number_format($oldCost, 2) . ' to $' . number_format((float) ($fields['cost'] ?? 0), 2));
        }
    }
    return true;
}

function deleteProduct(array &$products, int $id): bool
{
    $index = findProductIndex($products, $id);
    if ($index === null) {
        return false;
    }
    array_splice($products, $index, 1);
    saveProducts($products);
    return true;
}

function searchProducts(array $products, string $term): array
{
    $term = trim($term);
    if ($term === '') {
        return $products;
    }
    return array_values(array_filter($products, function ($product) use ($term) {
        $blob = implode(' ', [
            (string) ($product['name'] ?? ''),
            (string) ($product['category'] ?? ''),
            (string) ($product['code'] ?? ''),
            (string) ($product['retail_barcode'] ?? ''),
            (string) ($product['model'] ?? ''),
            (string) ($product['supplier'] ?? ''),
            productBarcodeValue($product),
        ]);
        return stripos($blob, $term) !== false;
    }));
}

function globalSearch(string $term, int $limit = 12): array
{
    $term = trim($term);
    $out = ['products' => [], 'sales' => [], 'customers' => []];
    if ($term === '') {
        return $out;
    }
    $limit = max(1, $limit);

    if (!function_exists('canViewPage') || canViewPage('products')) {
        foreach (searchProducts(loadProducts(), $term) as $product) {
            $out['products'][] = $product;
            if (count($out['products']) >= $limit) {
                break;
            }
        }
    }

    if (!function_exists('canViewPage') || canViewPage('sale')) {
        $sales = loadSales();
        usort($sales, function ($a, $b) {
            return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
        });
        foreach ($sales as $sale) {
            $hit = stripos((string) ($sale['invoice_no'] ?? ''), $term) !== false
                || stripos((string) ($sale['user'] ?? ''), $term) !== false
                || stripos((string) ($sale['customer_name'] ?? ''), $term) !== false;
            if (!$hit) {
                foreach ($sale['items'] ?? [] as $item) {
                    if (stripos((string) ($item['name'] ?? ''), $term) !== false
                        || stripos((string) ($item['code'] ?? ''), $term) !== false) {
                        $hit = true;
                        break;
                    }
                }
            }
            if ($hit) {
                $out['sales'][] = $sale;
            }
            if (count($out['sales']) >= $limit) {
                break;
            }
        }
    }

    if (!function_exists('canViewPage') || canViewPage('customers')) {
        $needle = strtolower($term);
        foreach (loadCustomers() as $customer) {
            $hay = strtolower(implode(' ', [
                (string) ($customer['name'] ?? ''),
                (string) ($customer['phone'] ?? ''),
                (string) ($customer['address'] ?? ''),
                (string) ($customer['id'] ?? ''),
                function_exists('customerCode') ? customerCode((int) ($customer['id'] ?? 0)) : '',
            ]));
            if (strpos($hay, $needle) !== false) {
                $out['customers'][] = $customer;
            }
            if (count($out['customers']) >= $limit) {
                break;
            }
        }
    }

    return $out;
}

function filterByCategory(array $products, string $category): array
{
    if ($category === '') {
        return $products;
    }
    return array_values(array_filter($products, function ($product) use ($category) {
        return $product['category'] === $category;
    }));
}

function sortProducts(array $products, string $field, string $dir): array
{
    $allowed = ['name', 'category', 'price', 'quantity', 'code'];
    if (!in_array($field, $allowed, true)) {
        $field = 'name';
    }
    usort($products, function ($a, $b) use ($field) {
        return $a[$field] <=> $b[$field];
    });
    if ($dir === 'desc') {
        $products = array_reverse($products);
    }
    return $products;
}

function getCategories(array $products): array
{
    $categories = array_unique(array_column($products, 'category'));
    sort($categories);
    return array_values($categories);
}

function getSuppliers(array $products): array
{
    $suppliers = array_unique(array_filter(array_column($products, 'supplier')));
    sort($suppliers);
    return array_values($suppliers);
}

function totalInventoryValue(array $products): float
{
    return array_sum(array_map(function ($p) {
        return $p['price'] * $p['quantity'];
    }, $products));
}

function lowStockProducts(array $products): array
{
    return array_values(array_filter($products, function ($p) {
        return $p['quantity'] <= productReorderLevel($p);
    }));
}

function loadMovements(): array
{
    if (dbReady()) {
        return dbLoadMovements();
    }
    if (!file_exists(MOVEMENTS_FILE)) {
        return [];
    }
    $data = json_decode(file_get_contents(MOVEMENTS_FILE), true);
    return is_array($data) ? $data : [];
}

function saveMovements(array $movements): void
{
    if (dbReady()) {
        dbSaveMovements($movements);
        return;
    }
    saveJsonFile(MOVEMENTS_FILE, $movements);
}

function nextMovementId(array $movements): int
{
    $ids = array_column($movements, 'id');
    return $ids ? max($ids) + 1 : 1;
}

function movementTypeLabel(string $type): string
{
    $labels = [
        'initial' => 'Initial Stock',
        'in' => 'Stock In',
        'out' => 'Stock Out',
        'damaged' => 'Damaged / Lost',
        'correction' => 'Correction',
        'sale' => 'Sale',
        'return' => 'Return',
        'receive' => 'Receive Goods',
        'void' => 'Void Sale',
        'stocktake' => 'Stock Count',
    ];
    return $labels[$type] ?? ucfirst($type);
}

function logMovement(array &$movements, array $fields, bool $persist = true): array
{
    $movement = [
        'id' => nextMovementId($movements),
        'product_id' => (int) $fields['product_id'],
        'product_code' => $fields['product_code'],
        'product_name' => $fields['product_name'],
        'type' => $fields['type'],
        'change' => (int) $fields['change'],
        'quantity_after' => (int) $fields['quantity_after'],
        'note' => $fields['note'] ?? '',
        'user' => function_exists('currentUser') ? (currentUser() ?? 'System') : 'System',
        'created_at' => date('Y-m-d H:i:s'),
        'warehouse' => (string) ($fields['warehouse'] ?? ''),
    ];
    $movements[] = $movement;
    if ($persist) {
        saveMovements($movements);
    }
    return $movement;
}

function movementsForProduct(array $movements, int $productId): array
{
    $filtered = array_values(array_filter($movements, function ($m) use ($productId) {
        return $m['product_id'] === $productId;
    }));
    usort($filtered, function ($a, $b) {
        return strcmp($b['created_at'], $a['created_at']) ?: ($b['id'] <=> $a['id']);
    });
    return $filtered;
}

// Shared by the Reports page and its Excel export, so what you see filtered
// on screen is exactly what gets exported.
function filterMovements(array $movements, array $products, string $dateFrom, string $dateTo, string $type, string $category): array
{
    $productCategoryMap = [];
    foreach ($products as $p) {
        $productCategoryMap[$p['id']] = $p['category'];
    }

    $filtered = $movements;
    if ($dateFrom !== '') {
        $filtered = array_values(array_filter($filtered, function ($m) use ($dateFrom) {
            return substr($m['created_at'], 0, 10) >= $dateFrom;
        }));
    }
    if ($dateTo !== '') {
        $filtered = array_values(array_filter($filtered, function ($m) use ($dateTo) {
            return substr($m['created_at'], 0, 10) <= $dateTo;
        }));
    }
    if ($type !== '') {
        $filtered = array_values(array_filter($filtered, function ($m) use ($type) {
            return $m['type'] === $type;
        }));
    }
    if ($category !== '') {
        $filtered = array_values(array_filter($filtered, function ($m) use ($productCategoryMap, $category) {
            return ($productCategoryMap[$m['product_id']] ?? null) === $category;
        }));
    }

    usort($filtered, function ($a, $b) {
        return strcmp($b['created_at'], $a['created_at']) ?: ($b['id'] <=> $a['id']);
    });
    return $filtered;
}

// Applies a quantity change to a product and records it in the movement log in one step.
// Returns the updated product, or null if the product doesn't exist or the change would go negative.
function adjustStock(array &$products, array &$movements, int $productId, int $change, string $type, string $note = '', ?string $warehouse = null, bool $persist = true): ?array
{
    $index = findProductIndex($products, $productId);
    if ($index === null) {
        return null;
    }
    if (!isset($products[$index]['stock']) || !is_array($products[$index]['stock'])) {
        $home = trim((string) ($products[$index]['warehouse'] ?? ''));
        $products[$index]['stock'] = [($home !== '' ? $home : 'Main') => (int) $products[$index]['quantity']];
    }
    if ($warehouse === null || trim($warehouse) === '') {
        $warehouse = trim((string) ($products[$index]['warehouse'] ?? ''));
        if ($warehouse === '') {
            $warehouse = (string) (array_key_first($products[$index]['stock']) ?: 'Main');
        }
    }
    $current = (int) ($products[$index]['stock'][$warehouse] ?? 0);
    $next = $current + $change;
    if ($next < 0) {
        return null;
    }

    if ($persist && function_exists('dbReady') && dbReady() && function_exists('dbAdjustStockDelta')) {
        $applied = dbAdjustStockDelta($productId, $change, $warehouse);
        if ($applied === null) {
            return null;
        }
        $products[$index]['stock'][$warehouse] = $applied['warehouse_qty'];
        $products[$index]['warehouse'] = $products[$index]['warehouse'] ?? $warehouse;
        $products[$index]['quantity'] = $applied['total'];
        logMovement($movements, [
            'product_id' => $productId,
            'product_code' => $products[$index]['code'],
            'product_name' => $products[$index]['name'],
            'type' => $type,
            'change' => $change,
            'quantity_after' => (int) $products[$index]['quantity'],
            'note' => trim($note . ' [' . $warehouse . ']'),
            'warehouse' => $warehouse,
        ], false);
        if (function_exists('dbInsertMovement')) {
            dbInsertMovement($movements[array_key_last($movements)]);
        }
        if (function_exists('logActivity')) {
            $sign = $change > 0 ? '+' : '';
            logActivity('stock', $products[$index]['name'] . ' ' . $sign . $change . ' ' . $type . ' in ' . $warehouse . ($note !== '' ? ' (' . $note . ')' : ''));
        }
        return $products[$index];
    }

    $products[$index]['stock'][$warehouse] = $next;
    $products[$index]['warehouse'] = $products[$index]['warehouse'] ?? $warehouse;
    $products[$index]['quantity'] = array_sum($products[$index]['stock']);
    logMovement($movements, [
        'product_id' => $productId,
        'product_code' => $products[$index]['code'],
        'product_name' => $products[$index]['name'],
        'type' => $type,
        'change' => $change,
        'quantity_after' => (int) $products[$index]['quantity'],
        'note' => trim($note . ' [' . $warehouse . ']'),
        'warehouse' => $warehouse,
    ], $persist);
    if ($persist) {
        saveProducts($products);
        if (function_exists('logActivity')) {
            $sign = $change > 0 ? '+' : '';
            logActivity('stock', $products[$index]['name'] . ' ' . $sign . $change . ' ' . $type . ' in ' . $warehouse . ($note !== '' ? ' (' . $note . ')' : ''));
        }
    }

    return $products[$index];
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES);
}

function csrfToken(): string
{
    if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrfToken()) . '">';
}

function csrfValid(): bool
{
    $sent = (string) ($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $want = (string) ($_SESSION['_csrf'] ?? '');
    return $want !== '' && hash_equals($want, $sent);
}

function enforceCsrf(): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
        return;
    }
    if (csrfValid()) {
        return;
    }
    flash('This form expired. Please try again.', 'error');
    $page = basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php'));
    if ($page === '' || !preg_match('/^[a-zA-Z0-9._-]+\.php$/', $page)) {
        $page = 'index.php';
    }
    header('Location: ' . $page);
    exit;
}

function csrfFormScript(): string
{
    return '<script>(function(){var t=' . json_encode(csrfToken()) . ';document.querySelectorAll("form").forEach(function(f){var m=(f.getAttribute("method")||"get").toLowerCase();if(m!=="post")return;if(f.querySelector(\'input[name="_csrf"]\'))return;var i=document.createElement("input");i.type="hidden";i.name="_csrf";i.value=t;f.appendChild(i);});})();</script>';
}

define('SALES_FILE', dataDir() . '/sales.json');
define('SETTINGS_FILE', dataDir() . '/settings.json');

function loadSales(): array
{
    if (dbReady()) {
        return dbLoadSales();
    }
    if (!file_exists(SALES_FILE)) {
        return [];
    }
    $data = json_decode(file_get_contents(SALES_FILE), true);
    return is_array($data) ? $data : [];
}

function saveSales(array $sales): void
{
    if (dbReady()) {
        dbSaveSales($sales);
        return;
    }
    saveJsonFile(SALES_FILE, $sales);
}

function nextSaleId(array $sales): int
{
    $ids = array_column($sales, 'id');
    return $ids ? max($ids) + 1 : 1;
}

function makeInvoiceNo(int $id): string
{
    return 'INV' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
}

function findSaleById(array $sales, int $id): ?array
{
    foreach ($sales as $sale) {
        if ((int) $sale['id'] === $id) {
            return $sale;
        }
    }
    return null;
}

function loadSettings(): array
{
    $defaults = [
        'tax_rate' => 0,
        'company_name' => 'Smile Group Co., Ltd.',
        'department' => 'Inventory Warehouse',
    ];
    if (dbReady()) {
        return array_merge($defaults, dbLoadSettings());
    }
    if (!file_exists(SETTINGS_FILE)) {
        return $defaults;
    }
    $data = json_decode(file_get_contents(SETTINGS_FILE), true);
    return array_merge($defaults, is_array($data) ? $data : []);
}

function saveSettings(array $settings): void
{
    if (dbReady()) {
        dbSaveSettings($settings);
        return;
    }
    saveJsonFile(SETTINGS_FILE, $settings, false);
}

function defaultTaxRate(): float
{
    return (float) loadSettings()['tax_rate'];
}

function companyName(): string
{
    $name = trim((string) (loadSettings()['company_name'] ?? ''));
    return $name !== '' ? $name : 'Smile Group Co., Ltd.';
}

function departmentName(): string
{
    $name = trim((string) (loadSettings()['department'] ?? ''));
    return $name !== '' ? $name : 'Inventory Warehouse';
}

function rememberTaxRate(float $rate): void
{
    $settings = loadSettings();
    $settings['tax_rate'] = round($rate, 2);
    saveSettings($settings);
}

function moneyCents(float $amount): int
{
    return (int) round($amount * 100);
}

function paymentTypeOptions(): array
{
    return ['cash' => 'Cash', 'card' => 'Card', 'other' => 'Other'];
}

function paymentTypeLabel(string $type): string
{
    return paymentTypeOptions()[$type] ?? ucfirst($type);
}

function emptySaleCart(?float $taxRate = null): array
{
    return [
        'items' => [],
        'discount_type' => 'percent',
        'discount_value' => 0,
        'tax_rate' => $taxRate ?? defaultTaxRate(),
        'payment_type' => 'cash',
        'amount_paid' => '',
    ];
}

function getSaleCart(): array
{
    if (empty($_SESSION['sale_cart']) || !is_array($_SESSION['sale_cart'])) {
        $_SESSION['sale_cart'] = emptySaleCart();
    }
    if (!isset($_SESSION['sale_cart']['warehouse']) || $_SESSION['sale_cart']['warehouse'] === '') {
        $_SESSION['sale_cart']['warehouse'] = 'Main';
    }
    if (!isset($_SESSION['sale_cart']['customer_id'])) {
        $_SESSION['sale_cart']['customer_id'] = 0;
    }
    return $_SESSION['sale_cart'];
}

function saveSaleCart(array $cart): void
{
    $_SESSION['sale_cart'] = $cart;
}

function addProductToCart(array $cart, array $product, int $qty = 1, string $serial = ''): array
{
    $id = (int) $product['id'];
    if (!isset($cart['items'][$id])) {
        $cart['items'][$id] = [
            'product_id' => $id,
            'code' => $product['code'],
            'name' => $product['name'],
            'price' => (float) $product['price'],
            'cost' => productCost($product),
            'quantity' => 0,
            'discount_type' => 'percent',
            'discount_value' => 0,
            'sell_as' => 'piece',
            'pieces_per_box' => function_exists('piecesPerBox') ? piecesPerBox($product) : 0,
            'serials' => [],
        ];
    }
    if ($serial !== '') {
        $have = $cart['items'][$id]['serials'] ?? [];
        if (!in_array($serial, $have, true)) {
            $have[] = $serial;
        }
        $cart['items'][$id]['serials'] = $have;
        $cart['items'][$id]['quantity'] = count($have);
        $cart['items'][$id]['sell_as'] = 'piece';
        $cart['items'][$id]['price'] = (float) $product['price'];
        return $cart;
    }
    $cart['items'][$id]['quantity'] += $qty;
    return $cart;
}

function applyCartQuantities(array $cart, array $qtys): array
{
    foreach ($cart['items'] as $id => $item) {
        if (!empty($item['serials'])) {
            $cart['items'][$id]['quantity'] = count($item['serials']);
            continue;
        }
        if (!array_key_exists($id, $qtys)) {
            continue;
        }
        $raw = trim((string) $qtys[$id]);
        if ($raw === '' || !ctype_digit($raw)) {
            continue;
        }
        $qty = (int) $raw;
        if ($qty <= 0) {
            unset($cart['items'][$id]);
        } else {
            $cart['items'][$id]['quantity'] = $qty;
        }
    }
    return $cart;
}

function applyCartLineDiscounts(array $cart, array $types, array $values): array
{
    foreach ($cart['items'] as $id => $item) {
        $type = (($types[$id] ?? '') === 'amount') ? 'amount' : 'percent';
        $raw = $values[$id] ?? 0;
        $value = is_numeric($raw) ? (float) $raw : 0;
        $cart['items'][$id]['discount_type'] = $type;
        $cart['items'][$id]['discount_value'] = max(0, $value);
    }
    return $cart;
}

function lineDiscountAmount(array $item): float
{
    $gross = round((float) ($item['price'] ?? 0) * (int) ($item['quantity'] ?? 0), 2);
    $value = max(0, (float) ($item['discount_value'] ?? 0));
    if (($item['discount_type'] ?? 'percent') === 'amount') {
        return round(min($value, $gross), 2);
    }
    return round($gross * min($value, 100) / 100, 2);
}

function applyCartMeta(array $cart, array $input): array
{
    $discountType = ($input['discount_type'] ?? '') === 'amount' ? 'amount' : 'percent';
    $discountValue = is_numeric($input['discount_value'] ?? null) ? (float) $input['discount_value'] : 0;
    $taxRate = is_numeric($input['tax_rate'] ?? null) ? (float) $input['tax_rate'] : 0;
    $payment = (string) ($input['payment_type'] ?? 'cash');
    if (!isset(paymentTypeOptions()[$payment])) {
        $payment = 'cash';
    }
    $cart['discount_type'] = $discountType;
    $cart['discount_value'] = max(0, $discountValue);
    $cart['tax_rate'] = max(0, $taxRate);
    $cart['payment_type'] = $payment;
    $cart['amount_paid'] = trim((string) ($input['amount_paid'] ?? ''));
    $warehouse = trim((string) ($input['warehouse'] ?? ''));
    if ($warehouse !== '') {
        $cart['warehouse'] = $warehouse;
    }
    $cart['customer_id'] = (int) ($input['customer_id'] ?? 0);
    return $cart;
}

function saleTotals(array $cart): array
{
    $subtotal = 0.0;
    $itemDiscount = 0.0;
    foreach ($cart['items'] as $item) {
        $subtotal += round((float) $item['price'] * (int) $item['quantity'], 2);
        $itemDiscount += lineDiscountAmount($item);
    }
    $subtotal = round($subtotal, 2);
    $itemDiscount = round($itemDiscount, 2);
    $afterItems = round($subtotal - $itemDiscount, 2);
    $discountValue = (float) ($cart['discount_value'] ?? 0);
    if (($cart['discount_type'] ?? 'percent') === 'percent') {
        $receiptDiscount = round($afterItems * min($discountValue, 100) / 100, 2);
    } else {
        $receiptDiscount = round(min($discountValue, $afterItems), 2);
    }
    $discount = round($itemDiscount + $receiptDiscount, 2);
    $taxable = round($subtotal - $discount, 2);
    $taxRate = min(100, (float) ($cart['tax_rate'] ?? 0));
    $tax = round($taxable * $taxRate / 100, 2);
    return [
        'subtotal' => $subtotal,
        'item_discount' => $itemDiscount,
        'receipt_discount' => $receiptDiscount,
        'discount' => $discount,
        'taxable' => $taxable,
        'tax' => $tax,
        'total' => round($taxable + $tax, 2),
    ];
}

function validateSale(array $cart, array $products): array
{
    $errors = [];
    if (empty($cart['items'])) {
        $errors[] = 'Add at least one product before completing the sale.';
    }
    if (($cart['discount_type'] ?? '') === 'percent' && (float) $cart['discount_value'] > 100) {
        $errors[] = 'Discount percent cannot be more than 100.';
    }
    if ((float) ($cart['tax_rate'] ?? 0) > 100) {
        $errors[] = 'Tax rate cannot be more than 100.';
    }
    $totals = saleTotals($cart);
    $afterItems = round($totals['subtotal'] - $totals['item_discount'], 2);
    if (($cart['discount_type'] ?? '') === 'amount' && (float) $cart['discount_value'] > $afterItems) {
        $errors[] = 'Whole receipt discount cannot be more than the total after item discounts.';
    }
    foreach ($cart['items'] as $item) {
        $gross = round((float) $item['price'] * (int) $item['quantity'], 2);
        if (($item['discount_type'] ?? 'percent') === 'percent' && (float) ($item['discount_value'] ?? 0) > 100) {
            $errors[] = $item['name'] . ' discount percent cannot be more than 100.';
        }
        if (($item['discount_type'] ?? '') === 'amount' && (float) ($item['discount_value'] ?? 0) > $gross) {
            $errors[] = $item['name'] . ' discount cannot be more than its line total.';
        }
        $product = findProductById($products, (int) $item['product_id']);
        if ($product === null) {
            $errors[] = $item['name'] . ' is no longer in the catalog.';
            continue;
        }
        $warehouse = trim((string) ($cart['warehouse'] ?? 'Main'));
        $onHand = productWarehouseQty($product, $warehouse);
        $need = function_exists('cartItemPieces') ? cartItemPieces($item) : (int) $item['quantity'];
        if ($need > $onHand) {
            $errors[] = $product['name'] . ' has only ' . $onHand . ' in ' . $warehouse . '.';
        }
        if (function_exists('serialSaleError')) {
            $serialError = serialSaleError($item, $product, $warehouse);
            if ($serialError !== '') {
                $errors[] = $serialError;
            }
        }
    }
    if (($cart['payment_type'] ?? 'cash') === 'cash' && $cart['items']) {
        $paidRaw = trim((string) ($cart['amount_paid'] ?? ''));
        if ($paidRaw === '' || !is_numeric($paidRaw)) {
            $errors[] = 'Enter the cash amount received.';
        } elseif (moneyCents((float) $paidRaw) < moneyCents($totals['total'])) {
            $errors[] = 'Cash received is less than the total.';
        }
    }
    return $errors;
}

function completeSale(array &$products, array &$movements, array &$sales, array $cart): array
{
    static $inside = false;
    if (!$inside) {
        $inside = true;
        try {
            return withDataLock(function () use (&$products, &$movements, &$sales, $cart) {
                $products = loadProducts();
                $movements = loadMovements();
                $sales = loadSales();
                return completeSale($products, $movements, $sales, $cart);
            });
        } finally {
            $inside = false;
        }
    }
    $errors = validateSale($cart, $products);
    if ($errors) {
        throw new RuntimeException(implode(' ', $errors));
    }

    $totals = saleTotals($cart);
    $totalCents = moneyCents($totals['total']);
    $paidCents = ($cart['payment_type'] ?? 'cash') === 'cash'
        ? moneyCents((float) $cart['amount_paid'])
        : $totalCents;
    $paid = $paidCents / 100;
    $change = max(0, $paidCents - $totalCents) / 100;

    $useDb = function_exists('dbReady') && dbReady();
    $id = $useDb && function_exists('dbNextId') ? dbNextId('sales') : nextSaleId($sales);
    $invoice = makeInvoiceNo($id);
    $warehouse = (string) ($cart['warehouse'] ?? 'Main');
    $items = [];
    $pendingSerials = [];
    foreach ($cart['items'] as $item) {
        $lineTotal = round((float) $item['price'] * (int) $item['quantity'], 2);
        $product = findProductById($products, (int) $item['product_id']);
        $cost = array_key_exists('cost', $item) ? (float) $item['cost'] : productCost($product ?? []);
        $lineDiscount = lineDiscountAmount($item);
        $pieces = function_exists('cartItemPieces') ? cartItemPieces($item) : (int) $item['quantity'];
        $serials = array_values($item['serials'] ?? []);
        $items[] = [
            'product_id' => (int) $item['product_id'],
            'code' => $item['code'],
            'name' => $item['name'],
            'price' => round((float) $item['price'], 2),
            'cost' => round($cost, 2),
            'quantity' => (int) $item['quantity'],
            'pieces' => $pieces,
            'sell_as' => ($item['sell_as'] ?? 'piece') === 'box' ? 'box' : 'piece',
            'line_total' => $lineTotal,
            'discount_type' => ($item['discount_type'] ?? 'percent') === 'amount' ? 'amount' : 'percent',
            'discount_value' => round((float) ($item['discount_value'] ?? 0), 2),
            'discount_amount' => $lineDiscount,
            'serials' => $serials,
        ];
        if ($serials) {
            $pendingSerials = array_merge($pendingSerials, $serials);
        }
    }

    $sale = [
        'id' => $id,
        'invoice_no' => $invoice,
        'created_at' => date('Y-m-d H:i:s'),
        'user' => function_exists('currentUser') ? (currentUser() ?? 'System') : 'System',
        'items' => $items,
        'subtotal' => $totals['subtotal'],
        'discount_type' => $cart['discount_type'],
        'discount_value' => round((float) $cart['discount_value'], 2),
        'item_discount' => $totals['item_discount'],
        'receipt_discount' => $totals['receipt_discount'],
        'discount_amount' => $totals['discount'],
        'tax_rate' => round((float) $cart['tax_rate'], 2),
        'tax_amount' => $totals['tax'],
        'total' => $totals['total'],
        'payment_type' => $cart['payment_type'],
        'amount_paid' => $paid,
        'change_due' => $change,
        'warehouse' => $warehouse,
        'customer_id' => (int) ($cart['customer_id'] ?? 0),
        'customer_name' => function_exists('customerName') ? customerName((int) ($cart['customer_id'] ?? 0)) : '',
        'shift_id' => function_exists('openShiftId') ? openShiftId() : 0,
        'voided' => false,
        'counter' => function_exists('counterName') ? counterName() : '',
    ];
    $sale['profit'] = saleProfit($sale);

    $pdo = $useDb ? db() : null;
    if ($pdo) {
        $pdo->beginTransaction();
    }
    try {
        foreach ($items as $item) {
            $updated = adjustStock(
                $products,
                $movements,
                (int) $item['product_id'],
                -(int) $item['pieces'],
                'sale',
                'Sale ' . $invoice,
                $warehouse,
                $useDb
            );
            if ($updated === null) {
                throw new RuntimeException('Stock changed before checkout. The sale was not saved.');
            }
        }
        $sales[] = $sale;
        if ($useDb && function_exists('dbInsertSale')) {
            dbInsertSale($sale);
            $pdo->commit();
        } else {
            saveProducts($products);
            saveMovements($movements);
            saveSales($sales);
        }
    } catch (Throwable $e) {
        if ($pdo && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e instanceof RuntimeException ? $e : new RuntimeException('The sale was not saved.');
    }

    if ($pendingSerials && function_exists('markSerialsSold')) {
        markSerialsSold($pendingSerials, $id);
    }
    rememberTaxRate((float) $cart['tax_rate']);
    return $sale;
}

function salesOnDate(array $sales, string $date): array
{
    return array_values(array_filter($sales, function ($sale) use ($date) {
        return substr((string) ($sale['created_at'] ?? ''), 0, 10) === $date;
    }));
}

function saleProfit(array $sale): float
{
    if (isset($sale['profit'])) {
        return round((float) $sale['profit'], 2);
    }
    $cost = 0.0;
    foreach ($sale['items'] ?? [] as $item) {
        $cost += (float) ($item['cost'] ?? 0) * (int) ($item['pieces'] ?? $item['quantity'] ?? 0);
    }
    return round((float) ($sale['subtotal'] ?? 0) - $cost - (float) ($sale['discount_amount'] ?? 0), 2);
}

function summarizeSales(array $sales): array
{
    $total = 0.0;
    $profit = 0.0;
    foreach ($sales as $sale) {
        if (!empty($sale['voided'])) {
            continue;
        }
        $total += (float) ($sale['total'] ?? 0);
        $profit += saleProfit($sale);
    }
    return ['count' => count($sales), 'total' => round($total, 2), 'profit' => round($profit, 2)];
}

function salesLastDays(array $sales, int $days = 7): array
{
    $buckets = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime('-' . $i . ' days'));
        $buckets[$date] = ['date' => $date, 'count' => 0, 'total' => 0.0];
    }
    foreach ($sales as $sale) {
        $date = substr((string) ($sale['created_at'] ?? ''), 0, 10);
        if (!isset($buckets[$date])) {
            continue;
        }
        $buckets[$date]['count']++;
        $buckets[$date]['total'] = round($buckets[$date]['total'] + (float) $sale['total'], 2);
    }
    return array_values($buckets);
}

function salesBetween(array $sales, string $from, string $to): array
{
    $from = trim($from);
    $to = trim($to);
    if ($from === '' && $to === '') {
        return array_values($sales);
    }
    return array_values(array_filter($sales, function ($sale) use ($from, $to) {
        $date = substr((string) ($sale['created_at'] ?? ''), 0, 10);
        if ($from !== '' && $date < $from) {
            return false;
        }
        if ($to !== '' && $date > $to) {
            return false;
        }
        return true;
    }));
}

function saleLineDiscountShare(array $sale, array $item, float $line): float
{
    $items = $sale['items'] ?? [];
    $hasLineDiscount = false;
    foreach ($items as $row) {
        if (array_key_exists('discount_amount', $row)) {
            $hasLineDiscount = true;
            break;
        }
    }
    $saleDiscount = (float) ($sale['discount_amount'] ?? 0);
    $subtotal = (float) ($sale['subtotal'] ?? 0);
    if (!$hasLineDiscount) {
        return $subtotal > 0 ? ($line / $subtotal) * $saleDiscount : 0.0;
    }

    $itemDiscount = (float) ($item['discount_amount'] ?? 0);
    $itemSum = 0.0;
    $netBase = 0.0;
    foreach ($items as $row) {
        $qty = (int) ($row['quantity'] ?? 0);
        $rowLine = (float) ($row['line_total'] ?? ((float) ($row['price'] ?? 0) * $qty));
        $rowDiscount = (float) ($row['discount_amount'] ?? 0);
        $itemSum += $rowDiscount;
        $netBase += max(0, $rowLine - $rowDiscount);
    }
    $receiptOnly = max(0, $saleDiscount - $itemSum);
    $net = max(0, $line - $itemDiscount);
    $receiptShare = $netBase > 0 ? ($net / $netBase) * $receiptOnly : 0.0;
    return $itemDiscount + $receiptShare;
}

function profitAndLoss(array $sales, array $products, string $category = '', string $from = '', string $to = ''): array
{
    $categoryOf = [];
    foreach ($products as $product) {
        $categoryOf[(int) $product['id']] = (string) ($product['category'] ?? '');
    }

    $gross = 0.0;
    $discounts = 0.0;
    $tax = 0.0;
    $taxOnSales = 0.0;
    $taxRefunded = 0.0;
    $cogs = 0.0;
    $invoices = 0;
    $taxInvoices = 0;
    $missingCost = 0;
    $byProduct = [];
    $byCategory = [];

    foreach ($sales as $sale) {
        if (!empty($sale['voided'])) {
            continue;
        }
        $subtotal = (float) ($sale['subtotal'] ?? 0);
        $saleDiscount = (float) ($sale['discount_amount'] ?? 0);
        $saleTax = (float) ($sale['tax_amount'] ?? 0);
        $matched = false;

        foreach ($sale['items'] ?? [] as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $itemCategory = $categoryOf[$productId] ?? 'Uncategorized';
            if ($itemCategory === '') {
                $itemCategory = 'Uncategorized';
            }
            if ($category !== '' && strcasecmp($itemCategory, $category) !== 0) {
                continue;
            }
            $matched = true;
            if (!array_key_exists('cost', $item)) {
                $missingCost++;
            }
            $sellQty = (int) ($item['quantity'] ?? 0);
            $qty = (int) ($item['pieces'] ?? $sellQty);
            $line = (float) ($item['line_total'] ?? ((float) ($item['price'] ?? 0) * $sellQty));
            $cost = round((float) ($item['cost'] ?? 0) * $qty, 2);
            $discountShare = saleLineDiscountShare($sale, $item, $line);
            $taxShare = $subtotal > 0 ? ($line / $subtotal) * $saleTax : 0.0;
            $profit = $line - $discountShare - $cost;

            $gross += $line;
            $discounts += $discountShare;
            $tax += $taxShare;
            $taxOnSales += $taxShare;
            $cogs += $cost;

            $key = $productId > 0 ? (string) $productId : (string) ($item['code'] ?? $item['name'] ?? '');
            if (!isset($byProduct[$key])) {
                $byProduct[$key] = [
                    'code' => (string) ($item['code'] ?? ''),
                    'name' => (string) ($item['name'] ?? ''),
                    'category' => $itemCategory,
                    'quantity' => 0,
                    'sales' => 0.0,
                    'discount' => 0.0,
                    'cost' => 0.0,
                    'profit' => 0.0,
                ];
            }
            $byProduct[$key]['quantity'] += $qty;
            $byProduct[$key]['sales'] += $line;
            $byProduct[$key]['discount'] += $discountShare;
            $byProduct[$key]['cost'] += $cost;
            $byProduct[$key]['profit'] += $profit;

            if (!isset($byCategory[$itemCategory])) {
                $byCategory[$itemCategory] = [
                    'category' => $itemCategory,
                    'quantity' => 0,
                    'sales' => 0.0,
                    'discount' => 0.0,
                    'cost' => 0.0,
                    'profit' => 0.0,
                ];
            }
            $byCategory[$itemCategory]['quantity'] += $qty;
            $byCategory[$itemCategory]['sales'] += $line;
            $byCategory[$itemCategory]['discount'] += $discountShare;
            $byCategory[$itemCategory]['cost'] += $cost;
            $byCategory[$itemCategory]['profit'] += $profit;
        }

        if ($matched) {
            $invoices++;
            if ($saleTax > 0.004) {
                $taxInvoices++;
            }
        }
    }

    if (function_exists('loadReturns')) {
        foreach (loadReturns() as $return) {
            $returnDate = substr((string) ($return['created_at'] ?? ''), 0, 10);
            if ($from !== '' && $returnDate < $from) {
                continue;
            }
            if ($to !== '' && $returnDate > $to) {
                continue;
            }
            foreach ($return['items'] ?? [] as $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                $itemCategory = $categoryOf[$productId] ?? 'Uncategorized';
                if ($itemCategory === '') {
                    $itemCategory = 'Uncategorized';
                }
                if ($category !== '' && strcasecmp($itemCategory, $category) !== 0) {
                    continue;
                }
                $line = -1 * (float) ($item['gross'] ?? 0);
                $discountShare = -1 * (float) ($item['discount'] ?? 0);
                $cost = -1 * (float) ($item['cost'] ?? 0);
                $taxShare = -1 * (float) ($item['tax'] ?? 0);
                $profit = $line - $discountShare - $cost;
                $qty = -1 * (int) ($item['pieces'] ?? $item['quantity'] ?? 0);
                $gross += $line;
                $discounts += $discountShare;
                $tax += $taxShare;
                $taxRefunded += abs($taxShare);
                $cogs += $cost;
                $key = $productId > 0 ? (string) $productId : (string) ($item['code'] ?? '');
                if (!isset($byProduct[$key])) {
                    $byProduct[$key] = [
                        'code' => (string) ($item['code'] ?? ''),
                        'name' => (string) ($item['name'] ?? ''),
                        'category' => $itemCategory,
                        'quantity' => 0,
                        'sales' => 0.0,
                        'discount' => 0.0,
                        'cost' => 0.0,
                        'profit' => 0.0,
                    ];
                }
                $byProduct[$key]['quantity'] += $qty;
                $byProduct[$key]['sales'] += $line;
                $byProduct[$key]['discount'] += $discountShare;
                $byProduct[$key]['cost'] += $cost;
                $byProduct[$key]['profit'] += $profit;
                if (!isset($byCategory[$itemCategory])) {
                    $byCategory[$itemCategory] = [
                        'category' => $itemCategory,
                        'quantity' => 0,
                        'sales' => 0.0,
                        'discount' => 0.0,
                        'cost' => 0.0,
                        'profit' => 0.0,
                    ];
                }
                $byCategory[$itemCategory]['quantity'] += $qty;
                $byCategory[$itemCategory]['sales'] += $line;
                $byCategory[$itemCategory]['discount'] += $discountShare;
                $byCategory[$itemCategory]['cost'] += $cost;
                $byCategory[$itemCategory]['profit'] += $profit;
            }
        }
    }

    $roundRow = function (array $row): array {
        foreach (['sales', 'discount', 'cost', 'profit'] as $field) {
            $row[$field] = round($row[$field], 2);
        }
        return $row;
    };
    $productRows = array_map($roundRow, array_values($byProduct));
    $categoryRows = array_map($roundRow, array_values($byCategory));
    usort($productRows, function ($a, $b) {
        return $b['profit'] <=> $a['profit'];
    });
    usort($categoryRows, function ($a, $b) {
        return $b['profit'] <=> $a['profit'];
    });

    $expenseTotal = 0.0;
    $expenseLines = [];
    if ($category === '' && function_exists('loadExpenses')) {
        foreach (loadExpenses() as $expense) {
            $spent = substr((string) ($expense['spent_on'] ?? ''), 0, 10);
            if ($spent === '') {
                $spent = substr((string) ($expense['created_at'] ?? ''), 0, 10);
            }
            if ($from !== '' && $spent < $from) {
                continue;
            }
            if ($to !== '' && $spent > $to) {
                continue;
            }
            $expenseTotal += (float) ($expense['amount'] ?? 0);
            $expenseLines[] = $expense;
        }
    }
    $expenseTotal = round($expenseTotal, 2);

    $netSales = round($gross - $discounts, 2);
    $grossProfit = round($netSales - round($cogs, 2), 2);

    return [
        'invoices' => $invoices,
        'gross_sales' => round($gross, 2),
        'discounts' => round($discounts, 2),
        'net_sales' => $netSales,
        'cogs' => round($cogs, 2),
        'gross_profit' => $grossProfit,
        'expenses' => $expenseTotal,
        'expense_lines' => $expenseLines,
        'tax_collected' => round($tax, 2),
        'tax_on_sales' => round($taxOnSales, 2),
        'tax_refunded' => round($taxRefunded, 2),
        'tax_invoices' => $taxInvoices,
        'net_profit' => round($grossProfit - $expenseTotal, 2),
        'missing_cost' => $missingCost,
        'by_product' => $productRows,
        'by_category' => $categoryRows,
    ];
}

define('CATEGORIES_FILE', dataDir() . '/categories.json');

function loadCategoryRecords(): array
{
    if (dbReady()) {
        $records = dbLoadCategories();
        if ($records) {
            return $records;
        }
        $records = [];
        $next = 1;
        $now = date('Y-m-d H:i:s');
        $user = function_exists('currentUser') ? (currentUser() ?? 'System') : 'System';
        foreach (getCategories(loadProducts()) as $name) {
            if ($name === '') {
                continue;
            }
            $records[] = [
                'id' => $next++,
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
                'updated_by' => $user,
            ];
        }
        if ($records) {
            saveCategoryRecords($records);
        }
        return $records;
    }
    if (!file_exists(CATEGORIES_FILE)) {
        $records = [];
        $next = 1;
        $now = date('Y-m-d H:i:s');
        $user = function_exists('currentUser') ? (currentUser() ?? 'System') : 'System';
        foreach (getCategories(loadProducts()) as $name) {
            if ($name === '') {
                continue;
            }
            $records[] = [
                'id' => $next++,
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
                'updated_by' => $user,
            ];
        }
        saveCategoryRecords($records);
        return $records;
    }
    $data = json_decode(file_get_contents(CATEGORIES_FILE), true);
    return is_array($data) ? $data : [];
}

function saveCategoryRecords(array $records): void
{
    if (dbReady()) {
        dbSaveCategories(array_values($records));
        return;
    }
    $dir = dirname(CATEGORIES_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    file_put_contents(CATEGORIES_FILE, json_encode(array_values($records), JSON_PRETTY_PRINT));
}

function categoryNames(): array
{
    $names = array_column(loadCategoryRecords(), 'name');
    sort($names);
    return array_values($names);
}

function findCategoryById(array $records, int $id): ?array
{
    foreach ($records as $record) {
        if ((int) $record['id'] === $id) {
            return $record;
        }
    }
    return null;
}

function categoryNameTaken(array $records, string $name, ?int $exceptId = null): bool
{
    foreach ($records as $record) {
        if ($exceptId !== null && (int) $record['id'] === $exceptId) {
            continue;
        }
        if (strcasecmp($record['name'], $name) === 0) {
            return true;
        }
    }
    return false;
}

function addCategory(string $name): ?array
{
    $name = trim($name);
    if ($name === '') {
        return null;
    }
    $records = loadCategoryRecords();
    if (categoryNameTaken($records, $name)) {
        return null;
    }
    $ids = array_column($records, 'id');
    $now = date('Y-m-d H:i:s');
    $user = function_exists('currentUser') ? (currentUser() ?? 'System') : 'System';
    $record = [
        'id' => $ids ? max($ids) + 1 : 1,
        'name' => $name,
        'created_at' => $now,
        'updated_at' => $now,
        'updated_by' => $user,
    ];
    $records[] = $record;
    saveCategoryRecords($records);
    return $record;
}

function ensureCategory(string $name): void
{
    $name = trim($name);
    if ($name === '') {
        return;
    }
    $records = loadCategoryRecords();
    if (categoryNameTaken($records, $name)) {
        return;
    }
    $ids = array_column($records, 'id');
    $now = date('Y-m-d H:i:s');
    $user = function_exists('currentUser') ? (currentUser() ?? 'System') : 'System';
    $records[] = [
        'id' => $ids ? max($ids) + 1 : 1,
        'name' => $name,
        'created_at' => $now,
        'updated_at' => $now,
        'updated_by' => $user,
    ];
    saveCategoryRecords($records);
}

function renameCategory(int $id, string $newName): bool
{
    $newName = trim($newName);
    if ($newName === '') {
        return false;
    }
    $records = loadCategoryRecords();
    $current = findCategoryById($records, $id);
    if ($current === null || categoryNameTaken($records, $newName, $id)) {
        return false;
    }
    $oldName = $current['name'];
    $now = date('Y-m-d H:i:s');
    $user = function_exists('currentUser') ? (currentUser() ?? 'System') : 'System';
    foreach ($records as $index => $record) {
        if ((int) $record['id'] === $id) {
            $records[$index]['name'] = $newName;
            if (empty($records[$index]['created_at'])) {
                $records[$index]['created_at'] = $now;
            }
            $records[$index]['updated_at'] = $now;
            $records[$index]['updated_by'] = $user;
        }
    }
    saveCategoryRecords($records);
    if (strcasecmp($oldName, $newName) !== 0) {
        $products = loadProducts();
        foreach ($products as $index => $product) {
            if (strcasecmp($product['category'], $oldName) === 0) {
                $products[$index]['category'] = $newName;
            }
        }
        saveProducts($products);
    }
    return true;
}

function deleteCategory(int $id): bool
{
    $records = loadCategoryRecords();
    $current = findCategoryById($records, $id);
    if ($current === null) {
        return false;
    }
    foreach (loadProducts() as $product) {
        if (strcasecmp($product['category'], $current['name']) === 0) {
            return false;
        }
    }
    $records = array_values(array_filter($records, function ($record) use ($id) {
        return (int) $record['id'] !== $id;
    }));
    saveCategoryRecords($records);
    return true;
}

function categoryProductCount(string $name): int
{
    return count(array_filter(loadProducts(), function ($product) use ($name) {
        return strcasecmp($product['category'], $name) === 0;
    }));
}

function normalizeImportHeader(string $header): string
{
    $header = strtoupper(trim(preg_replace('/\s+/', ' ', $header)));
    $map = [
        'CODE' => 'code',
        'NAME' => 'name',
        'PRODUCT' => 'name',
        'MODEL' => 'model',
        'CATEGORY' => 'category',
        'SUPPLIER' => 'supplier',
        'UNIT' => 'unit',
        'PRICE' => 'price',
        'SALE PRICE' => 'price',
        'PURCHASE PRICE' => 'cost',
        'COST' => 'cost',
        'QUANTITY' => 'quantity',
        'QTY' => 'quantity',
        'REORDER LEVEL' => 'reorder_level',
        'DESCRIPTION' => 'description',
    ];
    return $map[$header] ?? '';
}

function rowsToImportRecords(array $rows): array
{
    $headerIndex = null;
    $columns = [];
    foreach ($rows as $index => $row) {
        $mapped = [];
        foreach ($row as $cellIndex => $cell) {
            $key = normalizeImportHeader((string) $cell);
            if ($key !== '') {
                $mapped[$key] = $cellIndex;
            }
        }
        if (isset($mapped['name']) || isset($mapped['code'])) {
            $headerIndex = $index;
            $columns = $mapped;
            break;
        }
    }
    if ($headerIndex === null) {
        return [];
    }
    $records = [];
    foreach (array_slice($rows, $headerIndex + 1) as $row) {
        $record = [];
        $empty = true;
        foreach ($columns as $key => $cellIndex) {
            $value = trim((string) ($row[$cellIndex] ?? ''));
            $record[$key] = $value;
            if ($value !== '') {
                $empty = false;
            }
        }
        if (!$empty) {
            $records[] = $record;
        }
    }
    return $records;
}

function csvImportRows(string $path): array
{
    $handle = fopen($path, 'r');
    if ($handle === false) {
        return [];
    }
    $rows = [];
    $first = true;
    while (($row = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
        if ($first && isset($row[0])) {
            $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]);
            $first = false;
        }
        $rows[] = $row;
    }
    fclose($handle);
    return $rows;
}

function htmlImportRows(string $html): array
{
    $document = new DOMDocument();
    libxml_use_internal_errors(true);
    $document->loadHTML($html);
    libxml_clear_errors();
    $rows = [];
    foreach ($document->getElementsByTagName('tr') as $tr) {
        $cells = [];
        foreach ($tr->childNodes as $cell) {
            if ($cell->nodeName === 'td' || $cell->nodeName === 'th') {
                $cells[] = trim($cell->textContent);
            }
        }
        if ($cells) {
            $rows[] = $cells;
        }
    }
    return $rows;
}

function xlsxColumnIndex(string $ref): int
{
    $letters = preg_replace('/\d/', '', strtoupper($ref));
    $index = 0;
    $length = strlen($letters);
    for ($i = 0; $i < $length; $i++) {
        $index = $index * 26 + (ord($letters[$i]) - 64);
    }
    return $index - 1;
}

function xlsxImportRows(string $path): array
{
    if (!class_exists('ZipArchive')) {
        return [];
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return [];
    }
    $shared = [];
    $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($sharedXml) {
        $sharedXml = preg_replace('/xmlns="[^"]+"/', '', $sharedXml, 1);
        $xml = simplexml_load_string($sharedXml);
        if ($xml) {
            foreach ($xml->si as $item) {
                if (isset($item->t)) {
                    $shared[] = (string) $item->t;
                } else {
                    $text = '';
                    foreach ($item->r as $run) {
                        $text .= (string) $run->t;
                    }
                    $shared[] = $text;
                }
            }
        }
    }
    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    if (!$sheetXml) {
        return [];
    }
    $sheetXml = preg_replace('/xmlns="[^"]+"/', '', $sheetXml, 1);
    $sheet = simplexml_load_string($sheetXml);
    if (!$sheet) {
        return [];
    }
    $rows = [];
    foreach ($sheet->sheetData->row as $row) {
        $cells = [];
        foreach ($row->c as $cell) {
            $index = xlsxColumnIndex((string) $cell['r']);
            $type = (string) $cell['t'];
            $value = isset($cell->v) ? (string) $cell->v : '';
            if ($type === 's') {
                $value = $shared[(int) $value] ?? '';
            }
            $cells[$index] = $value;
        }
        if (!$cells) {
            continue;
        }
        $line = array_fill(0, max(array_keys($cells)) + 1, '');
        foreach ($cells as $index => $value) {
            $line[$index] = $value;
        }
        $rows[] = $line;
    }
    return $rows;
}

function readImportRows(string $path, string $filename): array
{
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $sample = (string) file_get_contents($path, false, null, 0, 200);
    if ($extension === 'xlsx') {
        return xlsxImportRows($path);
    }
    if ($extension === 'xls' || stripos($sample, '<table') !== false || stripos($sample, '<html') !== false) {
        return htmlImportRows((string) file_get_contents($path));
    }
    return csvImportRows($path);
}

function importProducts(string $path, string $filename): array
{
    $result = ['created' => 0, 'updated' => 0, 'errors' => []];
    $records = rowsToImportRecords(readImportRows($path, $filename));
    if (!$records) {
        $result['errors'][] = 'No product rows were found. Use a CSV or the Excel file exported from this system.';
        return $result;
    }

    $products = loadProducts();
    $movements = loadMovements();
    $rowNumber = 1;
    foreach ($records as $record) {
        $rowNumber++;
        $name = trim($record['name'] ?? '');
        $code = trim($record['code'] ?? '');
        $existing = $code !== '' ? findProductByCode($products, $code) : null;
        if ($name === '' && $existing === null) {
            $result['errors'][] = 'Row ' . $rowNumber . ' is missing a product name.';
            continue;
        }
        $category = trim($record['category'] ?? ($existing['category'] ?? ''));
        if ($category === '') {
            $result['errors'][] = 'Row ' . $rowNumber . ' is missing a category.';
            continue;
        }
        $priceRaw = $record['price'] ?? null;
        if ($priceRaw === null || $priceRaw === '') {
            $price = $existing ? (float) $existing['price'] : null;
        } elseif (!is_numeric($priceRaw) || (float) $priceRaw < 0) {
            $result['errors'][] = 'Row ' . $rowNumber . ' has an invalid sale price.';
            continue;
        } else {
            $price = (float) $priceRaw;
        }
        if ($price === null) {
            $result['errors'][] = 'Row ' . $rowNumber . ' is missing a sale price.';
            continue;
        }
        $costRaw = $record['cost'] ?? null;
        if ($costRaw === null || $costRaw === '') {
            $cost = $existing ? productCost($existing) : 0;
        } elseif (!is_numeric($costRaw) || (float) $costRaw < 0) {
            $result['errors'][] = 'Row ' . $rowNumber . ' has an invalid purchase price.';
            continue;
        } else {
            $cost = (float) $costRaw;
        }
        ensureCategory($category);
        $fields = [
            'name' => $name !== '' ? $name : $existing['name'],
            'category' => $category,
            'model' => array_key_exists('model', $record) ? $record['model'] : ($existing['model'] ?? ''),
            'unit' => array_key_exists('unit', $record) && $record['unit'] !== '' ? $record['unit'] : ($existing['unit'] ?? 'pcs'),
            'cost' => $cost,
            'price' => $price,
            'reorder_level' => array_key_exists('reorder_level', $record) && $record['reorder_level'] !== ''
                ? (int) $record['reorder_level']
                : ($existing ? productReorderLevel($existing) : DEFAULT_REORDER_LEVEL),
            'supplier' => array_key_exists('supplier', $record) ? $record['supplier'] : ($existing['supplier'] ?? ''),
            'description' => array_key_exists('description', $record) ? $record['description'] : ($existing['description'] ?? ''),
        ];

        if ($existing) {
            updateProduct($products, (int) $existing['id'], $fields);
            $products = loadProducts();
            if (array_key_exists('quantity', $record) && $record['quantity'] !== '') {
                if (!ctype_digit($record['quantity'])) {
                    $result['errors'][] = 'Row ' . $rowNumber . ' has an invalid quantity.';
                    continue;
                }
                $updated = findProductByCode($products, $existing['code']);
                $change = (int) $record['quantity'] - (int) $updated['quantity'];
                if ($change !== 0) {
                    adjustStock($products, $movements, (int) $updated['id'], $change, 'correction', 'Quantity set by import');
                    $products = loadProducts();
                }
            }
            $result['updated']++;
        } else {
            $quantity = 0;
            if (array_key_exists('quantity', $record) && $record['quantity'] !== '') {
                if (!ctype_digit($record['quantity'])) {
                    $result['errors'][] = 'Row ' . $rowNumber . ' has an invalid quantity.';
                    continue;
                }
                $quantity = (int) $record['quantity'];
            }
            $fields['quantity'] = $quantity;
            addProduct($products, $fields);
            $products = loadProducts();
            $movements = loadMovements();
            $result['created']++;
        }
    }
    return $result;
}

require_once __DIR__ . '/business.php';
require_once __DIR__ . '/access_ui.php';

enforceCsrf();
