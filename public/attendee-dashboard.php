<?php
declare(strict_types=1);

$app = require dirname(__DIR__) . '/app/bootstrap.php';
use Etekafyar\Core\Auth;
use Etekafyar\Core\Database;
use Etekafyar\Core\AccessControl;

$db = Database::connection($app['config']);
$user = (new AccessControl($db))->requireRoles(['attendee']);
$stmt = $db->prepare(
 'SELECT a.public_id,a.first_name,a.last_name,a.registration_status,m.name AS mosque_name,p.title AS period_title
  FROM attendees a INNER JOIN mosques m ON m.id=a.mosque_id
  INNER JOIN retreat_periods p ON p.id=a.period_id
  WHERE a.user_id=:user_id AND a.deleted_at IS NULL ORDER BY a.created_at DESC LIMIT 1'
);
$stmt->execute(['user_id'=>$user['id']]);
$attendee=$stmt->fetch();
?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>پنل معتکف | اعتکاف‌یار</title><link rel="stylesheet" href="assets/css/app.css"></head>
<body><main class="panel-shell"><header class="panel-header"><div><p class="eyebrow">اعتکاف‌یار ۲.۰</p><h1>پنل معتکف</h1></div><form method="post" action="logout.php"><input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Etekafyar\Core\Security::csrfToken(),ENT_QUOTES,'UTF-8') ?>"><button class="button button-secondary" type="submit">خروج</button></form></header>
<section class="panel-card"><?php if($attendee): ?><h2><?= htmlspecialchars($attendee['first_name'].' '.$attendee['last_name'],ENT_QUOTES,'UTF-8') ?></h2><p>مسجد: <?= htmlspecialchars($attendee['mosque_name'],ENT_QUOTES,'UTF-8') ?></p><p>دوره: <?= htmlspecialchars($attendee['period_title'],ENT_QUOTES,'UTF-8') ?></p><p>شناسه پرونده: <?= htmlspecialchars($attendee['public_id'],ENT_QUOTES,'UTF-8') ?></p><?php else: ?><p>هنوز پرونده معتکفی به این حساب متصل نشده است.</p><?php endif; ?></section></main></body></html>
