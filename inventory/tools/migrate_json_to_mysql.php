<?php
/**
 * One-time import: inventory/data/*.json → MySQL (smile_barcode).
 *
 * Usage (Laragon PHP):
 *   C:\laragon\bin\php\php-8.5.8-nts-Win32-vs17-x64\php.exe inventory/tools/migrate_json_to_mysql.php
 *
 * Prerequisites:
 *   1. MySQL running in Laragon
 *   2. Schema applied: inventory/sql/schema.sql
 *   3. inventory/includes/config.local.php points at your DB
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'This import can only be run from the command line.';
    exit(1);
}

$root = dirname(__DIR__);
require_once $root . '/includes/db_repository.php';

function migrateReadJson(string $file, $fallback = [])
{
    if (!is_file($file)) {
        return $fallback;
    }
    $data = json_decode((string) file_get_contents($file), true);
    return is_array($data) ? $data : $fallback;
}

function migrateCount(string $label, int $n): void
{
    echo str_pad($label, 22) . $n . PHP_EOL;
}

$dataDir = $root . '/data';
if (!is_dir($dataDir)) {
    fwrite(STDERR, "Data folder not found: {$dataDir}\n");
    exit(1);
}

try {
    db()->query('SELECT 1');
} catch (Throwable $e) {
    fwrite(STDERR, "Cannot connect to MySQL. Check config.local.php and that Laragon MySQL is running.\n");
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}

echo "Importing JSON from {$dataDir}\n";
echo str_repeat('-', 40) . PHP_EOL;

$users = migrateReadJson($dataDir . '/users.json', []);
if ($users) {
    dbSaveUsers($users);
}
migrateCount('users', count(dbLoadUsers()));

$settings = migrateReadJson($dataDir . '/settings.json', []);
if ($settings) {
    dbSaveSettings($settings);
}
migrateCount('settings', count(dbLoadSettings()));

$categories = migrateReadJson($dataDir . '/categories.json', []);
if ($categories) {
    dbSaveCategories($categories);
}
migrateCount('categories', count(dbLoadCategories()));

$warehouses = migrateReadJson($dataDir . '/warehouses.json', [['id' => 1, 'name' => 'Main']]);
dbSaveWarehouses($warehouses ?: [['id' => 1, 'name' => 'Main']]);
migrateCount('warehouses', count(dbLoadWarehouses()));

$suppliers = migrateReadJson($dataDir . '/suppliers.json', []);
if ($suppliers) {
    dbSaveSuppliers($suppliers);
}
migrateCount('suppliers', count(dbLoadSuppliers()));

$products = migrateReadJson($dataDir . '/products.json', []);
if ($products) {
    dbSaveProducts($products);
}
migrateCount('products', count(dbLoadProducts()));

$customers = migrateReadJson($dataDir . '/customers.json', []);
if ($customers) {
    dbSaveCustomers($customers);
}
migrateCount('customers', count(dbLoadCustomers()));

$sales = migrateReadJson($dataDir . '/sales.json', []);
if ($sales) {
    dbSaveSales($sales);
}
migrateCount('sales', count(dbLoadSales()));

$movements = migrateReadJson($dataDir . '/stock_movements.json', []);
if ($movements) {
    dbSaveMovements($movements);
}
migrateCount('movements', count(dbLoadMovements()));

$returns = migrateReadJson($dataDir . '/returns.json', []);
if ($returns) {
    dbSaveReturns($returns);
}
migrateCount('returns', count(dbLoadReturns()));

$expenses = migrateReadJson($dataDir . '/expenses.json', []);
if ($expenses) {
    dbSaveExpenses($expenses);
}
migrateCount('expenses', count(dbLoadExpenses()));

$activity = migrateReadJson($dataDir . '/activity.json', []);
if ($activity) {
    dbSaveActivity($activity);
}
migrateCount('activity', count(dbLoadActivity()));

foreach (['orders', 'purchases', 'serials', 'shifts', 'stocktakes'] as $doc) {
    $rows = migrateReadJson($dataDir . '/' . $doc . '.json', []);
    dbReplaceDocTable($doc, $rows);
    migrateCount($doc, count(dbLoadDocTable($doc)));
}

echo str_repeat('-', 40) . PHP_EOL;
echo "Done. JSON files were left in place as backup.\n";
echo "Open the app and log in (migrated users keep their passwords).\n";
