<?php

function jsonListDbKey(string $file): string
{
    return strtolower(pathinfo($file, PATHINFO_FILENAME));
}

function jsonList(string $file, array $seed = []): array
{
    if (function_exists('dbReady') && dbReady()) {
        $key = jsonListDbKey($file);
        $rows = jsonListFromDb($key);
        if ($rows === null) {
            if ($seed) {
                jsonListSaveDb($key, $seed);
            }
            return $seed;
        }
        return $rows;
    }
    if (!file_exists($file)) {
        saveJsonFile($file, $seed);
        return $seed;
    }
    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function jsonListFromDb(string $key): ?array
{
    switch ($key) {
        case 'warehouses':
            return dbLoadWarehouses();
        case 'customers':
            return dbLoadCustomers();
        case 'returns':
            return dbLoadReturns();
        case 'suppliers':
            return dbLoadSuppliers();
        case 'expenses':
            return dbLoadExpenses();
        case 'activity':
            return dbLoadActivity();
        case 'orders':
            return dbLoadDocTable('orders');
        case 'purchases':
            return dbLoadDocTable('purchases');
        case 'serials':
            return dbLoadDocTable('serials');
        case 'shifts':
            return dbLoadDocTable('shifts');
        case 'stocktakes':
            return dbLoadDocTable('stocktakes');
        default:
            return [];
    }
}

function jsonListSaveDb(string $key, array $rows): void
{
    $rows = array_values($rows);
    switch ($key) {
        case 'warehouses':
            dbSaveWarehouses($rows);
            return;
        case 'customers':
            dbSaveCustomers($rows);
            return;
        case 'returns':
            dbSaveReturns($rows);
            return;
        case 'suppliers':
            dbSaveSuppliers($rows);
            return;
        case 'expenses':
            dbSaveExpenses($rows);
            return;
        case 'activity':
            dbSaveActivity($rows);
            return;
        case 'orders':
            dbReplaceDocTable('orders', $rows);
            return;
        case 'purchases':
            dbReplaceDocTable('purchases', $rows);
            return;
        case 'serials':
            dbReplaceDocTable('serials', $rows);
            return;
        case 'shifts':
            dbReplaceDocTable('shifts', $rows);
            return;
        case 'stocktakes':
            dbReplaceDocTable('stocktakes', $rows);
            return;
    }
}

function nextRecordId(array $rows): int
{
    $ids = array_column($rows, 'id');
    return $ids ? max($ids) + 1 : 1;
}

function retailBarcodeError(string $code, array $products, int $ignoreId = 0): ?string
{
    $code = trim($code);
    if ($code === '') {
        return null;
    }
    if (ctype_digit($code)) {
        $len = strlen($code);
        if (!in_array($len, [8, 12, 13], true)) {
            return 'A numeric shop barcode must be EAN-8 (8), UPC-A (12), or EAN-13 (13) digits.';
        }
        $body = substr($code, 0, -1);
        $sum = 0;
        $rev = strrev($body);
        for ($i = 0; $i < strlen($rev); $i++) {
            $n = (int) $rev[$i];
            $sum += ($i % 2 === 0) ? $n * 3 : $n;
        }
        $check = (10 - ($sum % 10)) % 10;
        if ($check !== (int) substr($code, -1)) {
            return 'That barcode check digit is not valid.';
        }
    }
    foreach ($products as $product) {
        if ((int) $product['id'] === $ignoreId) {
            continue;
        }
        if (strcasecmp((string) $product['code'], $code) === 0 || strcasecmp(trim((string) ($product['retail_barcode'] ?? '')), $code) === 0) {
            return 'That barcode is already used by ' . $product['name'] . '.';
        }
    }
    return null;
}

define('WAREHOUSES_FILE', dataDir() . '/warehouses.json');
define('CUSTOMERS_FILE', dataDir() . '/customers.json');
define('RETURNS_FILE', dataDir() . '/returns.json');
define('PURCHASES_FILE', dataDir() . '/purchases.json');
define('STOCKTAKES_FILE', dataDir() . '/stocktakes.json');
define('SHIFTS_FILE', dataDir() . '/shifts.json');

function loadWarehouses(): array
{
    $rows = jsonList(WAREHOUSES_FILE, [['id' => 1, 'name' => 'Main']]);
    return $rows ?: [['id' => 1, 'name' => 'Main']];
}

function warehouseNames(): array
{
    $names = [];
    foreach (loadWarehouses() as $row) {
        $name = trim((string) ($row['name'] ?? ''));
        if ($name !== '') {
            $names[] = $name;
        }
    }
    return $names ?: ['Main'];
}

function addWarehouse(string $name): ?string
{
    $name = trim($name);
    if ($name === '') {
        return 'Warehouse name is required.';
    }
    $rows = loadWarehouses();
    foreach ($rows as $row) {
        if (strcasecmp($row['name'], $name) === 0) {
            return 'That warehouse already exists.';
        }
    }
    $rows[] = ['id' => nextRecordId($rows), 'name' => $name];
    saveJsonFile(WAREHOUSES_FILE, $rows);
    return null;
}

function loadCustomers(): array
{
    return jsonList(CUSTOMERS_FILE, []);
}

function customerCode(int $id): string
{
    if ($id <= 0) {
        return '';
    }
    return 'C' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

function customerName(int $id): string
{
    if ($id <= 0) {
        return '';
    }
    foreach (loadCustomers() as $customer) {
        if ((int) $customer['id'] === $id) {
            return (string) $customer['name'];
        }
    }
    return '';
}

function addCustomer(string $name, string $phone, string $gender = '', string $address = ''): ?string
{
    $name = trim($name);
    $phone = trim($phone);
    $gender = trim($gender);
    $address = trim($address);
    if ($name === '') {
        return 'Customer name is required.';
    }
    if ($gender !== '' && !in_array($gender, ['Male', 'Female'], true)) {
        return 'Gender must be Male or Female.';
    }
    $rows = loadCustomers();
    $rows[] = [
        'id' => nextRecordId($rows),
        'name' => $name,
        'gender' => $gender,
        'phone' => $phone,
        'address' => $address,
        'status' => 'active',
        'created_by' => function_exists('currentUser') ? (currentUser() ?? '') : '',
        'created_at' => date('Y-m-d H:i:s'),
    ];
    saveJsonFile(CUSTOMERS_FILE, $rows);
    return null;
}

function customerIsActive(array $customer): bool
{
    return ($customer['status'] ?? 'active') !== 'inactive';
}

function findCustomer(int $id): ?array
{
    foreach (loadCustomers() as $customer) {
        if ((int) $customer['id'] === $id) {
            return $customer;
        }
    }
    return null;
}

function updateCustomer(int $id, string $name, string $phone, string $gender, string $address = ''): string
{
    $name = trim($name);
    $phone = trim($phone);
    $gender = trim($gender);
    $address = trim($address);
    if ($name === '') {
        return 'Customer name is required.';
    }
    if ($gender !== '' && !in_array($gender, ['Male', 'Female'], true)) {
        return 'Gender must be Male or Female.';
    }
    $rows = loadCustomers();
    foreach ($rows as $i => $customer) {
        if ((int) $customer['id'] !== $id) {
            continue;
        }
        $rows[$i]['name'] = $name;
        $rows[$i]['phone'] = $phone;
        $rows[$i]['gender'] = $gender;
        $rows[$i]['address'] = $address;
        saveJsonFile(CUSTOMERS_FILE, $rows);
        return '';
    }
    return 'Customer not found.';
}

function toggleCustomerStatus(int $id): string
{
    $rows = loadCustomers();
    foreach ($rows as $i => $customer) {
        if ((int) $customer['id'] !== $id) {
            continue;
        }
        $active = customerIsActive($customer);
        $rows[$i]['status'] = $active ? 'inactive' : 'active';
        saveJsonFile(CUSTOMERS_FILE, $rows);
        return $active ? 'inactive' : 'active';
    }
    return '';
}

function loadReturns(): array
{
    return jsonList(RETURNS_FILE, []);
}

function saleReturnedQty(array $item): int
{
    return (int) ($item['returned_qty'] ?? 0);
}

function createReturn(int $saleId, array $qtys, string $warehouse, array $serialPicks = []): string
{
    return (string) withDataLock(function () use ($saleId, $qtys, $warehouse, $serialPicks) {
        $sales = loadSales();
        $products = loadProducts();
        $movements = loadMovements();
        $index = null;
        foreach ($sales as $i => $sale) {
            if ((int) $sale['id'] === $saleId) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            return 'Sale not found.';
        }
        $sale = $sales[$index];
        if (!empty($sale['voided'])) {
            return 'A voided sale cannot be returned.';
        }
        $warehouse = trim($warehouse) !== '' ? trim($warehouse) : (string) ($sale['warehouse'] ?? 'Main');
        $lines = [];
        foreach ($sale['items'] as $itemIndex => $item) {
            $picked = array_values(array_unique(array_filter(array_map('trim', (array) ($serialPicks[(int) $item['product_id']] ?? [])))));
            $soldSerials = array_values($item['serials'] ?? []);
            $already = array_values($item['returned_serials'] ?? []);
            if ($soldSerials) {
                $want = count($picked);
                if ($want <= 0) {
                    continue;
                }
                foreach ($picked as $serial) {
                    if (!in_array($serial, $soldSerials, true) || in_array($serial, $already, true)) {
                        return 'Serial ' . $serial . ' is not open on this sale.';
                    }
                }
            } else {
                $want = (int) ($qtys[(int) $item['product_id']] ?? 0);
                if ($want <= 0) {
                    continue;
                }
            }
            $left = (int) $item['quantity'] - saleReturnedQty($item);
            if ($want > $left) {
                return $item['name'] . ' can return only ' . $left . '.';
            }
            $line = (float) ($item['line_total'] ?? 0);
            $share = saleLineDiscountShare($sale, $item, $line);
            $ratio = $want / max(1, (int) $item['quantity']);
            $pieceEach = ((int) ($item['pieces'] ?? $item['quantity'])) / max(1, (int) $item['quantity']);
            $restore = (int) round($want * $pieceEach);
            $gross = round($line * $ratio, 2);
            $discount = round($share * $ratio, 2);
            $net = round($gross - $discount, 2);
            $tax = round($net * (float) ($sale['tax_rate'] ?? 0) / 100, 2);
            $cost = round((float) ($item['cost'] ?? 0) * $restore, 2);
            $lines[] = [
                'product_id' => (int) $item['product_id'],
                'code' => $item['code'],
                'name' => $item['name'],
                'quantity' => $want,
                'pieces' => $restore,
                'gross' => $gross,
                'discount' => $discount,
                'cost' => $cost,
                'tax' => $tax,
                'refund' => round($net + $tax, 2),
                'serials' => $picked,
            ];
            $sales[$index]['items'][$itemIndex]['returned_qty'] = saleReturnedQty($item) + $want;
            if ($picked) {
                $sales[$index]['items'][$itemIndex]['returned_serials'] = array_values(array_merge($already, $picked));
            }
            if (adjustStock($products, $movements, (int) $item['product_id'], $restore, 'return', 'Return ' . $sale['invoice_no'], $warehouse) === null) {
                return 'Could not put ' . $item['name'] . ' back into ' . $warehouse . '.';
            }
            if ($picked && function_exists('markSerialsInStock')) {
                markSerialsInStock($picked, $warehouse);
            }
        }
        if (!$lines) {
            return 'Enter a quantity for at least one item.';
        }
        $returns = loadReturns();
        $id = nextRecordId($returns);
        $refund = 0.0;
        foreach ($lines as $line) {
            $refund += $line['refund'];
        }
        $returns[] = [
            'id' => $id,
            'return_no' => 'RTN' . str_pad((string) $id, 6, '0', STR_PAD_LEFT),
            'sale_id' => $saleId,
            'invoice_no' => $sale['invoice_no'],
            'created_at' => date('Y-m-d H:i:s'),
            'user' => currentUser() ?? 'System',
            'warehouse' => $warehouse,
            'items' => $lines,
            'refund' => round($refund, 2),
            'payment_type' => $sale['payment_type'],
            'shift_id' => openShiftId(),
        ];
        saveJsonFile(RETURNS_FILE, $returns);
        saveSales($sales);
        return '';
    });
}

function voidSale(int $saleId): string
{
    return (string) withDataLock(function () use ($saleId) {
        $sales = loadSales();
        $products = loadProducts();
        $movements = loadMovements();
        foreach ($sales as $i => $sale) {
            if ((int) $sale['id'] !== $saleId) {
                continue;
            }
            if (!empty($sale['voided'])) {
                return 'This sale is already voided.';
            }
            $warehouse = (string) ($sale['warehouse'] ?? 'Main');
            foreach ($sale['items'] as $item) {
                $left = (int) $item['quantity'] - saleReturnedQty($item);
                if ($left <= 0) {
                    continue;
                }
                $pieceEach = ((int) ($item['pieces'] ?? $item['quantity'])) / max(1, (int) $item['quantity']);
                $restore = (int) round($left * $pieceEach);
                if (adjustStock($products, $movements, (int) $item['product_id'], $restore, 'void', 'Void ' . $sale['invoice_no'], $warehouse) === null) {
                    return 'Could not restore stock for ' . $item['name'] . '.';
                }
                $openSerials = array_values(array_diff($item['serials'] ?? [], $item['returned_serials'] ?? []));
                if ($openSerials && function_exists('markSerialsInStock')) {
                    markSerialsInStock($openSerials, $warehouse);
                }
            }
            $sales[$i]['voided'] = true;
            $sales[$i]['voided_at'] = date('Y-m-d H:i:s');
            $sales[$i]['voided_by'] = currentUser() ?? 'System';
            saveSales($sales);
            if (function_exists('logActivity')) {
                logActivity('void', 'Voided ' . $sale['invoice_no']);
            }
            return '';
        }
        return 'Sale not found.';
    });
}

function receiveGoods(string $supplier, string $warehouse, array $lines, float $amountPaid = -1, int $orderId = 0): string
{
    $supplier = trim($supplier);
    $warehouse = trim($warehouse) !== '' ? trim($warehouse) : 'Main';
    if ($supplier === '') {
        return 'Supplier is required.';
    }
    return (string) withDataLock(function () use ($supplier, $warehouse, $lines, $amountPaid, $orderId) {
        $products = loadProducts();
        $movements = loadMovements();
        $saved = [];
        foreach ($lines as $line) {
            $code = trim((string) ($line['code'] ?? ''));
            $qty = (int) ($line['qty'] ?? 0);
            $cost = (float) ($line['cost'] ?? 0);
            if ($code === '' || $qty <= 0) {
                continue;
            }
            $product = findProductByCode($products, $code);
            if ($product === null) {
                return 'No product matches ' . $code . '.';
            }
            if ($cost < 0) {
                return 'Cost cannot be negative.';
            }
            $serials = array_values(array_filter(array_map('trim', (array) ($line['serials'] ?? []))));
            if (!empty($product['track_serial'])) {
                if (count($serials) !== $qty) {
                    return 'Enter one serial or IMEI for each ' . $product['name'] . '.';
                }
                if (count($serials) !== count(array_unique($serials))) {
                    return 'The same serial was entered twice.';
                }
                if (function_exists('serialReceiveError')) {
                    $serialError = serialReceiveError($serials);
                    if ($serialError !== '') {
                        return $serialError;
                    }
                }
            } else {
                $serials = [];
            }
            $updated = adjustStock($products, $movements, (int) $product['id'], $qty, 'receive', 'Receive from ' . $supplier, $warehouse);
            if ($updated === null) {
                return 'Could not receive ' . $product['name'] . '.';
            }
            if ($cost > 0) {
                $idx = findProductIndex($products, (int) $product['id']);
                if ($idx !== null) {
                    $products[$idx]['cost'] = round($cost, 2);
                    $products[$idx]['warehouse'] = $warehouse;
                    saveProducts($products);
                }
            }
            if ($serials && function_exists('addSerialsInStock')) {
                addSerialsInStock((int) $product['id'], $serials, $warehouse);
            }
            $saved[] = [
                'product_id' => (int) $product['id'],
                'code' => $product['code'],
                'name' => $product['name'],
                'quantity' => $qty,
                'cost' => round($cost, 2),
                'serials' => $serials,
            ];
        }
        if (!$saved) {
            return 'Add at least one product.';
        }
        $total = 0.0;
        foreach ($saved as $line) {
            $total += (float) $line['cost'] * (int) $line['quantity'];
        }
        $total = round($total, 2);
        $paid = $amountPaid < 0 ? $total : round(min($total, max(0, $amountPaid)), 2);
        $rows = jsonList(PURCHASES_FILE, []);
        $id = nextRecordId($rows);
        $rows[] = [
            'id' => $id,
            'receive_no' => 'RCV' . str_pad((string) $id, 6, '0', STR_PAD_LEFT),
            'supplier' => $supplier,
            'warehouse' => $warehouse,
            'created_at' => date('Y-m-d H:i:s'),
            'user' => currentUser() ?? 'System',
            'items' => $saved,
            'order_id' => $orderId,
            'total' => $total,
            'paid' => $paid,
            'balance' => round($total - $paid, 2),
        ];
        saveJsonFile(PURCHASES_FILE, $rows);
        if ($orderId > 0 && function_exists('applyOrderReceipt')) {
            applyOrderReceipt($orderId, $saved);
        }
        if (function_exists('logActivity')) {
            logActivity('receive', 'Received goods from ' . $supplier . ' (' . $rows[count($rows) - 1]['receive_no'] . ')');
        }
        return '';
    });
}

function postStocktake(string $warehouse, array $counted): string
{
    $warehouse = trim($warehouse) !== '' ? trim($warehouse) : 'Main';
    return (string) withDataLock(function () use ($warehouse, $counted) {
        $products = loadProducts();
        $movements = loadMovements();
        $lines = [];
        foreach ($counted as $productId => $raw) {
            if ($raw === '' || !is_numeric($raw)) {
                continue;
            }
            $have = (int) $raw;
            if ($have < 0) {
                return 'Counted quantity cannot be negative.';
            }
            $product = findProductById($products, (int) $productId);
            if ($product === null) {
                continue;
            }
            $system = productWarehouseQty($product, $warehouse);
            $diff = $have - $system;
            if ($diff !== 0) {
                $updated = adjustStock($products, $movements, (int) $product['id'], $diff, 'stocktake', 'Stock count', $warehouse);
                if ($updated === null) {
                    return 'Could not adjust ' . $product['name'] . '.';
                }
            }
            $lines[] = [
                'product_id' => (int) $product['id'],
                'code' => $product['code'],
                'name' => $product['name'],
                'system_qty' => $system,
                'counted_qty' => $have,
                'difference' => $diff,
            ];
        }
        if (!$lines) {
            return 'Enter a counted quantity for at least one product.';
        }
        $rows = jsonList(STOCKTAKES_FILE, []);
        $id = nextRecordId($rows);
        $rows[] = [
            'id' => $id,
            'count_no' => 'STK' . str_pad((string) $id, 6, '0', STR_PAD_LEFT),
            'warehouse' => $warehouse,
            'created_at' => date('Y-m-d H:i:s'),
            'user' => currentUser() ?? 'System',
            'items' => $lines,
        ];
        saveJsonFile(STOCKTAKES_FILE, $rows);
        return '';
    });
}

function loadShifts(): array
{
    return jsonList(SHIFTS_FILE, []);
}

function openShiftForUser(?string $user = null): ?array
{
    $user = $user ?? (currentUser() ?? '');
    foreach (loadShifts() as $shift) {
        if (($shift['user'] ?? '') === $user && empty($shift['closed_at'])) {
            return $shift;
        }
    }
    return null;
}

function openShiftId(): int
{
    $shift = openShiftForUser();
    return $shift ? (int) $shift['id'] : 0;
}

function openCashShift(float $float): string
{
    if ($float < 0) {
        return 'Opening cash cannot be negative.';
    }
    if (openShiftForUser() !== null) {
        return 'You already have an open shift.';
    }
    $rows = loadShifts();
    $rows[] = [
        'id' => nextRecordId($rows),
        'user' => currentUser() ?? 'System',
        'opened_at' => date('Y-m-d H:i:s'),
        'opening_float' => round($float, 2),
        'closed_at' => '',
        'cash_sales' => 0,
        'cash_refunds' => 0,
        'cash_expenses' => 0,
        'expected_cash' => 0,
        'counted_cash' => 0,
        'difference' => 0,
    ];
    saveJsonFile(SHIFTS_FILE, $rows);
    return '';
}

function shiftCashMovement(int $shiftId): array
{
    $cashSales = 0.0;
    foreach (loadSales() as $sale) {
        if ((int) ($sale['shift_id'] ?? 0) !== $shiftId || !empty($sale['voided'])) {
            continue;
        }
        if (($sale['payment_type'] ?? '') === 'cash') {
            $cashSales += (float) $sale['total'];
        }
    }
    $cashRefunds = 0.0;
    foreach (loadReturns() as $return) {
        if ((int) ($return['shift_id'] ?? 0) !== $shiftId) {
            continue;
        }
        if (($return['payment_type'] ?? '') === 'cash') {
            $cashRefunds += (float) $return['refund'];
        }
    }
    $cashExpenses = 0.0;
    if (function_exists('loadExpenses')) {
        foreach (loadExpenses() as $expense) {
            if ((int) ($expense['shift_id'] ?? 0) !== $shiftId) {
                continue;
            }
            if (($expense['payment_type'] ?? '') === 'cash') {
                $cashExpenses += (float) ($expense['amount'] ?? 0);
            }
        }
    }
    return [
        'cash_sales' => round($cashSales, 2),
        'cash_refunds' => round($cashRefunds, 2),
        'cash_expenses' => round($cashExpenses, 2),
    ];
}

function shiftExpectedCash(array $shift, array $move): float
{
    return round(
        (float) ($shift['opening_float'] ?? 0)
        + (float) ($move['cash_sales'] ?? 0)
        - (float) ($move['cash_refunds'] ?? 0)
        - (float) ($move['cash_expenses'] ?? 0),
        2
    );
}

function closeCashShift(float $counted): string
{
    $open = openShiftForUser();
    if ($open === null) {
        return 'Open a shift before closing.';
    }
    if ($counted < 0) {
        return 'Counted cash cannot be negative.';
    }
    $move = shiftCashMovement((int) $open['id']);
    $cashSales = $move['cash_sales'];
    $cashRefunds = $move['cash_refunds'];
    $cashExpenses = $move['cash_expenses'];
    $expected = shiftExpectedCash($open, $move);
    $rows = loadShifts();
    foreach ($rows as $i => $shift) {
        if ((int) $shift['id'] !== (int) $open['id']) {
            continue;
        }
        $rows[$i]['closed_at'] = date('Y-m-d H:i:s');
        $rows[$i]['cash_sales'] = round($cashSales, 2);
        $rows[$i]['cash_refunds'] = round($cashRefunds, 2);
        $rows[$i]['cash_expenses'] = round($cashExpenses, 2);
        $rows[$i]['expected_cash'] = $expected;
        $rows[$i]['counted_cash'] = round($counted, 2);
        $rows[$i]['difference'] = round($counted - $expected, 2);
        saveJsonFile(SHIFTS_FILE, $rows);
        return '';
    }
    return 'Shift not found.';
}

function expiringProducts(array $products, int $days = 30): array
{
    $limit = date('Y-m-d', strtotime('+' . $days . ' days'));
    $rows = [];
    foreach ($products as $product) {
        $date = trim((string) ($product['expiry_date'] ?? ''));
        if ($date !== '' && $date <= $limit) {
            $rows[] = $product;
        }
    }
    usort($rows, function ($a, $b) {
        return strcmp((string) $a['expiry_date'], (string) $b['expiry_date']);
    });
    return $rows;
}

function usingDefaultPassword(): bool
{
    if (!function_exists('currentUserId') || !currentUserId()) {
        return false;
    }
    $knownDefaultHash = '$2y$12$Hq9aJ.bLyVYu9ovMSwxUce4Pzl1z2wT7Vk5CtXk4wVFBW32NGhILm';
    foreach (loadUsers() as $user) {
        if ((int) $user['id'] === (int) currentUserId()) {
            $hash = (string) ($user['password_hash'] ?? '');
            return $hash === $knownDefaultHash || password_verify('admin123', $hash);
        }
    }
    return false;
}

function backupDataFiles(): array
{
    $dataDir = dataDir();
    $stamp = date('Ymd_His');
    $dest = $dataDir . '/backups/' . $stamp;
    if (!is_dir($dest)) {
        mkdir($dest, 0777, true);
    }
    $copied = [];
    if (function_exists('dbReady') && dbReady() && function_exists('dbExportSqlDump')) {
        $sqlFile = $dest . '/smile_barcode_backup.sql';
        if (dbExportSqlDump($sqlFile)) {
            $copied[] = $sqlFile;
        }
    }
    foreach (glob($dataDir . '/*.json') ?: [] as $file) {
        $target = $dest . '/' . basename($file);
        if (copy($file, $target)) {
            $copied[] = $target;
        }
    }
    $zipPath = $dest . '.zip';
    if (class_exists('ZipArchive') && $copied) {
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE) === true) {
            foreach ($copied as $file) {
                $zip->addFile($file, basename($file));
            }
            $zip->close();
        }
    }
    return ['folder' => $dest, 'zip' => is_file($zipPath) ? $zipPath : '', 'count' => count($copied)];
}

require_once __DIR__ . '/shop_extra.php';
