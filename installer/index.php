<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$configPath = $root . '/config.php';
$lockPath = $root . '/storage/installed.lock';
$errors = [];
$done = false;
session_name('etekafyar_installer');
session_start();
if (empty($_SESSION['_install_csrf'])) $_SESSION['_install_csrf'] = bin2hex(random_bytes(32));

if (is_file($configPath) || is_file($lockPath)) {
    http_response_code(403);
    exit('نصب‌کننده قبلاً اجرا شده است. برای امنیت، دسترسی به این مسیر را غیرفعال کنید.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['_csrf'] ?? null) || !hash_equals((string)$_SESSION['_install_csrf'], (string)$_POST['_csrf'])) {
        http_response_code(419);
        exit('درخواست نصب معتبر نیست. صفحه را تازه‌سازی کنید.');
    }
    $host = trim((string)($_POST['db_host'] ?? ''));
    $port = (int)($_POST['db_port'] ?? 3306);
    $name = trim((string)($_POST['db_name'] ?? ''));
    $dbUser = trim((string)($_POST['db_user'] ?? ''));
    $dbPass = (string)($_POST['db_pass'] ?? '');
    $adminUser = trim((string)($_POST['admin_user'] ?? ''));
    $adminPass = (string)($_POST['admin_pass'] ?? '');

    if ($host === '' || $name === '' || $dbUser === '') $errors[] = 'اطلاعات پایگاه داده را کامل کنید.';
    if (!preg_match('/^[a-zA-Z0-9_.-]{4,80}$/', $adminUser)) $errors[] = 'نام کاربری مدیر باید ۴ تا ۸۰ نویسه و شامل حروف انگلیسی، عدد یا _ . - باشد.';
    if (strlen($adminPass) < 12) $errors[] = 'گذرواژه مدیر باید حداقل ۱۲ نویسه باشد.';
    if (!hash_equals((string)($_POST['confirm_pass'] ?? ''), $adminPass)) $errors[] = 'تکرار گذرواژه یکسان نیست.';
    if (!$errors) {
        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name),
                $dbUser,
                $dbPass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
            );

            $schema = file_get_contents($root . '/database/schema.sql');
            if ($schema === false) throw new RuntimeException('فایل ساختار پایگاه داده پیدا نشد.');
            $statements = preg_split('/;\s*(?:\r?\n|$)/', trim($schema));
            foreach ($statements as $statement) {
                $statement = trim($statement);
                if ($statement !== '') $pdo->exec($statement);
            }

            $role = $pdo->query("SELECT id FROM roles WHERE code = 'superadmin' LIMIT 1")->fetchColumn();
            if (!$role) throw new RuntimeException('نقش مدیر کل در ساختار پایگاه داده موجود نیست.');

            $stmt = $pdo->prepare('INSERT INTO users (role_id, username, password_hash, is_active) VALUES (:role, :username, :hash, 1)');
            $stmt->execute([
                'role' => (int)$role,
                'username' => $adminUser,
                'hash' => password_hash($adminPass, PASSWORD_DEFAULT),
            ]);

            $config = [
                'app' => [
                    'name' => 'اعتکاف‌یار',
                    'version' => '2.0.0',
                    'base_url' => '',
                    'debug' => false,
                    'timezone' => 'Asia/Tehran',
                    'installed_lock' => $lockPath,
                ],
                'database' => [
                    'host' => $host, 'port' => $port, 'name' => $name,
                    'username' => $dbUser, 'password' => $dbPass, 'charset' => 'utf8mb4',
                ],
                'security' => [
                    'session_name' => 'etekafyar_session',
                    'session_idle_timeout' => 1800,
                    'session_absolute_timeout' => 43200,
                    'login_max_attempts' => 8,
                    'login_window_seconds' => 900,
                ],
            ];

            if (!is_dir($root . '/storage') && !mkdir($root . '/storage', 0750, true) && !is_dir($root . '/storage')) {
                throw new RuntimeException('ساخت پوشه storage ناموفق بود.');
            }
            $php = "<?php\ndeclare(strict_types=1);\nreturn " . var_export($config, true) . ";\n";
            if (file_put_contents($configPath, $php, LOCK_EX) === false) {
                throw new RuntimeException('ذخیره تنظیمات ناموفق بود؛ دسترسی نوشتن پوشه اصلی را بررسی کنید.');
            }
            file_put_contents($lockPath, 'installed=' . date(DATE_ATOM), LOCK_EX);
            $done = true;
        } catch (Throwable $e) {
            $errors[] = 'نصب انجام نشد: ' . $e->getMessage();
        }
    }
}
?><!doctype html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>نصب اعتکاف‌یار ۲.۰</title><link rel="stylesheet" href="../public/assets/css/app.css"></head>
<body><main class="auth-shell"><section class="auth-card">
<h1>نصب اعتکاف‌یار ۲.۰</h1>
<?php if ($done): ?>
<p>ساختار پایگاه داده و مدیر کل اولیه ایجاد شد.</p>
<p><strong>اکنون پوشه installer را از هاست حذف یا دسترسی آن را مسدود کنید.</strong></p>
<a class="button button-primary" href="../public/staff-login.php">رفتن به ورود مدیران</a>
<?php else: ?>
<?php foreach ($errors as $error): ?><p role="alert" style="color:#a22"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endforeach; ?>
<form method="post" autocomplete="off">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$_SESSION['_install_csrf'], ENT_QUOTES, 'UTF-8') ?>">
<h2>پایگاه داده</h2>
<label>میزبان <input name="db_host" required value="<?= htmlspecialchars((string)($_POST['db_host'] ?? 'localhost'), ENT_QUOTES, 'UTF-8') ?>"></label>
<label>پورت <input name="db_port" type="number" value="3306" required></label>
<label>نام دیتابیس <input name="db_name" required></label>
<label>نام کاربری دیتابیس <input name="db_user" required></label>
<label>گذرواژه دیتابیس <input name="db_pass" type="password"></label>
<h2>مدیر کل اولیه</h2>
<label>نام کاربری <input name="admin_user" required minlength="4" maxlength="80"></label>
<label>گذرواژه (حداقل ۱۲ نویسه) <input name="admin_pass" type="password" required minlength="12"></label>
<label>تکرار گذرواژه <input name="confirm_pass" type="password" required minlength="12"></label>
<button class="button button-primary" type="submit">ساخت سامانه</button>
</form>
<?php endif; ?>
</section></main></body></html>
