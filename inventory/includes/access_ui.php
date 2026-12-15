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

function renderAccessChips(array $user): void
{
    if (($user['role'] ?? '') === 'admin') {
        echo '<span class="chip">All pages</span>';
        return;
    }
    $access = userPageAccess($user);
    if (!$access) {
        echo '<span style="color:var(--muted); font-size:0.85em;">No pages</span>';
        return;
    }
    $catalog = pageAccessCatalog();
    foreach ($access as $page => $actions) {
        $label = $catalog[$page]['label'] ?? $page;
        echo '<span class="chip">' . e($label) . '<span class="dots">';
        foreach (['view', 'edit', 'delete'] as $action) {
            $on = in_array($action, $actions, true) ? ' on-' . $action : '';
            echo '<i class="' . $on . '" title="' . e($action) . '"></i>';
        }
        echo '</span></span>';
    }
}
