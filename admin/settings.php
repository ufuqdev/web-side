<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'site';

    if ($action === 'site') {
        foreach (['site_name_ar', 'site_name_en', 'about_ar', 'about_en'] as $key) {
            set_setting($key, trim((string) ($_POST[$key] ?? '')));
        }
        flash_set('success', 'تم حفظ إعدادات الموقع');
    }

    if ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE id = ?');
        $stmt->execute([(int) $_SESSION['admin_id']]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($current, $user['password_hash'])) {
            flash_set('error', 'كلمة المرور الحالية غير صحيحة');
        } elseif (strlen($new) < 6) {
            flash_set('error', 'كلمة المرور الجديدة يجب ألا تقل عن 6 أحرف');
        } elseif ($new !== $confirm) {
            flash_set('error', 'تأكيد كلمة المرور غير متطابق');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            flash_set('success', 'تم تغيير كلمة المرور');
        }
    }

    redirect(admin_url('settings.php'));
    exit;
}

admin_header('إعدادات الموقع');
flash_show();
?>
<div class="panel">
    <h2>هوية الشركة</h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="action" value="site">
        <label>اسم الموقع عربي<input type="text" name="site_name_ar" value="<?= e(setting('site_name_ar', '')) ?>"></label>
        <label>اسم الموقع English<input type="text" name="site_name_en" value="<?= e(setting('site_name_en', '')) ?>"></label>
        <label class="full">عن الشركة عربي<textarea name="about_ar" rows="5"><?= e(setting('about_ar', '')) ?></textarea></label>
        <label class="full">عن الشركة English<textarea name="about_en" rows="5"><?= e(setting('about_en', '')) ?></textarea></label>
        <div class="full"><button class="btn btn-accent" type="submit">حفظ</button></div>
    </form>
</div>
<div class="panel">
    <h2>تغيير كلمة المرور</h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="action" value="password">
        <label>كلمة المرور الحالية<input type="password" name="current_password" required></label>
        <label>كلمة المرور الجديدة<input type="password" name="new_password" required></label>
        <label>تأكيد كلمة المرور<input type="password" name="confirm_password" required></label>
        <div class="full"><button class="btn" type="submit">تحديث كلمة المرور</button></div>
    </form>
</div>
<?php admin_footer(); ?>
