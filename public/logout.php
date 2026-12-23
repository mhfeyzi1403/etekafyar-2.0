<?php
declare(strict_types=1);

$app = require dirname(__DIR__) . '/app/bootstrap.php';
use Etekafyar\Core\Auth;
use Etekafyar\Core\Security;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Security::verifyCsrf($_POST['_csrf'] ?? null)) {
    http_response_code(405);
    exit('درخواست نامعتبر است.');
}
Auth::logout();
header('Location: index.php', true, 303);
exit;
