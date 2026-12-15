<?php

function renderPageAccessGrid(array $current): void
{
    $actions = pageAccessActions();
    ?>
    <div class="access-panel" id="permissions-block">
        <h3>Page access</h3>
        <p class="lead">Tick what this staff user may <strong>View</strong>, <strong>Add / Edit</strong>, or <strong>Delete</strong>. View shows the page in the menu. User accounts stay Admin-only.</p>
        <table class="access-grid">
            <thead>
                <tr>
                    <th>Page</th>
                    <?php foreach ($actions as $label): ?>
                        <th class="center"><?= e($label) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach (pageAccessCatalog() as $page => $meta): ?>
                <tr>
                    <td class="page-name"><?= e($meta['label']) ?></td>
                    <?php foreach ($actions as $action => $label): ?>
                        <td class="center">
                            <?php if (in_array($action, $meta['actions'], true)): ?>
                                <label class="perm-check">
                                    <input type="checkbox" class="access-check" data-page="<?= e($page) ?>" data-action="<?= e($action) ?>"
                                        name="page_access[<?= e($page) ?>][]" value="<?= e($action) ?>"
                                        <?= in_array($action, $current[$page] ?? [], true) ? 'checked' : '' ?>>
                                </label>
                            <?php else: ?>
                                <span class="perm-na">—</span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <script>
    (function () {
        var role = document.getElementById('role');
        var block = document.getElementById('permissions-block');
        function reflect() {
            if (!role || !block) return;
            block.style.display = role.value === 'admin' ? 'none' : 'block';
        }
        if (role) role.addEventListener('change', reflect);
        reflect();
        document.querySelectorAll('.access-check').forEach(function (box) {
            box.addEventListener('change', function () {
                if ((box.dataset.action === 'edit' || box.dataset.action === 'delete') && box.checked) {
                    var view = document.querySelector('.access-check[data-page="' + box.dataset.page + '"][data-action="view"]');
                    if (view) view.checked = true;
                }
                if (box.dataset.action === 'view' && !box.checked) {
                    document.querySelectorAll('.access-check[data-page="' + box.dataset.page + '"]').forEach(function (other) {
                        if (other !== box) other.checked = false;
                    });
                }
            });
        });
    })();
    </script>
    <?php
}

function renderAccessChips(array $user, int $limit = 0): void
{
    if (($user['role'] ?? '') === 'admin') {
        echo '<span class="chip chip-all">All pages</span>';
        return;
    }
    $access = userPageAccess($user);
    if (!$access) {
        echo '<span class="chip-empty">No pages</span>';
        return;
    }
    $catalog = pageAccessCatalog();
    $total = count($access);
    $shown = 0;
    foreach ($access as $page => $actions) {
        if ($limit > 0 && $shown >= $limit) {
            break;
        }
        $label = $catalog[$page]['label'] ?? $page;
        $short = [
            'Products & Categories' => 'Products',
            'Suppliers & Warehouses' => 'Suppliers',
            'Stock Count & Scan' => 'Stock count',
            'Users (accounts)' => 'Users',
        ];
        $label = $short[$label] ?? $label;
        echo '<span class="chip">' . e($label) . '<span class="dots">';
        foreach (['view', 'edit', 'delete'] as $action) {
            $on = in_array($action, $actions, true) ? ' on-' . $action : '';
            echo '<i class="' . $on . '" title="' . e($action) . '"></i>';
        }
        echo '</span></span>';
        $shown++;
    }
    if ($limit > 0 && $total > $limit) {
        echo '<span class="chip chip-more">+' . ($total - $limit) . '</span>';
    }
}
