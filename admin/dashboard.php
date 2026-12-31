<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = db();
$stats = [
    'banners' => (int) $pdo->query('SELECT COUNT(*) FROM banners')->fetchColumn(),
    'brands' => (int) $pdo->query('SELECT COUNT(*) FROM brands')->fetchColumn(),
    'services' => (int) $pdo->query('SELECT COUNT(*) FROM services')->fetchColumn(),
    'certificates' => (int) $pdo->query('SELECT COUNT(*) FROM certificates')->fetchColumn(),
    'branches' => (int) $pdo->query('SELECT COUNT(*) FROM branches')->fetchColumn(),
    'gallery' => (int) $pdo->query('SELECT COUNT(*) FROM gallery')->fetchColumn(),
    'messages' => (int) $pdo->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn(),
];

admin_header('لوحة التحكم');
flash_show();
?>
<div class="cards">
    <div class="card"><span>البنرات</span><strong><?= $stats['banners'] ?></strong></div>
    <div class="card"><span>العلامات</span><strong><?= $stats['brands'] ?></strong></div>
    <div class="card"><span>الخدمات</span><strong><?= $stats['services'] ?></strong></div>
    <div class="card"><span>الاعتمادات</span><strong><?= $stats['certificates'] ?></strong></div>
    <div class="card"><span>الفروع</span><strong><?= $stats['branches'] ?></strong></div>
    <div class="card"><span>صور المعرض</span><strong><?= $stats['gallery'] ?></strong></div>
    <div class="card"><span>رسائل جديدة</span><strong><?= $stats['messages'] ?></strong></div>
</div>
<div class="panel">
    <h2>مرحباً بك</h2>
    <p>من هنا يمكنك إدارة محتوى موقع أفق الحروف: البنرات، العلامات التجارية، الخدمات، الاعتمادات، الفروع، المعرض، وبيانات التواصل.</p>
    <div class="actions" style="margin-top:1rem">
        <a class="btn btn-accent" href="banners.php">إدارة البنرات</a>
        <a class="btn" href="certificates.php">إدارة الاعتمادات</a>
        <a class="btn" href="branches.php">إدارة الفروع</a>
        <a class="btn" href="messages.php">عرض الرسائل</a>
        <a class="btn btn-ghost" href="settings.php">إعدادات الموقع</a>
    </div>
</div>
<?php admin_footer(); ?>
