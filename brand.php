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
$catalogUrl = brand_href($brand['catalog_url'] ?? '');
$brandSocials = array_values(array_filter([
    ['key' => 'instagram', 'label' => 'Instagram', 'url' => brand_href($brand['instagram_url'] ?? '')],
    ['key' => 'tiktok', 'label' => 'TikTok', 'url' => brand_href($brand['tiktok_url'] ?? '')],
    ['key' => 'x', 'label' => 'X', 'url' => brand_href($brand['x_url'] ?? '')],
], static fn(array $item): bool => $item['url'] !== ''));
$isWholesaleBrand = brand_is_wholesale($brand);
$wholesaleWhatsapp = wholesale_whatsapp_url();
$wholesaleEmail = wholesale_email();
$wholesaleMailto = $wholesaleEmail !== '' ? 'mailto:' . $wholesaleEmail : '';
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
            <?php if ($isWholesaleBrand): ?>
                <div class="brand-hero-actions">
                    <?php if ($catalogUrl !== ''): ?>
                        <a class="btn btn-accent" href="<?= e($catalogUrl) ?>" target="_blank" rel="noopener"><?= e(t('brand_open_catalog')) ?></a>
                    <?php endif; ?>
                    <?php if ($relatedBranches): ?>
                        <a class="btn btn-ghost-light" href="#brand-branches"><?= e(t('brand_visit_branches')) ?></a>
                    <?php endif; ?>
                    <div class="brand-hero-icons">
                        <?php if ($website !== ''): ?>
                            <a href="<?= e($website) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('brand_website')) ?>" title="<?= e(t('brand_website')) ?>">
                                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a15 15 0 0 1 0 18"/><path d="M12 3a15 15 0 0 0 0 18"/></svg>
                            </a>
                        <?php endif; ?>
                        <?php if ($wholesaleWhatsapp !== ''): ?>
                            <a class="is-whatsapp" href="<?= e($wholesaleWhatsapp) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('wholesale_whatsapp')) ?>" title="<?= e(t('wholesale_whatsapp')) ?>">
                                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="currentColor"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.9 9.9 0 0 0 4.74 1.21c5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm0 18.15a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.22 8.22 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.24-8.24 4.54 0 8.24 3.7 8.24 8.24 0 4.54-3.7 8.24-8.24 8.24zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.12-.17.25-.64.81-.78.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.38.11-.51.11-.11.25-.29.37-.43.12-.14.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.22.25-.86.85-.86 2.07s.89 2.4 1.01 2.56c.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.67-1.18.21-.58.21-1.07.14-1.18-.06-.1-.22-.16-.47-.29z"/></svg>
                            </a>
                        <?php endif; ?>
                        <?php if ($wholesaleMailto !== ''): ?>
                            <a class="is-email" href="<?= e($wholesaleMailto) ?>" aria-label="<?= e(t('wholesale_email')) ?>" title="<?= e(t('wholesale_email')) ?>">
                                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php elseif ($website !== '' || $relatedBranches): ?>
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
