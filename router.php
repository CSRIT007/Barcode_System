<?php
// Router for `php -S`. Deny shop data, config, SQL, and tools over HTTP.
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uri = strtolower(rawurldecode(is_string($uri) && $uri !== '' ? $uri : '/'));
$uri = '/' . ltrim(str_replace('\\', '/', $uri), '/');

$denied = [
    '/inventory/data',
    '/inventory/includes',
    '/inventory/sql',
    '/inventory/tools',
];
foreach ($denied as $prefix) {
    if ($uri === $prefix || str_starts_with($uri, $prefix . '/')) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Forbidden.';
        exit;
    }
}

if (preg_match('/\.(json|sql|log|bak|env)$/', $uri) || str_ends_with($uri, 'config.local.php')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Forbidden.';
    exit;
}

return false;
