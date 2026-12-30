<?php

define('SUPPLIERS_FILE', dataDir() . '/suppliers.json');
define('ORDERS_FILE', dataDir() . '/orders.json');
define('SERIALS_FILE', dataDir() . '/serials.json');
define('EXPENSES_FILE', dataDir() . '/expenses.json');
define('ACTIVITY_FILE', dataDir() . '/activity.json');

function piecesPerBox(array $product): int
{
    $n = (int) ($product['pieces_per_box'] ?? 0);
    return $n > 1 ? $n : 0;
}

function boxPrice(array $product): float
{
    $per = piecesPerBox($product);
    if ($per < 2) {
        return (float) ($product['price'] ?? 0);
    }
    $custom = (float) ($product['box_price'] ?? 0);
    if ($custom > 0) {
        return $custom;
    }
    return round((float) ($product['price'] ?? 0) * $per, 2);
}

function formatStockQty(array $product): string
{
    $qty = (int) ($product['quantity'] ?? 0);
    $unit = (string) ($product['unit'] ?? 'pcs');
    $per = piecesPerBox($product);
    if ($per < 2) {
        return $qty . ' ' . $unit;
    }
    $boxes = intdiv($qty, $per);
    $left = $qty % $per;
    $label = $qty . ' ' . $unit . ' (' . $boxes . ' box' . ($boxes === 1 ? '' : 'es');
    if ($left > 0) {
        $label .= ' + ' . $left;
    }
    return $label . ')';
}

function cartItemPieces(array $item): int
{
    $qty = (int) ($item['quantity'] ?? 0);
    $per = (int) ($item['pieces_per_box'] ?? 0);
    if (($item['sell_as'] ?? 'piece') === 'box' && $per > 1) {
        return $qty * $per;
    }
    return $qty;
}

function applyCartSellUnits(array $cart, array $sellAs, array $products): array
{
    foreach ($cart['items'] as $id => $item) {
        if (!empty($item['serials'])) {
            $cart['items'][$id]['sell_as'] = 'piece';
            continue;
        }
        $product = findProductById($products, (int) $id);
        if ($product === null || piecesPerBox($product) < 2) {
            $cart['items'][$id]['sell_as'] = 'piece';
            if ($product !== null) {
                $cart['items'][$id]['price'] = (float) $product['price'];
                $cart['items'][$id]['cost'] = productCost($product);
            }
            continue;
        }
        $as = (($sellAs[$id] ?? ($item['sell_as'] ?? 'piece')) === 'box') ? 'box' : 'piece';
        $cart['items'][$id]['sell_as'] = $as;
        $cart['items'][$id]['pieces_per_box'] = piecesPerBox($product);
        $cart['items'][$id]['price'] = $as === 'box' ? boxPrice($product) : (float) $product['price'];
        $cart['items'][$id]['cost'] = productCost($product);
    }
    return $cart;
}

function logActivity(string $action, string $detail): void
{
    $detail = trim($detail);
    if ($detail === '') {
        return;
    }
    $rows = jsonList(ACTIVITY_FILE, []);
    $rows[] = [
        'id' => nextRecordId($rows),
        'created_at' => date('Y-m-d H:i:s'),
        'user' => function_exists('currentUser') ? (currentUser() ?? 'System') : 'System',
        'counter' => counterName(),
        'action' => $action,
        'detail' => $detail,
    ];
    if (count($rows) > 2000) {
        $rows = array_slice($rows, -2000);
    }
    saveJsonFile(ACTIVITY_FILE, $rows);
}

function loadActivity(): array
{
    $rows = jsonList(ACTIVITY_FILE, []);
    usort($rows, function ($a, $b) {
        return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
    });
    return $rows;
}

function expenseCategories(): array
{
    return ['Rent', 'Salary', 'Electricity', 'Water', 'Transport', 'Supplies', 'Other'];
}

function loadExpenses(): array
{
    return jsonList(EXPENSES_FILE, []);
}

function findExpense(int $id): ?array
{
    foreach (loadExpenses() as $row) {
        if ((int) ($row['id'] ?? 0) === $id) {
            return $row;
        }
    }
    return null;
}

function expenseDisplayWhen(array $row): string
{
    $spent = (string) ($row['spent_on'] ?? '');
    return strlen($spent) >= 16 ? $spent : (string) ($row['created_at'] ?? $spent);
}

function expenseTrackedAt(array $row): string
{
    $updated = trim((string) ($row['updated_at'] ?? ''));
    if ($updated !== '') {
        return $updated;
    }
    return trim((string) ($row['created_at'] ?? ''));
}

function expenseDatetimeLocalValue(string $spentOn): string
{
    $spentOn = str_replace('T', ' ', trim($spentOn));
    if (preg_match('/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})/', $spentOn, $m)) {
        return $m[1] . 'T' . $m[2];
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $spentOn)) {
        return $spentOn . 'T00:00';
    }
    return date('Y-m-d\TH:i');
}

function normalizeExpenseDate(string $date): string
{
    $date = str_replace('T', ' ', trim($date));
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return $date . ' ' . date('H:i:s');
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $date)) {
        return $date . ':00';
    }
    return $date;
}

function expenseInputError(string $date, string $category, float $amount): string
{
    $date = normalizeExpenseDate($date);
    if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $date)) {
        return 'Choose the date and time.';
    }
    if (!in_array(trim($category), expenseCategories(), true)) {
        return 'Choose an expense type.';
    }
    if ($amount <= 0) {
        return 'Amount must be greater than zero.';
    }
    return '';
}

function expenseSummaryLine(string $category, float $amount, string $date, string $note = ''): string
{
    $line = trim($category) . ' $' . number_format($amount, 2) . ' on ' . $date;
    if (trim($note) !== '') {
        $line .= ' (' . trim($note) . ')';
    }
    return $line;
}

function addExpense(string $date, string $category, float $amount, string $note): string
{
    $category = trim($category);
    $note = trim($note);
    $error = expenseInputError($date, $category, $amount);
    if ($error !== '') {
        return $error;
    }
    $date = normalizeExpenseDate($date);
    $now = date('Y-m-d H:i:s');
    $rows = loadExpenses();
    $rows[] = [
        'id' => nextRecordId($rows),
        'spent_on' => $date,
        'category' => $category,
        'amount' => round($amount, 2),
        'note' => $note,
        'created_at' => $now,
        'updated_at' => $now,
        'user' => function_exists('currentUser') ? (currentUser() ?? 'System') : 'System',
        'counter' => counterName(),
    ];
    saveJsonFile(EXPENSES_FILE, $rows);
    logActivity('expense', expenseSummaryLine($category, $amount, $date, $note));
    return '';
}

function updateExpense(int $id, string $date, string $category, float $amount, string $note): string
{
    $category = trim($category);
    $note = trim($note);
    $error = expenseInputError($date, $category, $amount);
    if ($error !== '') {
        return $error;
    }
    $date = normalizeExpenseDate($date);
    $rows = loadExpenses();
    $found = false;
    foreach ($rows as $i => $row) {
        if ((int) ($row['id'] ?? 0) !== $id) {
            continue;
        }
        $rows[$i]['spent_on'] = $date;
        $rows[$i]['category'] = $category;
        $rows[$i]['amount'] = round($amount, 2);
        $rows[$i]['note'] = $note;
        $rows[$i]['updated_at'] = date('Y-m-d H:i:s');
        $rows[$i]['user'] = function_exists('currentUser') ? (currentUser() ?? 'System') : 'System';
        $rows[$i]['counter'] = counterName();
        $found = true;
        break;
    }
    if (!$found) {
        return 'Expense not found.';
    }
    saveJsonFile(EXPENSES_FILE, $rows);
    logActivity('expense', 'Updated ' . expenseSummaryLine($category, $amount, $date, $note));
    return '';
}

function deleteExpense(int $id): string
{
    $rows = loadExpenses();
    foreach ($rows as $i => $row) {
        if ((int) ($row['id'] ?? 0) !== $id) {
            continue;
        }
        array_splice($rows, $i, 1);
        saveJsonFile(EXPENSES_FILE, $rows);
        logActivity(
            'expense',
            'Deleted ' . expenseSummaryLine(
                (string) ($row['category'] ?? ''),
                (float) ($row['amount'] ?? 0),
                expenseDisplayWhen($row),
                (string) ($row['note'] ?? '')
            )
        );
        return '';
    }
    return 'Expense not found.';
}

function loadSuppliers(): array
{
    $rows = jsonList(SUPPLIERS_FILE, []);
    usort($rows, function ($a, $b) {
        return strcasecmp((string) $a['name'], (string) $b['name']);
    });
    return $rows;
}

function findSupplier(int $id): ?array
{
    foreach (loadSuppliers() as $row) {
        if ((int) $row['id'] === $id) {
            return $row;
        }
    }
    return null;
}

function addSupplier(string $name, string $phone, string $note): ?string
{
    $name = trim($name);
    $phone = trim($phone);
    $note = trim($note);
    if ($name === '') {
        return 'Supplier name is required.';
    }
    foreach (loadSuppliers() as $row) {
        if (strcasecmp((string) $row['name'], $name) === 0) {
            return 'That supplier already exists.';
        }
    }
    $rows = jsonList(SUPPLIERS_FILE, []);
    $rows[] = [
        'id' => nextRecordId($rows),
        'name' => $name,
        'phone' => $phone,
        'note' => $note,
        'created_at' => date('Y-m-d H:i:s'),
    ];
    saveJsonFile(SUPPLIERS_FILE, $rows);
    logActivity('supplier', 'Added supplier ' . $name);
    return null;
}

function loadOrders(): array
{
    return jsonList(ORDERS_FILE, []);
}

function supplierBalance(string $name): float
{
    $due = 0.0;
    foreach (jsonList(PURCHASES_FILE, []) as $row) {
        if (strcasecmp((string) ($row['supplier'] ?? ''), $name) !== 0) {
            continue;
        }
        $due += (float) ($row['balance'] ?? 0);
    }
    return round($due, 2);
}

function createPurchaseOrder(int $supplierId, string $warehouse, array $lines): string
{
    $supplier = findSupplier($supplierId);
    if ($supplier === null) {
        return 'Choose a supplier.';
    }
    $warehouse = trim($warehouse) !== '' ? trim($warehouse) : 'Main';
    $products = loadProducts();
    $items = [];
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
        $items[] = [
            'product_id' => (int) $product['id'],
            'code' => $product['code'],
            'name' => $product['name'],
            'quantity' => $qty,
            'received' => 0,
            'cost' => round($cost, 2),
        ];
    }
    if (!$items) {
        return 'Add at least one product to the order.';
    }
    $rows = loadOrders();
    $id = nextRecordId($rows);
    $rows[] = [
        'id' => $id,
        'order_no' => 'PO' . str_pad((string) $id, 6, '0', STR_PAD_LEFT),
        'supplier_id' => (int) $supplier['id'],
        'supplier' => $supplier['name'],
        'warehouse' => $warehouse,
        'created_at' => date('Y-m-d H:i:s'),
        'user' => function_exists('currentUser') ? (currentUser() ?? 'System') : 'System',
        'status' => 'ordered',
        'items' => $items,
    ];
    saveJsonFile(ORDERS_FILE, $rows);
    logActivity('order', 'Ordered from ' . $supplier['name'] . ' (' . $rows[count($rows) - 1]['order_no'] . ')');
    return '';
}

function applyOrderReceipt(int $orderId, array $saved): void
{
    $rows = loadOrders();
    foreach ($rows as $i => $order) {
        if ((int) $order['id'] !== $orderId) {
            continue;
        }
        foreach ($saved as $line) {
            foreach ($rows[$i]['items'] as $n => $item) {
                if ((int) $item['product_id'] !== (int) $line['product_id']) {
                    continue;
                }
                $rows[$i]['items'][$n]['received'] = (int) $item['received'] + (int) $line['quantity'];
            }
        }
        $open = false;
        foreach ($rows[$i]['items'] as $item) {
            if ((int) $item['received'] < (int) $item['quantity']) {
                $open = true;
            }
        }
        $rows[$i]['status'] = $open ? 'partial' : 'received';
        saveJsonFile(ORDERS_FILE, $rows);
        return;
    }
}

function paySupplierBill(int $purchaseId, float $amount): string
{
    if ($amount <= 0) {
        return 'Payment must be greater than zero.';
    }
    $rows = jsonList(PURCHASES_FILE, []);
    foreach ($rows as $i => $row) {
        if ((int) $row['id'] !== $purchaseId) {
            continue;
        }
        $balance = (float) ($row['balance'] ?? 0);
        if ($balance <= 0) {
            return 'This receipt is already paid.';
        }
        if ($amount - $balance > 0.001) {
            return 'Payment is more than the amount owed ($' . number_format($balance, 2) . ').';
        }
        $rows[$i]['paid'] = round((float) ($row['paid'] ?? 0) + $amount, 2);
        $rows[$i]['balance'] = round($balance - $amount, 2);
        $payments = $row['payments'] ?? [];
        $payments[] = [
            'amount' => round($amount, 2),
            'paid_at' => date('Y-m-d H:i:s'),
            'user' => function_exists('currentUser') ? (currentUser() ?? 'System') : 'System',
        ];
        $rows[$i]['payments'] = $payments;
        saveJsonFile(PURCHASES_FILE, $rows);
        logActivity('payment', 'Paid ' . $row['supplier'] . ' $' . number_format($amount, 2) . ' on ' . $row['receive_no']);
        return '';
    }
    return 'Receipt not found.';
}

function loadSerials(): array
{
    return jsonList(SERIALS_FILE, []);
}

function findSerialByValue(string $serial): ?array
{
    $serial = trim($serial);
    if ($serial === '') {
        return null;
    }
    foreach (loadSerials() as $row) {
        if (strcasecmp((string) $row['serial'], $serial) === 0) {
            return $row;
        }
    }
    return null;
}

function serialReceiveError(array $serials): string
{
    foreach ($serials as $serial) {
        $row = findSerialByValue($serial);
        if ($row === null) {
            continue;
        }
        if (($row['status'] ?? '') === 'sold') {
            return 'Serial ' . $serial . ' is already sold.';
        }
        return 'Serial ' . $serial . ' is already in stock.';
    }
    return '';
}

function addSerialsInStock(int $productId, array $serials, string $warehouse): void
{
    $rows = loadSerials();
    foreach ($serials as $serial) {
        $found = false;
        foreach ($rows as $i => $row) {
            if (strcasecmp((string) $row['serial'], $serial) !== 0) {
                continue;
            }
            $rows[$i]['product_id'] = $productId;
            $rows[$i]['status'] = 'in_stock';
            $rows[$i]['warehouse'] = $warehouse;
            $rows[$i]['sale_id'] = 0;
            $found = true;
            break;
        }
        if (!$found) {
            $rows[] = [
                'id' => nextRecordId($rows),
                'product_id' => $productId,
                'serial' => $serial,
                'status' => 'in_stock',
                'warehouse' => $warehouse,
                'sale_id' => 0,
                'created_at' => date('Y-m-d H:i:s'),
            ];
        }
    }
    saveJsonFile(SERIALS_FILE, $rows);
}

function markSerialsSold(array $serials, int $saleId): void
{
    $rows = loadSerials();
    foreach ($rows as $i => $row) {
        if (in_array((string) $row['serial'], $serials, true)) {
            $rows[$i]['status'] = 'sold';
            $rows[$i]['sale_id'] = $saleId;
        }
    }
    saveJsonFile(SERIALS_FILE, $rows);
}

function markSerialsInStock(array $serials, string $warehouse): void
{
    $rows = loadSerials();
    foreach ($rows as $i => $row) {
        if (in_array((string) $row['serial'], $serials, true)) {
            $rows[$i]['status'] = 'in_stock';
            $rows[$i]['warehouse'] = $warehouse;
            $rows[$i]['sale_id'] = 0;
        }
    }
    saveJsonFile(SERIALS_FILE, $rows);
}

function serialSaleError(array $item, array $product, string $warehouse): string
{
    if (empty($product['track_serial'])) {
        return '';
    }
    $serials = array_values($item['serials'] ?? []);
    if (count($serials) !== (int) ($item['quantity'] ?? 0) || !$serials) {
        return $product['name'] . ' needs one serial or IMEI for each piece.';
    }
    foreach ($serials as $serial) {
        $row = findSerialByValue($serial);
        if ($row === null || ($row['status'] ?? '') !== 'in_stock' || (int) $row['product_id'] !== (int) $product['id']) {
            return 'Serial ' . $serial . ' is not in stock.';
        }
        if ((string) ($row['warehouse'] ?? '') !== '' && strcasecmp((string) $row['warehouse'], $warehouse) !== 0) {
            return 'Serial ' . $serial . ' is in ' . $row['warehouse'] . ', not ' . $warehouse . '.';
        }
    }
    return '';
}

function lookupSaleCode(array $products, string $code): array
{
    $code = trim($code);
    $serial = findSerialByValue($code);
    if ($serial !== null && ($serial['status'] ?? '') === 'in_stock') {
        $product = findProductById($products, (int) $serial['product_id']);
        if ($product !== null) {
            return ['product' => $product, 'serial' => (string) $serial['serial'], 'error' => ''];
        }
    }
    if ($serial !== null && ($serial['status'] ?? '') === 'sold') {
        return ['product' => null, 'serial' => '', 'error' => 'Serial ' . $code . ' is already sold.'];
    }
    $product = $code !== '' ? findProductByCode($products, $code) : null;
    if ($product !== null && !empty($product['track_serial'])) {
        return ['product' => null, 'serial' => '', 'error' => $product['name'] . ' needs the IMEI or serial, not only the product code.'];
    }
    return ['product' => $product, 'serial' => '', 'error' => ''];
}
