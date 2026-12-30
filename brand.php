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
$brandSocials = array_values(array_filter([
    ['key' => 'instagram', 'label' => 'Instagram', 'url' => brand_href($brand['instagram_url'] ?? '')],
    ['key' => 'tiktok', 'label' => 'TikTok', 'url' => brand_href($brand['tiktok_url'] ?? '')],
    ['key' => 'x', 'label' => 'X', 'url' => brand_href($brand['x_url'] ?? '')],
], static fn(array $item): bool => $item['url'] !== ''));
$isWholesaleBrand = brand_is_wholesale($brand);
$wholesaleEmail = 'sales@ufuq.co';
$wholesaleMailto = 'mailto:' . $wholesaleEmail;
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
    <div class="container brand-hero-inner<?= $brandSocials ? ' has-socials' : '' ?>">
        <div class="brand-hero-copy">
            <span class="brand-hero-kicker"><?= e(t('brand_page_kicker')) ?></span>
            <h1><?= e($brandName) ?></h1>
            <?php if ($tagline !== ''): ?>
                <p><?= e($tagline) ?></p>
            <?php endif; ?>
            <?php if ($website !== '' || $relatedBranches || $isWholesaleBrand): ?>
                <div class="brand-hero-actions">
                    <?php if ($website !== ''): ?>
                        <a class="btn btn-accent" href="<?= e($website) ?>" target="_blank" rel="noopener"><?= e(t('brand_visit_site')) ?></a>
                    <?php endif; ?>
                    <?php if ($relatedBranches): ?>
                        <a class="btn btn-ghost-light" href="#brand-branches"><?= e(t('brand_visit_branches')) ?></a>
                    <?php endif; ?>
                    <?php if ($isWholesaleBrand): ?>
                        <a class="btn btn-wholesale-mail" href="<?= e($wholesaleMailto) ?>">
                            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>
                            <span><?= e(t('wholesale_contact')) ?></span>
                        </a>
                    <?php endif; ?>
                </div>
                <?php if ($isWholesaleBrand): ?>
                    <p class="brand-wholesale-contact">
                        <?= e(t('wholesale_email')) ?>
                        <a href="<?= e($wholesaleMailto) ?>" dir="ltr"><?= e($wholesaleEmail) ?></a>
                    </p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php if ($brandSocials): ?>
            <div class="brand-hero-socials" aria-label="<?= $lang === 'ar' ? 'حسابات التواصل' : 'Social accounts' ?>">
                <?php foreach ($brandSocials as $social): ?>
                    <a href="<?= e($social['url']) ?>" target="_blank" rel="noopener" aria-label="<?= e($social['label']) ?>" title="<?= e($social['label']) ?>">
                        <?php if ($social['key'] === 'instagram'): ?>
                            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r="1.2" fill="currentColor" stroke="none"/></svg>
                        <?php elseif ($social['key'] === 'tiktok'): ?>
                            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="currentColor"><path d="M14.5 3c.4 2.6 1.9 4.4 4.5 4.7v3.1c-1.5 0-2.9-.5-4.1-1.3v6.7c0 3.5-2.8 6.3-6.3 6.3S2.3 19.7 2.3 16.2 5.1 9.9 8.6 9.9c.4 0 .8 0 1.2.1v3.2c-.4-.1-.8-.2-1.2-.2-1.8 0-3.2 1.4-3.2 3.2s1.4 3.2 3.2 3.2 3.2-1.4 3.2-3.2V3h2.7z"/></svg>
                        <?php else: ?>
                            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php $photoCount = count($gallery); ?>
<section class="section brand-story" id="brand-story">
    <div class="container brand-story-layout<?= $photoCount === 0 ? ' is-text-only' : '' ?>">
        <div class="brand-story-text<?= $photoCount > 4 ? ' is-sticky' : '' ?>">
            <?php if ($logo !== ''): ?>
                <img class="brand-story-logo" src="<?= e(upload_url($logo)) ?>" alt="" data-brand-logo>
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
