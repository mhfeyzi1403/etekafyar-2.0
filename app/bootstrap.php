<?php
declare(strict_types=1);

use Etekafyar\Core\Session;

$root = dirname(__DIR__);
$configFile = $root . '/config.php';

if (!is_file($configFile)) {
    http_response_code(503);
    echo 'سامانه هنوز نصب نشده است. ابتدا نصب‌کننده را اجرا کنید.';
    exit;
}

$config = require $configFile;
date_default_timezone_set((string)($config['app']['timezone'] ?? 'Asia/Tehran'));

spl_autoload_register(static function (string $class): void {
    $prefix = 'Etekafyar\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

Session::start($config);

return ['root' => $root, 'config' => $config];
