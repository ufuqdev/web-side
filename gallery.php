<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$lang = current_lang();
$pdo = db();
$gallery = $pdo->query('SELECT * FROM gallery WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();

$pageTitle = t('gallery_title') . ' — ' . setting('site_name_' . $lang, $lang === 'ar' ? 'أفق الحروف' : 'UFUQ');
$bodyClass = 'gallery-page';

require __DIR__ . '/includes/header.php';
?>

<section class="section gallery" id="gallery">
    <div class="container">
        <header class="section-head">
            <span class="gallery-eyebrow"><?= e(setting('site_name_' . $lang, $lang === 'ar' ? 'أفق الحروف' : 'UFUQ')) ?></span>
            <h1><?= e(t('gallery_title')) ?></h1>
            <?php if ($sub = section_text('gallery_sub')): ?><p><?= e($sub) ?></p><?php endif; ?>
        </header>
        <div class="gallery-grid">
            <?php foreach ($gallery as $index => $item): ?>
                <button type="button" class="gallery-item" style="--i: <?= min($index, 8) ?>" data-lightbox="<?= e(upload_url($item['image'])) ?>" aria-label="<?= e(field($item, 'title')) ?>">
                    <img src="<?= e(upload_url($item['image'])) ?>" alt="<?= e(field($item, 'title')) ?>" loading="lazy">
                    <span><?= e(field($item, 'title')) ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
