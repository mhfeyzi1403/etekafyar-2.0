<?php
declare(strict_types=1);

$app = require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/Core/Database.php';
require dirname(__DIR__) . '/app/Core/Security.php';
require dirname(__DIR__) . '/app/Core/Auth.php';
require dirname(__DIR__) . '/app/Core/AuditLog.php';

use Etekafyar\Core\Auth;
use Etekafyar\Core\Database;
use Etekafyar\Core\Security;
use Etekafyar\Core\AuditLog;

$db = Database::connection($app['config']);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
        http_response_code(419);
        $error = 'درخواست معتبر نیست؛ صفحه را تازه‌سازی کنید.';
    } else {
        $auth = new Auth($db);
        if ($auth->attempt((string)($_POST['identity'] ?? ''), (string)($_POST['password'] ?? ''))) {
            $user = Auth::user();
            if (($user['role'] ?? '') !== 'attendee') {
                Auth::logout();
                $error = 'این مسیر فقط برای حساب معتکفان است.';
            } else {
                (new AuditLog($db))->record('auth.attendee_login', 'user', (int)$user['id']);
                header('Location: attendee-dashboard.php', true, 303);
                exit;
            }
        } else {
            $error = 'اطلاعات ورود صحیح نیست یا حساب فعال نیست.';
        }
    }
}
?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ورود معتکفان | اعتکاف‌یار</title><link rel="stylesheet" href="assets/css/app.css"></head>
<body><main class="auth-shell"><section class="auth-card"><div class="brand-mark" aria-hidden="true">ی</div><p class="eyebrow">سامانه مدیریت اعتکاف</p><h1>ورود معتکفان</h1>
<?php if ($error): ?><p role="alert" style="color:#a22"><?= Security::escape($error) ?></p><?php endif; ?>
<form method="post" autocomplete="on"><input type="hidden" name="_csrf" value="<?= Security::escape(Security::csrfToken()) ?>">
<label>نام کاربری یا شماره همراه <input name="identity" required autocomplete="username"></label>
<label>گذرواژه <input type="password" name="password" required autocomplete="current-password"></label>
<button class="button button-primary" type="submit">ورود</button></form><p><a href="index.php">بازگشت</a></p></section></main></body></html>
