<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $keys = [
        'phone', 'whatsapp', 'email', 'wholesale_whatsapp', 'wholesale_email', 'address_ar', 'address_en',
        'social_instagram', 'social_twitter', 'social_linkedin',
        'map_lat', 'map_lng', 'maps_url',
        'hours_ar', 'hours_en',
    ];
    foreach ($keys as $key) {
        set_setting($key, trim((string) ($_POST[$key] ?? '')));
    }
    flash_set('success', 'تم حفظ بيانات التواصل');
    redirect(admin_url('contact.php'));
    exit;
}

admin_header('بيانات التواصل');
flash_show();
?>
<div class="panel">
    <h2>معلومات التواصل والموقع</h2>
    <form method="post" class="form-grid">
        <label>الهاتف<input type="text" name="phone" value="<?= e(setting('phone', '')) ?>"></label>
        <label>رقم الواتساب (اتركه فارغاً لإخفاء الزر)<input type="text" name="whatsapp" dir="ltr" placeholder="9665XXXXXXXX" value="<?= e(setting('whatsapp', '')) ?>"></label>
        <label>البريد<input type="email" name="email" value="<?= e(setting('email', '')) ?>"></label>
        <label>واتساب الجملة<input type="text" name="wholesale_whatsapp" dir="ltr" placeholder="9665XXXXXXXX" value="<?= e(setting('wholesale_whatsapp', '')) ?>"></label>
        <label>بريد الجملة<input type="email" name="wholesale_email" dir="ltr" value="<?= e(setting('wholesale_email', '')) ?>"></label>
        <label class="full">العنوان عربي<textarea name="address_ar" rows="2"><?= e(setting('address_ar', '')) ?></textarea></label>
        <label class="full">العنوان English<textarea name="address_en" rows="2"><?= e(setting('address_en', '')) ?></textarea></label>
        <label>Instagram<input type="url" name="social_instagram" value="<?= e(setting('social_instagram', '')) ?>"></label>
        <label>X / Twitter<input type="url" name="social_twitter" value="<?= e(setting('social_twitter', '')) ?>"></label>
        <label>LinkedIn<input type="url" name="social_linkedin" value="<?= e(setting('social_linkedin', '')) ?>"></label>
        <label>خط العرض الافتراضي<input type="text" name="map_lat" value="<?= e(setting('map_lat', '')) ?>"></label>
        <label>خط الطول الافتراضي<input type="text" name="map_lng" value="<?= e(setting('map_lng', '')) ?>"></label>
        <label class="full">رابط خرائط Google<input type="url" name="maps_url" value="<?= e(setting('maps_url', '')) ?>"></label>
        <label class="full">ساعات العمل عربي<input type="text" name="hours_ar" value="<?= e(setting('hours_ar', '')) ?>"></label>
        <label class="full">ساعات العمل English<input type="text" name="hours_en" value="<?= e(setting('hours_en', '')) ?>"></label>
        <div class="full">
            <button class="btn btn-accent" type="submit">حفظ</button>
        </div>
    </form>
</div>
<?php admin_footer(); ?>
