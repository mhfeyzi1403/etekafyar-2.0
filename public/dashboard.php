<?php
declare(strict_types=1);

$app = require dirname(__DIR__) . '/app/bootstrap.php';
use Etekafyar\Core\Auth;
use Etekafyar\Core\Database;
use Etekafyar\Core\AccessControl;

$db = Database::connection($app['config']);
$access = new AccessControl($db);
$user = $access->requireRoles(['superadmin','mosque_manager','operator','food_manager']);
$roleTitles = [
 'superadmin'=>'مدیر کل','mosque_manager'=>'مدیر مسجد','operator'=>'اپراتور','food_manager'=>'مسئول تغذیه'
];
$title = $roleTitles[$user['role']] ?? 'پنل مدیریت';
$counts = ['attendees'=>0,'mosques'=>0,'periods'=>0];
if (in_array($user['role'], ['superadmin','mosque_manager'], true)) {
    $scope = $access->mosqueScope('a.mosque_id');
    $stmt = $db->prepare('SELECT COUNT(*) FROM attendees a WHERE a.deleted_at IS NULL' . $scope['sql']);
    $stmt->execute($scope['params']);
    $counts['attendees'] = (int)$stmt->fetchColumn();
}
if ($user['role'] === 'superadmin') {
    $counts['mosques'] = (int)$db->query("SELECT COUNT(*) FROM mosques WHERE status='active'")->fetchColumn();
    $counts['periods'] = (int)$db->query("SELECT COUNT(*) FROM retreat_periods WHERE status <> 'archived'")->fetchColumn();
}
?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= htmlspecialchars($title,ENT_QUOTES,'UTF-8') ?></title><link rel="stylesheet" href="assets/css/app.css"></head>
<body><main class="panel-shell"><header class="panel-header"><div><p class="eyebrow">اعتکاف‌یار ۲.۰</p><h1><?= htmlspecialchars($title,ENT_QUOTES,'UTF-8') ?></h1></div><form method="post" action="logout.php"><input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Etekafyar\Core\Security::csrfToken(),ENT_QUOTES,'UTF-8') ?>"><button class="button button-secondary" type="submit">خروج</button></form></header>
<section class="stat-grid">
<?php if (in_array($user['role'],['superadmin','mosque_manager'],true)): ?><article class="stat-card"><span>پرونده معتکفان</span><strong><?= $counts['attendees'] ?></strong></article><?php endif; ?>
<?php if ($user['role']==='superadmin'): ?><article class="stat-card"><span>مساجد فعال</span><strong><?= $counts['mosques'] ?></strong></article><article class="stat-card"><span>دوره‌ها</span><strong><?= $counts['periods'] ?></strong></article><?php endif; ?>
</section><section class="panel-card"><h2>زیرساخت اولیه آماده است</h2><p class="muted">ماژول‌های عملیاتی در حال پیاده‌سازی هستند. دسترسی هر بخش باید از سمت سرور کنترل شود.</p></section></main></body></html>
