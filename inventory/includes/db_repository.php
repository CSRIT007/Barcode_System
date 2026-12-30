<?php

require_once __DIR__ . '/db.php';

function dbTransact(callable $work): void
{
    $pdo = db();
    $own = !$pdo->inTransaction();
    if ($own) {
        $pdo->beginTransaction();
    }
    try {
        $work($pdo);
        if ($own) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($own && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function dbNextId(string $table): int
{
    $table = str_replace('`', '', $table);
    $stmt = db()->query('SELECT COALESCE(MAX(id), 0) + 1 FROM `' . $table . '`');
    return (int) $stmt->fetchColumn();
}

function dbAdjustStockDelta(int $productId, int $change, string $warehouse): ?array
{
    $pdo = db();
    $warehouse = trim($warehouse) !== '' ? $warehouse : 'Main';
    $ensure = $pdo->prepare(
        'INSERT INTO product_stock (product_id, warehouse, qty) VALUES (?, ?, 0)
         ON DUPLICATE KEY UPDATE product_id = product_id'
    );
    $ensure->execute([$productId, $warehouse]);

    if ($change < 0) {
        $stmt = $pdo->prepare(
            'UPDATE product_stock SET qty = qty + ?
             WHERE product_id = ? AND warehouse = ? AND qty >= ?'
        );
        $stmt->execute([$change, $productId, $warehouse, -$change]);
        if ($stmt->rowCount() < 1) {
            return null;
        }
    } elseif ($change > 0) {
        $stmt = $pdo->prepare(
            'UPDATE product_stock SET qty = qty + ? WHERE product_id = ? AND warehouse = ?'
        );
        $stmt->execute([$change, $productId, $warehouse]);
    }

    $whStmt = $pdo->prepare('SELECT qty FROM product_stock WHERE product_id = ? AND warehouse = ?');
    $whStmt->execute([$productId, $warehouse]);
    $warehouseQty = (int) $whStmt->fetchColumn();

    $sumStmt = $pdo->prepare('SELECT COALESCE(SUM(qty), 0) FROM product_stock WHERE product_id = ?');
    $sumStmt->execute([$productId]);
    $total = (int) $sumStmt->fetchColumn();
    $pdo->prepare('UPDATE products SET quantity = ? WHERE id = ?')->execute([$total, $productId]);

    return ['warehouse_qty' => $warehouseQty, 'total' => $total];
}

function dbInsertMovement(array $m): void
{
    $pdo = db();
    if (empty($m['id'])) {
        $m['id'] = dbNextId('stock_movements');
    }
    $known = [
        'id', 'product_id', 'product_code', 'product_name', 'type', 'change',
        'quantity_after', 'note', 'user', 'warehouse', 'created_at',
    ];
    $extra = [];
    foreach ($m as $k => $v) {
        if (!in_array($k, $known, true)) {
            $extra[$k] = $v;
        }
    }
    $stmt = $pdo->prepare(
        'INSERT INTO stock_movements (
            id, product_id, product_code, product_name, type, change_qty, quantity_after,
            note, user_name, warehouse, created_at, extra_json
         ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    $stmt->execute([
        (int) $m['id'],
        (int) ($m['product_id'] ?? 0) ?: null,
        (string) ($m['product_code'] ?? ''),
        (string) ($m['product_name'] ?? ''),
        (string) ($m['type'] ?? ''),
        (int) ($m['change'] ?? 0),
        (int) ($m['quantity_after'] ?? 0),
        (string) ($m['note'] ?? ''),
        (string) ($m['user'] ?? ''),
        $m['warehouse'] ?? null,
        $m['created_at'] ?? null,
        $extra ? dbJsonEncode($extra) : null,
    ]);
}

function dbInsertSale(array $sale): void
{
    $pdo = db();
    $knownSale = [
        'id', 'invoice_no', 'created_at', 'user', 'items', 'subtotal', 'discount_type',
        'discount_value', 'discount_amount', 'tax_rate', 'tax_amount', 'total',
        'payment_type', 'amount_paid', 'change_due', 'profit', 'customer_id',
        'customer_name', 'warehouse', 'shift_id', 'voided',
    ];
    $knownItem = ['product_id', 'code', 'name', 'price', 'cost', 'quantity', 'line_total'];
    $extra = [];
    foreach ($sale as $k => $v) {
        if (!in_array($k, $knownSale, true)) {
            $extra[$k] = $v;
        }
    }
    $sStmt = $pdo->prepare(
        'INSERT INTO sales (
            id, invoice_no, created_at, user_name, subtotal, discount_type, discount_value,
            discount_amount, tax_rate, tax_amount, total, payment_type, amount_paid, change_due,
            profit, customer_id, customer_name, warehouse, shift_id, voided, extra_json
         ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    $sStmt->execute([
        (int) $sale['id'],
        (string) $sale['invoice_no'],
        $sale['created_at'] ?? null,
        (string) ($sale['user'] ?? ''),
        (float) ($sale['subtotal'] ?? 0),
        (string) ($sale['discount_type'] ?? 'percent'),
        (float) ($sale['discount_value'] ?? 0),
        (float) ($sale['discount_amount'] ?? 0),
        (float) ($sale['tax_rate'] ?? 0),
        (float) ($sale['tax_amount'] ?? 0),
        (float) ($sale['total'] ?? 0),
        (string) ($sale['payment_type'] ?? 'cash'),
        (float) ($sale['amount_paid'] ?? 0),
        (float) ($sale['change_due'] ?? 0),
        array_key_exists('profit', $sale) ? (float) $sale['profit'] : null,
        !empty($sale['customer_id']) ? (int) $sale['customer_id'] : null,
        $sale['customer_name'] ?? null,
        $sale['warehouse'] ?? null,
        !empty($sale['shift_id']) ? (int) $sale['shift_id'] : null,
        !empty($sale['voided']) ? 1 : 0,
        $extra ? dbJsonEncode($extra) : null,
    ]);
    $iStmt = $pdo->prepare(
        'INSERT INTO sale_items (
            sale_id, line_no, product_id, code, name, price, cost, quantity, line_total, extra_json
         ) VALUES (?,?,?,?,?,?,?,?,?,?)'
    );
    foreach (array_values($sale['items'] ?? []) as $lineNo => $item) {
        $itemExtra = [];
        foreach ($item as $k => $v) {
            if (!in_array($k, $knownItem, true)) {
                $itemExtra[$k] = $v;
            }
        }
        $iStmt->execute([
            (int) $sale['id'],
            (int) $lineNo,
            (int) ($item['product_id'] ?? 0) ?: null,
            (string) ($item['code'] ?? ''),
            (string) ($item['name'] ?? ''),
            (float) ($item['price'] ?? 0),
            (float) ($item['cost'] ?? 0),
            (float) ($item['quantity'] ?? 0),
            (float) ($item['line_total'] ?? 0),
            $itemExtra ? dbJsonEncode($itemExtra) : null,
        ]);
    }
}

function dbReplaceDocTable(string $table, array $rows): void
{
    dbTransact(function (PDO $pdo) use ($table, $rows) {
        $safe = str_replace('`', '', $table);
        $pdo->exec('DELETE FROM `' . $safe . '`');
        $stmt = $pdo->prepare('INSERT INTO `' . $safe . '` (id, data_json) VALUES (?, ?)');
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $stmt->execute([$id, dbJsonEncode($row)]);
        }
    });
}

function dbLoadDocTable(string $table): array
{
    $stmt = db()->query('SELECT id, data_json FROM `' . str_replace('`', '', $table) . '` ORDER BY id');
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $data = dbJsonDecode($r['data_json'], null);
        if (is_array($data)) {
            $data['id'] = (int) $r['id'];
            $rows[] = $data;
        }
    }
    return $rows;
}

function dbLoadUsers(): array
{
    $stmt = db()->query('SELECT * FROM users ORDER BY id');
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $row = [
            'id' => (int) $r['id'],
            'username' => (string) $r['username'],
            'password_hash' => (string) $r['password_hash'],
            'role' => (string) $r['role'],
            'status' => (string) ($r['status'] ?: 'active'),
            'created_at' => (string) ($r['created_at'] ?? ''),
        ];
        $perms = dbJsonDecode($r['permissions_json'] ?? null, []);
        if (is_array($perms) && isset($perms['page_access']) && is_array($perms['page_access'])) {
            $row['page_access'] = $perms['page_access'];
            $legacy = $perms['legacy'] ?? [];
            if (is_array($legacy) && $legacy) {
                $row['permissions'] = array_values($legacy);
            }
        } elseif (is_array($perms) && $perms) {
            $row['permissions'] = array_values($perms);
        }
        $rows[] = $row;
    }
    return $rows;
}

function dbSaveUsers(array $users): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM users');
        $stmt = $pdo->prepare(
            'INSERT INTO users (id, username, password_hash, role, status, permissions_json, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($users as $u) {
            $stmt->execute([
                (int) $u['id'],
                (string) $u['username'],
                (string) $u['password_hash'],
                (string) ($u['role'] ?? 'staff'),
                (string) ($u['status'] ?? 'active'),
                dbJsonEncode([
                    'legacy' => array_values($u['permissions'] ?? []),
                    'page_access' => is_array($u['page_access'] ?? null) ? $u['page_access'] : [],
                ]),
                $u['created_at'] ?? null,
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function dbLoadSettings(): array
{
    $defaults = [
        'tax_rate' => 0,
        'company_name' => 'Smile Group Co., Ltd.',
        'department' => 'Inventory Warehouse',
    ];
    $stmt = db()->query('SELECT setting_key, setting_value FROM settings');
    $out = $defaults;
    foreach ($stmt->fetchAll() as $r) {
        $key = (string) $r['setting_key'];
        $val = (string) $r['setting_value'];
        if ($key === 'tax_rate') {
            $out[$key] = (float) $val;
        } else {
            $out[$key] = $val;
        }
    }
    return $out;
}

function dbSaveSettings(array $settings): void
{
    $stmt = db()->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    foreach ($settings as $key => $value) {
        if (!is_scalar($value)) {
            continue;
        }
        $stmt->execute([(string) $key, (string) $value]);
    }
}

function dbLoadCategories(): array
{
    $stmt = db()->query('SELECT * FROM categories ORDER BY id');
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = [
            'id' => (int) $r['id'],
            'name' => (string) $r['name'],
            'created_at' => (string) ($r['created_at'] ?? ''),
            'updated_at' => (string) ($r['updated_at'] ?? ''),
            'updated_by' => (string) ($r['updated_by'] ?? ''),
        ];
    }
    return $rows;
}

function dbSaveCategories(array $records): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM categories');
        $stmt = $pdo->prepare(
            'INSERT INTO categories (id, name, created_at, updated_at, updated_by) VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($records as $r) {
            $stmt->execute([
                (int) $r['id'],
                (string) $r['name'],
                $r['created_at'] ?? null,
                $r['updated_at'] ?? null,
                $r['updated_by'] ?? null,
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function dbLoadWarehouses(): array
{
    $stmt = db()->query('SELECT id, name FROM warehouses ORDER BY id');
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = ['id' => (int) $r['id'], 'name' => (string) $r['name']];
    }
    return $rows;
}

function dbSaveWarehouses(array $rows): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM warehouses');
        $stmt = $pdo->prepare('INSERT INTO warehouses (id, name) VALUES (?, ?)');
        foreach ($rows as $r) {
            $stmt->execute([(int) $r['id'], (string) $r['name']]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function dbLoadSuppliers(): array
{
    $stmt = db()->query('SELECT * FROM suppliers ORDER BY id');
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = [
            'id' => (int) $r['id'],
            'name' => (string) $r['name'],
            'phone' => (string) ($r['phone'] ?? ''),
            'note' => (string) ($r['note'] ?? ''),
            'created_at' => (string) ($r['created_at'] ?? ''),
        ];
    }
    return $rows;
}

function dbSaveSuppliers(array $rows): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM suppliers');
        $stmt = $pdo->prepare(
            'INSERT INTO suppliers (id, name, phone, note, created_at) VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($rows as $r) {
            $stmt->execute([
                (int) $r['id'],
                (string) $r['name'],
                (string) ($r['phone'] ?? ''),
                (string) ($r['note'] ?? ''),
                $r['created_at'] ?? null,
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function dbLoadCustomers(): array
{
    $stmt = db()->query('SELECT * FROM customers ORDER BY id');
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $row = [
            'id' => (int) $r['id'],
            'name' => (string) $r['name'],
            'gender' => (string) ($r['gender'] ?? ''),
            'phone' => (string) ($r['phone'] ?? ''),
            'address' => (string) ($r['address'] ?? ''),
            'status' => (string) ($r['status'] ?: 'active'),
            'created_at' => (string) ($r['created_at'] ?? ''),
        ];
        if (!empty($r['created_by'])) {
            $row['created_by'] = (string) $r['created_by'];
        }
        $rows[] = $row;
    }
    return $rows;
}

function dbSaveCustomers(array $rows): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM customers');
        $stmt = $pdo->prepare(
            'INSERT INTO customers (id, name, gender, phone, address, status, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($rows as $r) {
            $stmt->execute([
                (int) $r['id'],
                (string) $r['name'],
                (string) ($r['gender'] ?? ''),
                (string) ($r['phone'] ?? ''),
                (string) ($r['address'] ?? ''),
                (string) ($r['status'] ?? 'active'),
                $r['created_by'] ?? null,
                $r['created_at'] ?? null,
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function dbLoadProducts(): array
{
    $pdo = db();
    $products = [];
    foreach ($pdo->query('SELECT * FROM products ORDER BY id') as $r) {
        $extra = dbJsonDecode($r['extra_json'] ?? null, []);
        if (!is_array($extra)) {
            $extra = [];
        }
        $product = array_merge($extra, [
            'id' => (int) $r['id'],
            'code' => (string) $r['code'],
            'name' => (string) $r['name'],
            'category' => (string) $r['category'],
            'model' => (string) ($r['model'] ?? ''),
            'unit' => (string) ($r['unit'] ?: 'pcs'),
            'cost' => (float) $r['cost'],
            'price' => (float) $r['price'],
            'quantity' => (int) $r['quantity'],
            'reorder_level' => (int) $r['reorder_level'],
            'supplier' => (string) ($r['supplier'] ?? ''),
            'description' => (string) ($r['description'] ?? ''),
            'retail_barcode' => (string) ($r['retail_barcode'] ?? ''),
            'expiry_date' => (string) ($r['expiry_date'] ?? ''),
            'warehouse' => (string) ($r['warehouse'] ?: 'Main'),
            'pieces_per_box' => (int) $r['pieces_per_box'],
            'box_price' => (float) $r['box_price'],
            'track_serial' => (bool) $r['track_serial'],
            'created_at' => (string) ($r['created_at'] ?? ''),
            'stock' => [],
        ]);
        if ($product['expiry_date'] === '') {
            unset($product['expiry_date']);
        }
        $products[(int) $r['id']] = $product;
    }
    $stockStmt = $pdo->query('SELECT product_id, warehouse, qty FROM product_stock');
    foreach ($stockStmt->fetchAll() as $s) {
        $pid = (int) $s['product_id'];
        if (!isset($products[$pid])) {
            continue;
        }
        $products[$pid]['stock'][(string) $s['warehouse']] = (int) $s['qty'];
    }
    return array_values($products);
}

function dbSaveProducts(array $products): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM product_stock');
        $pdo->exec('DELETE FROM products');
        $pStmt = $pdo->prepare(
            'INSERT INTO products (
                id, code, name, category, model, unit, cost, price, quantity, reorder_level,
                supplier, description, retail_barcode, expiry_date, warehouse, pieces_per_box,
                box_price, track_serial, created_at, extra_json
             ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $sStmt = $pdo->prepare('INSERT INTO product_stock (product_id, warehouse, qty) VALUES (?, ?, ?)');
        $known = [
            'id', 'code', 'name', 'category', 'model', 'unit', 'cost', 'price', 'quantity',
            'reorder_level', 'supplier', 'description', 'retail_barcode', 'expiry_date',
            'warehouse', 'pieces_per_box', 'box_price', 'track_serial', 'created_at', 'stock',
        ];
        foreach ($products as $p) {
            $extra = [];
            foreach ($p as $k => $v) {
                if (!in_array($k, $known, true)) {
                    $extra[$k] = $v;
                }
            }
            $expiry = trim((string) ($p['expiry_date'] ?? ''));
            $pStmt->execute([
                (int) $p['id'],
                (string) $p['code'],
                (string) $p['name'],
                (string) ($p['category'] ?? ''),
                (string) ($p['model'] ?? ''),
                (string) ($p['unit'] ?? 'pcs'),
                (float) ($p['cost'] ?? 0),
                (float) ($p['price'] ?? 0),
                (int) ($p['quantity'] ?? 0),
                (int) ($p['reorder_level'] ?? 5),
                (string) ($p['supplier'] ?? ''),
                (string) ($p['description'] ?? ''),
                (string) ($p['retail_barcode'] ?? ''),
                $expiry !== '' ? $expiry : null,
                (string) ($p['warehouse'] ?? 'Main'),
                (int) ($p['pieces_per_box'] ?? 0),
                (float) ($p['box_price'] ?? 0),
                !empty($p['track_serial']) ? 1 : 0,
                $p['created_at'] ?? null,
                $extra ? dbJsonEncode($extra) : null,
            ]);
            $stock = is_array($p['stock'] ?? null) ? $p['stock'] : [];
            foreach ($stock as $wh => $qty) {
                $sStmt->execute([(int) $p['id'], (string) $wh, (int) $qty]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function dbLoadMovements(): array
{
    $stmt = db()->query('SELECT * FROM stock_movements ORDER BY id');
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $extra = dbJsonDecode($r['extra_json'] ?? null, []);
        if (!is_array($extra)) {
            $extra = [];
        }
        $row = array_merge($extra, [
            'id' => (int) $r['id'],
            'product_id' => (int) ($r['product_id'] ?? 0),
            'product_code' => (string) ($r['product_code'] ?? ''),
            'product_name' => (string) ($r['product_name'] ?? ''),
            'type' => (string) $r['type'],
            'change' => (int) $r['change_qty'],
            'quantity_after' => (int) $r['quantity_after'],
            'note' => (string) ($r['note'] ?? ''),
            'user' => (string) ($r['user_name'] ?? ''),
            'created_at' => (string) ($r['created_at'] ?? ''),
        ]);
        if (!empty($r['warehouse'])) {
            $row['warehouse'] = (string) $r['warehouse'];
        }
        $rows[] = $row;
    }
    return $rows;
}

function dbSaveMovements(array $movements): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM stock_movements');
        $stmt = $pdo->prepare(
            'INSERT INTO stock_movements (
                id, product_id, product_code, product_name, type, change_qty, quantity_after,
                note, user_name, warehouse, created_at, extra_json
             ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $known = [
            'id', 'product_id', 'product_code', 'product_name', 'type', 'change',
            'quantity_after', 'note', 'user', 'warehouse', 'created_at',
        ];
        foreach ($movements as $m) {
            $extra = [];
            foreach ($m as $k => $v) {
                if (!in_array($k, $known, true)) {
                    $extra[$k] = $v;
                }
            }
            $stmt->execute([
                (int) $m['id'],
                (int) ($m['product_id'] ?? 0) ?: null,
                (string) ($m['product_code'] ?? ''),
                (string) ($m['product_name'] ?? ''),
                (string) ($m['type'] ?? ''),
                (int) ($m['change'] ?? 0),
                (int) ($m['quantity_after'] ?? 0),
                (string) ($m['note'] ?? ''),
                (string) ($m['user'] ?? ''),
                $m['warehouse'] ?? null,
                $m['created_at'] ?? null,
                $extra ? dbJsonEncode($extra) : null,
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function dbLoadSales(): array
{
    $pdo = db();
    $sales = [];
    foreach ($pdo->query('SELECT * FROM sales ORDER BY id') as $r) {
        $extra = dbJsonDecode($r['extra_json'] ?? null, []);
        if (!is_array($extra)) {
            $extra = [];
        }
        $sale = array_merge($extra, [
            'id' => (int) $r['id'],
            'invoice_no' => (string) $r['invoice_no'],
            'created_at' => (string) ($r['created_at'] ?? ''),
            'user' => (string) ($r['user_name'] ?? ''),
            'items' => [],
            'subtotal' => (float) $r['subtotal'],
            'discount_type' => (string) ($r['discount_type'] ?? 'percent'),
            'discount_value' => (float) $r['discount_value'],
            'discount_amount' => (float) $r['discount_amount'],
            'tax_rate' => (float) $r['tax_rate'],
            'tax_amount' => (float) $r['tax_amount'],
            'total' => (float) $r['total'],
            'payment_type' => (string) ($r['payment_type'] ?? 'cash'),
            'amount_paid' => (float) $r['amount_paid'],
            'change_due' => (float) $r['change_due'],
        ]);
        if ($r['profit'] !== null) {
            $sale['profit'] = (float) $r['profit'];
        }
        if (!empty($r['customer_id'])) {
            $sale['customer_id'] = (int) $r['customer_id'];
        }
        if (!empty($r['customer_name'])) {
            $sale['customer_name'] = (string) $r['customer_name'];
        }
        if (!empty($r['warehouse'])) {
            $sale['warehouse'] = (string) $r['warehouse'];
        }
        if (!empty($r['shift_id'])) {
            $sale['shift_id'] = (int) $r['shift_id'];
        }
        if (!empty($r['voided'])) {
            $sale['voided'] = true;
        }
        $sales[(int) $r['id']] = $sale;
    }
    $itemStmt = $pdo->query('SELECT * FROM sale_items ORDER BY sale_id, line_no, id');
    foreach ($itemStmt->fetchAll() as $it) {
        $sid = (int) $it['sale_id'];
        if (!isset($sales[$sid])) {
            continue;
        }
        $extra = dbJsonDecode($it['extra_json'] ?? null, []);
        if (!is_array($extra)) {
            $extra = [];
        }
        $item = array_merge($extra, [
            'product_id' => (int) ($it['product_id'] ?? 0),
            'code' => (string) ($it['code'] ?? ''),
            'name' => (string) ($it['name'] ?? ''),
            'price' => (float) $it['price'],
            'cost' => (float) $it['cost'],
            'quantity' => (float) $it['quantity'] == (int) $it['quantity']
                ? (int) $it['quantity']
                : (float) $it['quantity'],
            'line_total' => (float) $it['line_total'],
        ]);
        $sales[$sid]['items'][] = $item;
    }
    return array_values($sales);
}

function dbSaveSales(array $sales): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM sale_items');
        $pdo->exec('DELETE FROM sales');
        $sStmt = $pdo->prepare(
            'INSERT INTO sales (
                id, invoice_no, created_at, user_name, subtotal, discount_type, discount_value,
                discount_amount, tax_rate, tax_amount, total, payment_type, amount_paid, change_due,
                profit, customer_id, customer_name, warehouse, shift_id, voided, extra_json
             ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $iStmt = $pdo->prepare(
            'INSERT INTO sale_items (
                sale_id, line_no, product_id, code, name, price, cost, quantity, line_total, extra_json
             ) VALUES (?,?,?,?,?,?,?,?,?,?)'
        );
        $knownSale = [
            'id', 'invoice_no', 'created_at', 'user', 'items', 'subtotal', 'discount_type',
            'discount_value', 'discount_amount', 'tax_rate', 'tax_amount', 'total',
            'payment_type', 'amount_paid', 'change_due', 'profit', 'customer_id',
            'customer_name', 'warehouse', 'shift_id', 'voided',
        ];
        $knownItem = ['product_id', 'code', 'name', 'price', 'cost', 'quantity', 'line_total'];
        foreach ($sales as $sale) {
            $extra = [];
            foreach ($sale as $k => $v) {
                if (!in_array($k, $knownSale, true)) {
                    $extra[$k] = $v;
                }
            }
            $sStmt->execute([
                (int) $sale['id'],
                (string) $sale['invoice_no'],
                $sale['created_at'] ?? null,
                (string) ($sale['user'] ?? ''),
                (float) ($sale['subtotal'] ?? 0),
                (string) ($sale['discount_type'] ?? 'percent'),
                (float) ($sale['discount_value'] ?? 0),
                (float) ($sale['discount_amount'] ?? 0),
                (float) ($sale['tax_rate'] ?? 0),
                (float) ($sale['tax_amount'] ?? 0),
                (float) ($sale['total'] ?? 0),
                (string) ($sale['payment_type'] ?? 'cash'),
                (float) ($sale['amount_paid'] ?? 0),
                (float) ($sale['change_due'] ?? 0),
                array_key_exists('profit', $sale) ? (float) $sale['profit'] : null,
                !empty($sale['customer_id']) ? (int) $sale['customer_id'] : null,
                $sale['customer_name'] ?? null,
                $sale['warehouse'] ?? null,
                !empty($sale['shift_id']) ? (int) $sale['shift_id'] : null,
                !empty($sale['voided']) ? 1 : 0,
                $extra ? dbJsonEncode($extra) : null,
            ]);
            foreach (array_values($sale['items'] ?? []) as $lineNo => $item) {
                $itemExtra = [];
                foreach ($item as $k => $v) {
                    if (!in_array($k, $knownItem, true)) {
                        $itemExtra[$k] = $v;
                    }
                }
                $iStmt->execute([
                    (int) $sale['id'],
                    (int) $lineNo,
                    (int) ($item['product_id'] ?? 0) ?: null,
                    (string) ($item['code'] ?? ''),
                    (string) ($item['name'] ?? ''),
                    (float) ($item['price'] ?? 0),
                    (float) ($item['cost'] ?? 0),
                    (float) ($item['quantity'] ?? 0),
                    (float) ($item['line_total'] ?? 0),
                    $itemExtra ? dbJsonEncode($itemExtra) : null,
                ]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function dbLoadReturns(): array
{
    $stmt = db()->query('SELECT id, data_json FROM returns_hdr ORDER BY id');
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $data = dbJsonDecode($r['data_json'], null);
        if (is_array($data)) {
            $data['id'] = (int) $r['id'];
            $rows[] = $data;
        }
    }
    return $rows;
}

function dbSaveReturns(array $rows): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM returns_hdr');
        $stmt = $pdo->prepare(
            'INSERT INTO returns_hdr (
                id, return_no, sale_id, invoice_no, created_at, user_name, warehouse,
                refund, payment_type, shift_id, data_json
             ) VALUES (?,?,?,?,?,?,?,?,?,?,?)'
        );
        foreach ($rows as $r) {
            $stmt->execute([
                (int) $r['id'],
                $r['return_no'] ?? null,
                isset($r['sale_id']) ? (int) $r['sale_id'] : null,
                $r['invoice_no'] ?? null,
                $r['created_at'] ?? null,
                $r['user'] ?? null,
                $r['warehouse'] ?? null,
                (float) ($r['refund'] ?? 0),
                $r['payment_type'] ?? null,
                isset($r['shift_id']) ? (int) $r['shift_id'] : null,
                dbJsonEncode($r),
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function dbEnsureExpenseColumns(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $need = [
        'updated_at' => 'ALTER TABLE expenses ADD COLUMN updated_at DATETIME NULL AFTER created_at',
        'payment_type' => 'ALTER TABLE expenses ADD COLUMN payment_type VARCHAR(20) NULL AFTER note',
        'shift_id' => 'ALTER TABLE expenses ADD COLUMN shift_id INT UNSIGNED NULL AFTER payment_type',
    ];
    foreach ($need as $col => $sql) {
        $exists = db()->query("SHOW COLUMNS FROM expenses LIKE " . db()->quote($col))->fetch();
        if (!$exists) {
            db()->exec($sql);
        }
    }
}

function dbEnsureExpenseUpdatedAt(): void
{
    dbEnsureExpenseColumns();
}

function dbLoadExpenses(): array
{
    dbEnsureExpenseColumns();
    $stmt = db()->query('SELECT * FROM expenses ORDER BY id');
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = [
            'id' => (int) $r['id'],
            'spent_on' => (string) ($r['spent_on'] ?? ''),
            'category' => (string) ($r['category'] ?? ''),
            'amount' => (float) $r['amount'],
            'note' => (string) ($r['note'] ?? ''),
            'payment_type' => (string) ($r['payment_type'] ?? ''),
            'shift_id' => (int) ($r['shift_id'] ?? 0),
            'created_at' => (string) ($r['created_at'] ?? ''),
            'updated_at' => (string) ($r['updated_at'] ?? ''),
            'user' => (string) ($r['user_name'] ?? ''),
            'counter' => (string) ($r['counter_name'] ?? ''),
        ];
    }
    return $rows;
}

function dbSaveExpenses(array $rows): void
{
    dbEnsureExpenseColumns();
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM expenses');
        $stmt = $pdo->prepare(
            'INSERT INTO expenses (id, spent_on, category, amount, note, payment_type, shift_id, created_at, updated_at, user_name, counter_name)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)'
        );
        foreach ($rows as $r) {
            $updated = trim((string) ($r['updated_at'] ?? ''));
            if ($updated === '') {
                $updated = trim((string) ($r['created_at'] ?? ''));
            }
            $payment = strtolower(trim((string) ($r['payment_type'] ?? '')));
            $stmt->execute([
                (int) $r['id'],
                (string) ($r['spent_on'] ?? ''),
                (string) ($r['category'] ?? ''),
                (float) ($r['amount'] ?? 0),
                (string) ($r['note'] ?? ''),
                $payment !== '' ? $payment : null,
                !empty($r['shift_id']) ? (int) $r['shift_id'] : null,
                $r['created_at'] ?? null,
                $updated !== '' ? $updated : null,
                (string) ($r['user'] ?? ''),
                (string) ($r['counter'] ?? ''),
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function dbLoadActivity(): array
{
    $stmt = db()->query('SELECT * FROM activity ORDER BY id');
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = [
            'id' => (int) $r['id'],
            'created_at' => (string) ($r['created_at'] ?? ''),
            'user' => (string) ($r['user_name'] ?? ''),
            'counter' => (string) ($r['counter_name'] ?? ''),
            'action' => (string) ($r['action'] ?? ''),
            'detail' => (string) ($r['detail'] ?? ''),
        ];
    }
    return $rows;
}

function dbSaveActivity(array $rows): void
{
    dbTransact(function (PDO $pdo) use ($rows) {
        $pdo->exec('DELETE FROM activity');
        $stmt = $pdo->prepare(
            'INSERT INTO activity (id, created_at, user_name, counter_name, action, detail)
             VALUES (?,?,?,?,?,?)'
        );
        foreach ($rows as $r) {
            $stmt->execute([
                (int) $r['id'],
                $r['created_at'] ?? null,
                (string) ($r['user'] ?? ''),
                (string) ($r['counter'] ?? ''),
                (string) ($r['action'] ?? ''),
                (string) ($r['detail'] ?? ''),
            ]);
        }
    });
}

function dbExportSqlDump(string $destFile): bool
{
    $pdo = db();
    $tables = [
        'users', 'settings', 'categories', 'warehouses', 'suppliers', 'products', 'product_stock',
        'customers', 'sales', 'sale_items', 'stock_movements', 'returns_hdr', 'expenses',
        'activity', 'serials', 'orders', 'purchases', 'shifts', 'stocktakes',
    ];
    $out = "-- Smile Barcode backup " . date('Y-m-d H:i:s') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
    foreach ($tables as $table) {
        try {
            $rows = $pdo->query('SELECT * FROM `' . $table . '`')->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            continue;
        }
        $out .= 'DELETE FROM `' . $table . "`;\n";
        foreach ($rows as $row) {
            $cols = array_keys($row);
            $vals = array_map(function ($v) use ($pdo) {
                if ($v === null) {
                    return 'NULL';
                }
                return $pdo->quote((string) $v);
            }, array_values($row));
            $out .= 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', $vals) . ");\n";
        }
        $out .= "\n";
    }
    $out .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return file_put_contents($destFile, $out) !== false;
}
