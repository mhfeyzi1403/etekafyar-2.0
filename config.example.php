<?php
declare(strict_types=1);

/*
 * Copy to config.php outside the public web root where possible.
 * Never commit real credentials.
 */
return [
    'app' => [
        'name' => 'اعتکاف‌یار',
        'version' => '2.0.0',
        'base_url' => '',
        'debug' => false,
        'timezone' => 'Asia/Tehran',
        'installed_lock' => dirname(__DIR__) . '/storage/installed.lock',
    ],
    'database' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => '',
        'username' => '',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
    'security' => [
        'session_name' => 'etekafyar_session',
        'session_idle_timeout' => 1800,
        'session_absolute_timeout' => 43200,
        'login_max_attempts' => 8,
        'login_window_seconds' => 900,
    ],
];
