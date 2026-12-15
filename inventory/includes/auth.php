<?php
// Session-based login with roles. Accounts are stored in data/users.json
// (password_hash()ed, never plaintext).

define('USERS_FILE', dataDir() . '/users.json');

function roleOptions(): array
{
    return ['admin' => 'Admin', 'staff' => 'Staff'];
}

function roleLabel(string $role): string
{
    return roleOptions()[$role] ?? ucfirst($role);
}

function pageAccessCatalog(): array
{
    return [
        'dashboard' => [
            'label' => 'Dashboard',
            'actions' => ['view'],
            'nav' => true,
        ],
        'products' => [
            'label' => 'Products & Categories',
            'actions' => ['view', 'edit', 'delete'],
            'nav' => true,
        ],
        'customers' => [
            'label' => 'Customers',
            'actions' => ['view', 'edit', 'delete'],
            'nav' => true,
        ],
        'suppliers' => [
            'label' => 'Suppliers & Warehouses',
            'actions' => ['view', 'edit', 'delete'],
            'nav' => true,
        ],
        'sale' => [
            'label' => 'Sale & Return',
            'actions' => ['view', 'edit', 'delete'],
            'nav' => true,
        ],
        'receive' => [
            'label' => 'Receive',
            'actions' => ['view', 'edit'],
            'nav' => true,
        ],
        'stocktake' => [
            'label' => 'Stock Count & Scan',
            'actions' => ['view', 'edit'],
            'nav' => true,
        ],
        'shift' => [
            'label' => 'Cash Shift',
            'actions' => ['view', 'edit'],
            'nav' => true,
        ],
        'reports' => [
            'label' => 'Reports',
            'actions' => ['view'],
            'nav' => true,
        ],
        'movements' => [
            'label' => 'Movements',
            'actions' => ['view'],
            'nav' => true,
        ],
        'expenses' => [
            'label' => 'Expenses',
            'actions' => ['view', 'edit', 'delete'],
            'nav' => true,
        ],
        'settings' => [
            'label' => 'Settings',
            'actions' => ['view', 'edit'],
            'nav' => true,
        ],
        'users' => [
            'label' => 'Users (accounts)',
            'actions' => ['view', 'edit', 'delete'],
            'nav' => false,
        ],
    ];
}

function pageAccessActions(): array
{
    return ['view' => 'View', 'edit' => 'Add / Edit', 'delete' => 'Delete'];
}

function defaultStaffPageAccess(): array
{
    return [
        'dashboard' => ['view'],
        'sale' => ['view', 'edit'],
        'stocktake' => ['view', 'edit'],
        'shift' => ['view', 'edit'],
        'movements' => ['view'],
    ];
}

function normalizePageAccess($raw, array $legacyPermissions = []): array
{
    $catalog = pageAccessCatalog();
    $out = [];
    if (is_array($raw)) {
        foreach ($catalog as $page => $meta) {
            $allowed = array_values(array_intersect((array) ($raw[$page] ?? []), $meta['actions']));
            if ($allowed) {
                $out[$page] = $allowed;
            }
        }
    }
    if ($out) {
        foreach ($out as $page => $actions) {
            if (in_array('edit', $actions, true) || in_array('delete', $actions, true)) {
                if (!in_array('view', $actions, true) && in_array('view', $catalog[$page]['actions'], true)) {
                    array_unshift($out[$page], 'view');
                    $out[$page] = array_values(array_unique($out[$page]));
                }
            }
        }
        return $out;
    }

    $legacy = array_values(array_intersect((array) $legacyPermissions, ['manage_products', 'view_reports']));
    $mapped = defaultStaffPageAccess();
    if (in_array('manage_products', $legacy, true)) {
        $mapped['products'] = ['view', 'edit', 'delete'];
        $mapped['customers'] = ['view', 'edit', 'delete'];
        $mapped['suppliers'] = ['view', 'edit', 'delete'];
        $mapped['receive'] = ['view', 'edit'];
    }
    if (in_array('view_reports', $legacy, true)) {
        $mapped['reports'] = ['view'];
    }
    return $mapped;
}

function pageAccessFromPost(array $post): array
{
    $posted = $post['page_access'] ?? [];
    if (!is_array($posted)) {
        $posted = [];
    }
    return normalizePageAccess($posted, []);
}

function userPageAccess(array $user): array
{
    return normalizePageAccess($user['page_access'] ?? [], $user['permissions'] ?? []);
}

function userHasPage(string $page, string $action = 'view'): bool
{
    if (isAdmin()) {
        return true;
    }
    $access = $_SESSION['auth_page_access'] ?? [];
    return in_array($action, (array) ($access[$page] ?? []), true);
}

function canViewPage(string $page): bool
{
    return userHasPage($page, 'view');
}

function requirePage(string $page, string $action = 'view'): void
{
    requireLogin();
    if (!userHasPage($page, $action)) {
        flash('You do not have permission to access that page.', 'error');
        $home = canViewPage('dashboard') ? 'index.php' : (canViewPage('sale') ? 'sale.php' : 'logout.php');
        if ($page === 'dashboard' && $home === 'index.php') {
            $home = 'logout.php';
        }
        header('Location: ' . $home);
        exit;
    }
}

function requirePageOrFail(string $page, string $action = 'view'): void
{
    requireLoginOrFail();
    if (!userHasPage($page, $action)) {
        http_response_code(403);
        header('Content-Type: text/plain');
        echo 'Forbidden. You do not have permission to do that.';
        exit;
    }
}

function permissionKeyAliases(): array
{
    return [
        'manage_products' => ['products', 'edit'],
        'view_reports' => ['reports', 'view'],
    ];
}

// Extra rights kept for older accounts. New grants use the page-access matrix.
function permissionOptions(): array
{
    $opts = [
        'manage_products' => 'Manage Products (add / edit / delete)',
        'view_reports' => 'View Reports & Export',
    ];
    foreach (pageAccessCatalog() as $page => $meta) {
        foreach ($meta['actions'] as $action) {
            $opts[$page . '.' . $action] = $meta['label'] . ' — ' . (pageAccessActions()[$action] ?? $action);
        }
    }
    return $opts;
}

function userPermissions(array $user): array
{
    $legacy = array_values(array_intersect((array) ($user['permissions'] ?? []), ['manage_products', 'view_reports']));
    $access = userPageAccess($user);
    $out = $legacy;
    foreach ($access as $page => $actions) {
        foreach ($actions as $action) {
            $out[] = $page . '.' . $action;
        }
    }
    if (!empty($access['products']) && array_intersect($access['products'], ['edit', 'delete'])) {
        $out[] = 'manage_products';
    }
    if (!empty($access['reports']) && in_array('view', $access['reports'], true)) {
        $out[] = 'view_reports';
    }
    return array_values(array_unique($out));
}

function seedFirstAdmin(): array
{
    $plain = bin2hex(random_bytes(8));
    $dir = dirname(USERS_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $note = $dir . '/FIRST_ADMIN.txt';
    file_put_contents(
        $note,
        "First admin login (delete this file after you change the password)\n"
        . "username: admin\n"
        . "password: {$plain}\n"
    );
    return [[
        'id' => 1,
        'username' => 'admin',
        'password_hash' => password_hash($plain, PASSWORD_DEFAULT),
        'role' => 'admin',
        'status' => 'active',
        'created_at' => date('Y-m-d H:i:s'),
    ]];
}

function loadUsers(): array
{
    if (function_exists('dbReady') && dbReady()) {
        $rows = dbLoadUsers();
        if ($rows) {
            return $rows;
        }
        $seed = seedFirstAdmin();
        saveUsers($seed);
        return $seed;
    }
    if (!file_exists(USERS_FILE)) {
        $seed = seedFirstAdmin();
        saveUsers($seed);
        return $seed;
    }
    $data = json_decode(file_get_contents(USERS_FILE), true);
    return is_array($data) ? $data : [];
}

function saveUsers(array $users): void
{
    if (function_exists('dbReady') && dbReady()) {
        dbSaveUsers($users);
        return;
    }
    if (function_exists('saveJsonFile')) {
        saveJsonFile(USERS_FILE, $users);
        return;
    }
    $dir = dirname(USERS_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    file_put_contents(USERS_FILE, json_encode(array_values($users), JSON_PRETTY_PRINT));
}

function nextUserId(array $users): int
{
    $ids = array_column($users, 'id');
    return $ids ? max($ids) + 1 : 1;
}

function findUserByUsername(array $users, string $username): ?array
{
    foreach ($users as $user) {
        if (strcasecmp($user['username'], $username) === 0) {
            return $user;
        }
    }
    return null;
}

function findUserIndexById(array $users, int $id)
{
    foreach ($users as $index => $user) {
        if ($user['id'] === $id) {
            return $index;
        }
    }
    return null;
}

function findUserById(array $users, int $id): ?array
{
    $index = findUserIndexById($users, $id);
    return $index === null ? null : $users[$index];
}

// The safety guards (don't delete/demote/disable the last admin) care about
// admins who can actually still log in, not disabled ones.
function countActiveAdmins(array $users): int
{
    return count(array_filter($users, function ($u) {
        return $u['role'] === 'admin' && userStatus($u) === 'active';
    }));
}

function userStatus(array $user): string
{
    return $user['status'] ?? 'active';
}

function safeNextUrl(?string $next): string
{
    $next = trim((string) $next);
    $next = rawurldecode($next);
    if ($next === '') {
        return 'index.php';
    }
    $next = str_replace('\\', '/', $next);
    if (str_contains($next, '..') || str_contains($next, ':') || str_starts_with($next, '//')) {
        return 'index.php';
    }
    if (str_starts_with($next, '/')) {
        $next = basename($next);
    }
    if (!preg_match('/^[a-zA-Z0-9._-]+\.php(?:\?[a-zA-Z0-9._=&%-]*)?$/', $next)) {
        return 'index.php';
    }
    return $next;
}

function loginAttemptsFile(): string
{
    return localDataDir() . '/login_attempts.json';
}

function loginClientKey(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function loadLoginAttempts(): array
{
    $file = loginAttemptsFile();
    if (!is_file($file)) {
        return [];
    }
    $data = json_decode((string) file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function saveLoginAttempts(array $attempts): void
{
    $dir = dirname(loginAttemptsFile());
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    file_put_contents(loginAttemptsFile(), json_encode($attempts, JSON_PRETTY_PRINT), LOCK_EX);
}

function loginLockSeconds(): int
{
    return 15 * 60;
}

function loginMaxFails(): int
{
    return 5;
}

function loginLockMessage(array $row): string
{
    $wait = max(1, (int) ceil((($row['until'] ?? 0) - time()) / 60));
    return 'Too many failed logins. Try again in ' . $wait . ' minute' . ($wait === 1 ? '' : 's') . '.';
}

function loginIsLocked(?string &$message = null): bool
{
    $attempts = loadLoginAttempts();
    $row = $attempts[loginClientKey()] ?? null;
    if (!is_array($row)) {
        return false;
    }
    $until = (int) ($row['until'] ?? 0);
    if ($until > time()) {
        $message = loginLockMessage($row);
        return true;
    }
    return false;
}

function recordLoginFailure(): ?string
{
    $attempts = loadLoginAttempts();
    $key = loginClientKey();
    $row = $attempts[$key] ?? ['fails' => 0, 'until' => 0];
    if ((int) ($row['until'] ?? 0) <= time() && (int) ($row['fails'] ?? 0) >= loginMaxFails()) {
        $row['fails'] = 0;
    }
    $row['fails'] = (int) ($row['fails'] ?? 0) + 1;
    $row['last'] = time();
    if ($row['fails'] >= loginMaxFails()) {
        $row['until'] = time() + loginLockSeconds();
        $attempts[$key] = $row;
        saveLoginAttempts($attempts);
        return loginLockMessage($row);
    }
    $attempts[$key] = $row;
    saveLoginAttempts($attempts);
    return null;
}

function clearLoginFailures(): void
{
    $attempts = loadLoginAttempts();
    unset($attempts[loginClientKey()]);
    saveLoginAttempts($attempts);
}

function attemptLogin(string $username, string $password): bool
{
    $user = findUserByUsername(loadUsers(), $username);
    if ($user && userStatus($user) === 'active' && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['auth_user'] = $user['username'];
        $_SESSION['auth_user_id'] = $user['id'];
        $_SESSION['auth_role'] = $user['role'];
        $_SESSION['auth_permissions'] = userPermissions($user);
        $_SESSION['auth_page_access'] = userPageAccess($user);
        return true;
    }
    return false;
}

// Distinguishes "wrong password" from "right password, disabled account" for the login form,
// without letting someone probe account status unless they already know the password.
function isAccountDisabled(string $username, string $password): bool
{
    $user = findUserByUsername(loadUsers(), $username);
    return $user !== null && userStatus($user) === 'disabled' && password_verify($password, $user['password_hash']);
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['auth_user']);
}

// Runs on every protected page load: heals sessions missing role/id (e.g. created
// before roles existed), and enforces that the account is still active — so an
// admin disabling someone takes effect immediately, even mid-session.
function syncSessionWithAccount(): void
{
    if (!isLoggedIn()) {
        return;
    }
    $user = findUserByUsername(loadUsers(), (string) currentUser());
    if ($user === null) {
        forceLogoutWithMessage('Your session is no longer valid. Please log in again.');
        return;
    }
    if (userStatus($user) !== 'active') {
        forceLogoutWithMessage('Your account has been disabled. Contact an administrator.');
        return;
    }
    $_SESSION['auth_role'] = $user['role'];
    $_SESSION['auth_user_id'] = $user['id'];
    $_SESSION['auth_permissions'] = userPermissions($user);
    $_SESSION['auth_page_access'] = userPageAccess($user);
}

function forceLogoutWithMessage(string $message): void
{
    logoutUser();
    session_start();
    flash($message, 'error');
}

function currentUser(): ?string
{
    return $_SESSION['auth_user'] ?? null;
}

function currentUserId(): ?int
{
    return $_SESSION['auth_user_id'] ?? null;
}

function currentUserRole(): ?string
{
    return $_SESSION['auth_role'] ?? null;
}

function isAdmin(): bool
{
    return currentUserRole() === 'admin';
}

function currentPermissions(): array
{
    return $_SESSION['auth_permissions'] ?? [];
}

// Admins implicitly have every permission; staff only what's been explicitly granted.
function can(string $permission): bool
{
    if (isAdmin()) {
        return true;
    }
    if (in_array($permission, currentPermissions(), true)) {
        return true;
    }
    $alias = permissionKeyAliases()[$permission] ?? null;
    if ($alias) {
        return userHasPage($alias[0], $alias[1]);
    }
    if (strpos($permission, '.') !== false) {
        [$page, $action] = explode('.', $permission, 2);
        return userHasPage($page, $action);
    }
    return false;
}

// For HTML pages: bounce to the login form if not authenticated.
function requireLogin(): void
{
    syncSessionWithAccount();
    if (!isLoggedIn()) {
        $here = basename(parse_url($_SERVER['REQUEST_URI'] ?? 'index.php', PHP_URL_PATH) ?: 'index.php');
        header('Location: login.php?next=' . urlencode($here !== '' ? $here : 'index.php'));
        exit;
    }
    if (function_exists('usingDefaultPassword') && usingDefaultPassword()) {
        $page = basename($_SERVER['PHP_SELF'] ?? '');
        if (!in_array($page, ['password.php', 'logout.php'], true)) {
            flash('Set a new password. The old default password is not safe to keep.', 'error');
            header('Location: password.php');
            exit;
        }
    }
}

// For non-HTML endpoints (images, file downloads): fail plainly instead of redirecting.
function requireLoginOrFail(): void
{
    syncSessionWithAccount();
    if (!isLoggedIn()) {
        http_response_code(401);
        header('Content-Type: text/plain');
        echo 'Unauthorized. Please log in.';
        exit;
    }
}

// Admin-only HTML pages: staff get bounced back to the dashboard with an explanation.
function requireAdmin(): void
{
    requireLogin();
    if (!isAdmin()) {
        flash('You do not have permission to access that page.', 'error');
        header('Location: index.php');
        exit;
    }
}

// Admin-only non-HTML endpoints.
function requireAdminOrFail(): void
{
    requireLoginOrFail();
    if (!isAdmin()) {
        http_response_code(403);
        header('Content-Type: text/plain');
        echo 'Forbidden. Admin access required.';
        exit;
    }
}

// HTML pages gated by a specific permission (admins always pass).
function requirePermission(string $permission): void
{
    requireLogin();
    if (!can($permission)) {
        flash('You do not have permission to access that page.', 'error');
        header('Location: index.php');
        exit;
    }
}

// Non-HTML endpoints gated by a specific permission.
function requirePermissionOrFail(string $permission): void
{
    requireLoginOrFail();
    if (!can($permission)) {
        http_response_code(403);
        header('Content-Type: text/plain');
        echo 'Forbidden. You do not have permission to do that.';
        exit;
    }
}

function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
