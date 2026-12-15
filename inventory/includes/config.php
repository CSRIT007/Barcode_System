<?php

function appConfig(): array
{
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }
    $defaults = [
        'db_host' => '127.0.0.1',
        'db_name' => 'smile_barcode',
        'db_user' => 'root',
        'db_pass' => '',
        'db_charset' => 'utf8mb4',
        'db_port' => 3306,
    ];
    $local = __DIR__ . '/config.local.php';
    if (is_file($local)) {
        $loaded = require $local;
        if (is_array($loaded)) {
            $defaults = array_merge($defaults, $loaded);
        }
    }
    $cfg = $defaults;
    return $cfg;
}
