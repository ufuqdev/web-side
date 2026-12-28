<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$lang = current_lang();
$pdo = db();
$slug = trim((string) ($_GET['slug'] ?? ''));
$id = (int) ($_GET['id'] ?? 0);

$brand = null;
if ($slug !== '') {
    $stmt = $pdo->prepare('SELECT * FROM brands WHERE is_active = 1 AND (slug = ? OR id = ?) LIMIT 1');
    $stmt->execute([$slug, ctype_digit($slug) ? (int) $slug : 0]);
    $brand = $stmt->fetch() ?: null;
} elseif ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM brands WHERE is_active = 1 AND id = ? LIMIT 1');
    $stmt->execute([$id]);
    $brand = $stmt->fetch() ?: null;
}

if (!$brand) {
    redirect(url('index.php') . '#brands');
}

$galleryStmt = $pdo->prepare('SELECT * FROM brand_gallery WHERE brand_id = ? ORDER BY sort_order, id');
$galleryStmt->execute([(int) $brand['id']]);
$gallery = $galleryStmt->fetchAll();
$relatedBranches = brand_related_branches($brand);

$brandName = brand_display_name($brand);
$tagline = field($brand, 'tagline');
$about = field($brand, 'about');
$hero = (string) ($brand['hero_image'] ?: ($gallery[0]['image'] ?? 'assets/img/gallery-1.jpg'));
$logo = (string) ($brand['logo'] ?? '');
$website = brand_href($brand['website_url'] ?: ($brand['url'] ?? ''));
$theme = brand_theme_from_logo($logo);
$hqLat = maps_lat();
$hqLng = maps_lng();
$regions = branch_regions($relatedBranches, $lang);
$branchJson = array_map(static function (array $b) use ($lang): array {
    return [
        'id' => (int) $b['id'],
        'name' => $lang === 'ar' ? $b['name_ar'] : ($b['name_en'] ?: $b['name_ar']),
        'address' => $lang === 'ar' ? $b['address_ar'] : ($b['address_en'] ?: $b['address_ar']),
        'phone' => $b['phone'],
        'lat' => (float) $b['lat'],
        'lng' => (float) $b['lng'],
        'region' => (string) ($b['region_ar'] ?? ''),
        'regionLabel' => $lang === 'ar' ? (string) ($b['region_ar'] ?? '') : (string) (($b['region_en'] ?? '') ?: ($b['region_ar'] ?? '')),
        'city' => $lang === 'ar' ? (string) ($b['city_ar'] ?? '') : (string) (($b['city_en'] ?? '') ?: ($b['city_ar'] ?? '')),
        'brand' => (string) ($b['brand'] ?? ''),
        'maps' => (string) ($b['maps_url'] ?? ''),
    ];
}, $relatedBranches);

$pageTitle = $brandName . ' | ' . setting('site_name_' . $lang, $lang === 'ar' ? 'أفق الحروف' : 'UFUQ');
$pageDescription = $tagline !== '' ? $tagline : $about;
$bodyClass = 'brand-page';
$bodyStyle = brand_theme_style($theme);

require __DIR__ . '/includes/header.php';
?>

<section class="brand-hero">
    <div class="brand-hero-media" style="--brand-hero-image: url('<?= e(upload_url($hero)) ?>')"></div>
    <div class="brand-hero-overlay"></div>
    <?php if ($logo !== ''): ?>
        <img class="brand-hero-watermark" src="<?= e(upload_url($logo)) ?>" alt="" aria-hidden="true">
    <?php endif; ?>
    <div class="container brand-hero-inner">
        <div class="brand-hero-copy">
            <span class="brand-hero-kicker"><?= e(t('brand_page_kicker')) ?></span>
            <h1><?= e($brandName) ?></h1>
            <?php if ($tagline !== ''): ?>
                <p><?= e($tagline) ?></p>
            <?php endif; ?>
            <?php if ($website !== '' || $relatedBranches): ?>
                <div class="brand-hero-actions">
                    <?php if ($website !== ''): ?>
                        <a class="btn btn-accent" href="<?= e($website) ?>" target="_blank" rel="noopener"><?= e(t('brand_visit_site')) ?></a>
                    <?php endif; ?>
                    <?php if ($relatedBranches): ?>
                        <a class="btn btn-ghost-light" href="#brand-branches"><?= e(t('brand_visit_branches')) ?></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="brand-hero-logo">
            <?php if ($logo !== ''): ?>
                <img src="<?= e(upload_url($logo)) ?>" alt="<?= e($brandName) ?>" data-brand-logo>
            <?php else: ?>
                <span><?= e($brandName) ?></span>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php $photoCount = count($gallery); ?>
<section class="section brand-story" id="brand-story">
    <div class="container brand-story-layout<?= $photoCount === 0 ? ' is-text-only' : '' ?>">
        <div class="brand-story-text<?= $photoCount > 4 ? ' is-sticky' : '' ?>">
            <?php if ($logo !== ''): ?>
                <img class="brand-story-logo" src="<?= e(upload_url($logo)) ?>" alt="">
            <?php endif; ?>
            <header class="section-head">
                <h2><?= e(sprintf(t('brand_about_title'), $brandName)) ?></h2>
                <?php if ($sub = section_text('brand_about_sub')): ?><p><?= e($sub) ?></p><?php endif; ?>
            </header>
            <div class="brand-story-copy">
                <p><?= nl2br(e($about !== '' ? $about : t('brand_about_empty'))) ?></p>
            </div>
            <?php if ($relatedBranches): ?>
                <dl class="brand-stats">
                    <div>
                        <dt><?= e(t('brand_stat_branches')) ?></dt>
                        <dd><?= count($relatedBranches) ?></dd>
                    </div>
                    <?php if ($regions): ?>
                        <div>
                            <dt><?= e(t('brand_stat_regions')) ?></dt>
                            <dd><?= count($regions) ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>
            <?php endif; ?>
        </div>
        <?php if ($gallery): ?>
            <div class="brand-mosaic <?= $photoCount > 4 ? 'is-many' : 'count-' . $photoCount ?>" id="brand-photos">
                <?php foreach ($gallery as $item): ?>
                    <button type="button" class="brand-mosaic-item" data-lightbox="<?= e(upload_url($item['image'])) ?>" aria-label="<?= e($brandName) ?>">
                        <img src="<?= e(upload_url($item['image'])) ?>" alt="<?= e($brandName) ?>" loading="lazy">
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($relatedBranches): ?>
<section class="section brand-branches branches" id="brand-branches">
    <div class="container">
        <header class="section-head">
            <h2><?= e(sprintf(t('brand_branches_title'), $brandName)) ?></h2>
            <?php if ($sub = section_text('brand_branches_sub')): ?><p><?= e($sub) ?></p><?php endif; ?>
        </header>
            <div class="branch-toolbar">
                <div class="branch-filters" role="tablist" aria-label="<?= e(t('region_label')) ?>">
                    <button type="button" class="branch-filter is-active" data-region=""><?= e(t('branches_all')) ?></button>
                    <?php foreach ($regions as $regionKey => $regionLabel): ?>
                        <button type="button" class="branch-filter" data-region="<?= e($regionKey) ?>"><?= e($regionLabel) ?></button>
                    <?php endforeach; ?>
                </div>
                <p class="branch-count"><strong data-branch-count><?= count($relatedBranches) ?></strong> <?= e(t('branches_count')) ?></p>
            </div>
            <div class="branches-layout">
                <div class="branch-list-wrap">
                    <ul class="branch-list" data-branch-list>
                        <?php foreach ($relatedBranches as $branch): ?>
                            <li data-branch-id="<?= (int) $branch['id'] ?>" data-region="<?= e((string) ($branch['region_ar'] ?? '')) ?>">
                                <div class="branch-card-top">
                                    <?php if (!empty($branch['brand'])): ?>
                                        <span class="branch-brand"><?= e($branch['brand']) ?></span>
                                    <?php endif; ?>
                                    <span class="branch-region"><?= e($lang === 'ar' ? ($branch['region_ar'] ?? '') : (($branch['region_en'] ?? '') ?: ($branch['region_ar'] ?? ''))) ?></span>
                                </div>
                                <h3><?= e(field($branch, 'name')) ?></h3>
                                <p><?= e(field($branch, 'address')) ?></p>
                                <div class="branch-card-actions">
                                    <button type="button" class="branch-focus" data-focus-branch="<?= (int) $branch['id'] ?>"><?= e(t('branches_open')) ?></button>
                                    <?php if (!empty($branch['maps_url'])): ?>
                                        <a href="<?= e($branch['maps_url']) ?>" target="_blank" rel="noopener"><?= e(t('location_open_maps')) ?></a>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="branch-empty" data-branch-empty hidden><?= e(t('branches_empty')) ?></p>
                </div>
                <div id="branches-map" class="branches-map" data-branches='<?= e(json_encode($branchJson, JSON_UNESCAPED_UNICODE)) ?>' data-lat="<?= e((string) $hqLat) ?>" data-lng="<?= e((string) $hqLng) ?>"></div>
            </div>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
