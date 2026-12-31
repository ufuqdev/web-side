<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_admin();

$groups = [
    'الصفحة الرئيسية' => [
        'brands_sub' => 'علاماتنا التجارية',
        'services_sub' => 'خدماتنا',
        'goals_title' => 'أهدافنا — العنوان',
        'goals_sub' => 'أهدافنا',
        'values_title' => 'قيمنا — العنوان',
        'values_sub' => 'قيمنا',
        'branches_sub' => 'فروعنا',
        'location_sub' => 'موقعنا',
        'contact_sub' => 'تواصل معنا',
        'contact_panel_text' => 'تواصل معنا — نص البطاقة',
        'certificates_sub' => 'اعتماداتنا',
        'gallery_sub' => 'المعرض',
    ],
    'صفحة العلامة (لكل العلامات)' => [
        'brand_about_sub' => 'عن (اسم العلامة)',
        'brand_branches_sub' => 'فروع (اسم العلامة)',
    ],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($groups as $fields) {
        foreach (array_keys($fields) as $key) {
            foreach (['ar', 'en'] as $lang) {
                set_setting($key . '_' . $lang, trim((string) ($_POST[$key . '_' . $lang] ?? '')));
            }
        }
    }
    flash_set('success', 'تم حفظ وصف الأقسام');
    redirect(admin_url('sections.php'));
    exit;
}

admin_header('وصف الأقسام');
flash_show();
?>
<form method="post">
    <?php foreach ($groups as $groupTitle => $fields): ?>
        <div class="panel">
            <h2><?= e($groupTitle) ?></h2>
            <div class="form-grid">
                <?php foreach ($fields as $key => $label): ?>
                    <label><?= e($label) ?> — عربي<textarea name="<?= e($key) ?>_ar" rows="2"><?= e(section_text($key, 'ar')) ?></textarea></label>
                    <label><?= e($label) ?> — English<textarea name="<?= e($key) ?>_en" rows="2" dir="ltr"><?= e(section_text($key, 'en')) ?></textarea></label>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="panel">
        <p>اترك الحقل فارغاً لإخفاء الوصف من الموقع.</p>
        <button class="btn btn-accent" type="submit">حفظ</button>
    </div>
</form>
<?php admin_footer(); ?>
