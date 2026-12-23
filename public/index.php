<?php
declare(strict_types=1);

$bootstrap = dirname(__DIR__) . '/app/bootstrap.php';
if (!is_file($bootstrap)) {
    http_response_code(500);
    exit('خطای راه‌اندازی سامانه.');
}

$app = require $bootstrap;
$config = $app['config'];

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cache-Control: no-store');

$title = htmlspecialchars((string)($config['app']['name'] ?? 'اعتکاف‌یار'), ENT_QUOTES, 'UTF-8');
?><!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light">
  <title><?= $title ?> | ورود</title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
  <main class="auth-shell">
    <section class="auth-card" aria-labelledby="page-title">
      <div class="brand-mark" aria-hidden="true">ی</div>
      <p class="eyebrow">سامانه مدیریت اعتکاف</p>
      <h1 id="page-title">به اعتکاف‌یار خوش آمدید</h1>
      <p class="muted">برای ادامه، مسیر ورود خود را انتخاب کنید.</p>
      <div class="auth-actions">
        <a class="button button-primary" href="attendee-login.php">ورود معتکفان</a>
        <a class="button button-secondary" href="staff-login.php">ورود مدیران و عوامل اجرایی</a>
      </div>
    </section>
    <footer>اعتکاف‌یار ۲.۰</footer>
  </main>
</body>
</html>
