<?php
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';
requirePage('products', 'edit');

$result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $file = $_FILES['file'] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        flash('Choose a CSV or Excel file to import.', 'error');
        header('Location: import.php');
        exit;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        flash('The file could not be uploaded.', 'error');
        header('Location: import.php');
        exit;
    }
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ['csv', 'xls', 'xlsx'], true)) {
        flash('Upload a .csv, .xls, or .xlsx file.', 'error');
        header('Location: import.php');
        exit;
    }
    $result = importProducts($file['tmp_name'], $file['name']);
    if ($result['created'] || $result['updated']) {
        flash($result['created'] . ' product(s) added, ' . $result['updated'] . ' updated.');
    } elseif (!$result['errors']) {
        flash('Nothing was imported.', 'error');
    }
}

$pageTitle = 'Import Products';
require __DIR__ . '/includes/layout_top.php';
?>

<div class="card" style="max-width:720px;">
    <h2 style="margin-top:0;">Import Products</h2>
    <p style="color:var(--muted);">Upload a CSV or the Excel file from Export. A matching product code is updated. A new name without a matching code is added. Quantity changes are written to the movement log.</p>
    <p style="color:var(--muted);">Columns: CODE, NAME, CATEGORY, SALE PRICE, PURCHASE PRICE, QUANTITY, UNIT, MODEL, SUPPLIER, REORDER LEVEL.</p>

    <?php if ($result && $result['errors']): ?>
        <div class="errors">
            <ul style="margin:0; padding-left:18px;">
                <?php foreach ($result['errors'] as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="stack">
        <label for="file">File</label>
        <input type="file" id="file" name="file" accept=".csv,.xls,.xlsx" required>
        <div class="toolbar" style="margin-top:16px;">
            <button class="btn btn-primary" type="submit">Import</button>
            <a class="btn btn-outline" href="index.php">Back</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
