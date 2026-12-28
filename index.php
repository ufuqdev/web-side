<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$lang = current_lang();
$pdo = db();

$banners = $pdo->query('SELECT * FROM banners WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$brands = $pdo->query('SELECT * FROM brands WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$services = $pdo->query('SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$allBranches = $pdo->query('SELECT * FROM branches WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$hqBranches = array_values(array_filter($allBranches, static fn(array $b): bool => ($b['kind'] ?? '') === 'hq'));
$branches = array_values(array_filter($allBranches, static fn(array $b): bool => ($b['kind'] ?? 'branch') !== 'hq'));
$gallery = $pdo->query('SELECT * FROM gallery WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();

$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'contact') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    if ($name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && $message !== '') {
        $stmt = $pdo->prepare('INSERT INTO messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$name, $email, $phone, $subject, $message]);
        $flash = ['type' => 'success', 'text' => t('contact_success')];
    } else {
        $flash = ['type' => 'error', 'text' => t('contact_error')];
    }
}

$mapsUrl = maps_url();
$hqLat = maps_lat();
$hqLng = maps_lng();
$hours = setting('hours_' . $lang, t('contact_hours'));
$hqName = $lang === 'ar' ? 'المقر الرئيسي — بريدة' : 'Head Office — Buraidah';

$hqJson = [[
    'name' => $hqName,
    'address' => (string) setting('address_' . $lang, ''),
    'phone' => (string) setting('phone', ''),
    'lat' => $hqLat,
    'lng' => $hqLng,
]];
if ($hqBranches) {
    $hq = $hqBranches[0];
    $hqJson = [[
        'name' => $lang === 'ar' ? ($hq['name_ar'] ?: $hqName) : ($hq['name_en'] ?: $hqName),
        'address' => $lang === 'ar' ? ($hq['address_ar'] ?: setting('address_ar', '')) : ($hq['address_en'] ?: setting('address_en', '')),
        'phone' => $hq['phone'] ?: (string) setting('phone', ''),
        'lat' => (float) ($hq['lat'] ?: $hqLat),
        'lng' => (float) ($hq['lng'] ?: $hqLng),
    ]];
}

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
}, $branches);

$regions = branch_regions($branches, $lang);

require __DIR__ . '/includes/header.php';
?>

<section class="hero" id="hero">
    <?php if ($banners): ?>
        <div class="hero-carousel" data-slider>
            <?php foreach ($banners as $i => $banner): ?>
                <article class="hero-slide <?= $i === 0 ? 'is-active' : '' ?>" style="--hero-image: url('<?= e(upload_url($banner['image'])) ?>')">
                    <div class="hero-media"></div>
                    <div class="hero-overlay"></div>
                    <div class="container hero-content">
                        <span class="hero-kicker"><?= e(setting('site_name_' . $lang, $lang === 'ar' ? 'أفق الحروف' : 'UFUQ')) ?></span>
                        <h1><?= e(field($banner, 'title')) ?></h1>
                        <p class="hero-sub"><?= e(field($banner, 'subtitle')) ?></p>
                        <div class="hero-actions">
                            <?php if (field($banner, 'cta_label')): ?>
                                <a class="btn btn-accent" href="<?= e($banner['cta_url'] ?: '#brands') ?>"><?= e(field($banner, 'cta_label')) ?></a>
                            <?php endif; ?>
                            <a class="btn btn-ghost-light" href="#branches"><?= e(t('nav_branches')) ?></a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>

            <?php if (count($banners) > 1): ?>
                <div class="hero-controls">
                    <button type="button" class="hero-nav hero-nav-prev" data-prev aria-label="<?= e(t('prev_slide')) ?>">
                        <span></span>
                    </button>
                    <div class="hero-pager">
                        <span class="hero-count" data-count>01 / <?= str_pad((string) count($banners), 2, '0', STR_PAD_LEFT) ?></span>
                        <div class="hero-dots" data-dots>
                            <?php foreach ($banners as $i => $_): ?>
                                <button type="button" class="<?= $i === 0 ? 'is-active' : '' ?>" data-dot="<?= $i ?>" aria-label="<?= $lang === 'ar' ? 'الشريحة' : 'Slide' ?> <?= $i + 1 ?>"></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <button type="button" class="hero-nav hero-nav-next" data-next aria-label="<?= e(t('next_slide')) ?>">
                        <span></span>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="hero-carousel">
            <article class="hero-slide is-active" style="--hero-image: url('<?= e(url('assets/img/banner-1.jpg')) ?>')">
                <div class="hero-media"></div>
                <div class="hero-overlay"></div>
                <div class="container hero-content">
                    <span class="hero-kicker"><?= e(setting('site_name_' . $lang, $lang === 'ar' ? 'أفق الحروف' : 'UFUQ')) ?></span>
                    <h1><?= e($lang === 'ar' ? 'هوية تجارية تجمع علامات مميزة' : 'A commercial identity uniting distinctive brands') ?></h1>
                </div>
            </article>
        </div>
    <?php endif; ?>
</section>

<div class="section-bridge" aria-hidden="true">
    <span></span>
</div>

<section class="section brands" id="brands">
    <div class="container">
        <header class="section-head">
            <span class="section-index">01</span>
            <h2><?= e(t('brands_title')) ?></h2>
            <p><?= e(t('brands_sub')) ?></p>
        </header>
        <div class="brands-grid reveal-stagger">
            <?php foreach ($brands as $brand): ?>
                <a class="brand-item" href="<?= e($brand['url'] ?: '#') ?>" <?= $brand['url'] && $brand['url'] !== '#' ? 'target="_blank" rel="noopener"' : '' ?>>
                    <?php
                    $logo = (string) ($brand['logo'] ?? '');
                    $isPlaceholderLogo = $logo === '' || str_starts_with($logo, 'assets/img/brand-');
                    ?>
                    <?php if (!$isPlaceholderLogo): ?>
                        <img src="<?= e(upload_url($logo)) ?>" alt="<?= e($brand['name']) ?>">
                    <?php else: ?>
                        <span class="brand-fallback"><?= e($brand['name']) ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section about" id="about">
    <div class="container about-layout">
        <div class="about-mark" aria-hidden="true">
            <img src="<?= e(url('assets/img/logo-white.png')) ?>" alt="" class="about-logo">
        </div>
        <div class="about-copy">
            <span class="section-index">02</span>
            <h2><?= e(t('about_title')) ?></h2>
            <p><?= nl2br(e(setting('about_' . $lang, ''))) ?></p>
        </div>
    </div>
</section>

<section class="section services" id="services">
    <div class="container">
        <header class="section-head">
            <span class="section-index">03</span>
            <h2><?= e(t('services_title')) ?></h2>
            <p><?= e(t('services_sub')) ?></p>
        </header>
        <div class="services-grid reveal-stagger">
            <?php foreach ($services as $si => $service): ?>
                <article class="service-item">
                    <span class="service-num"><?= str_pad((string) ($si + 1), 2, '0', STR_PAD_LEFT) ?></span>
                    <h3><?= e(field($service, 'title')) ?></h3>
                    <p><?= e(field($service, 'description')) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section location" id="location">
    <div class="container">
        <header class="section-head">
            <span class="section-index">04</span>
            <h2><?= e(t('location_title')) ?></h2>
            <p><?= e(t('location_sub')) ?></p>
        </header>
        <div class="location-layout">
            <aside class="location-card">
                <span class="location-kicker"><?= e(t('location_hq')) ?></span>
                <h3><?= e(setting('site_name_' . $lang, $hqName)) ?></h3>
                <ul class="location-meta">
                    <li>
                        <small><?= e(t('address_label')) ?></small>
                        <a href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener"><?= e(setting('address_' . $lang, '')) ?></a>
                    </li>
                    <li>
                        <small><?= e(t('phone_label')) ?></small>
                        <a href="tel:<?= e(preg_replace('/\s+/', '', (string) setting('phone', ''))) ?>"><?= e(setting('phone', '')) ?></a>
                    </li>
                    <li>
                        <small><?= e(t('hours_label')) ?></small>
                        <strong><?= e($hours) ?></strong>
                    </li>
                </ul>
                <div class="location-actions">
                    <a class="btn btn-accent" href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener"><?= e(t('location_open_maps')) ?></a>
                    <a class="btn btn-ghost-dark" href="https://www.google.com/maps/dir/?api=1&destination=<?= e((string) $hqLat) ?>,<?= e((string) $hqLng) ?>" target="_blank" rel="noopener"><?= e(t('location_directions')) ?></a>
                </div>
            </aside>
            <div id="location-map" class="location-map" data-branches='<?= e(json_encode($hqJson, JSON_UNESCAPED_UNICODE)) ?>' data-lat="<?= e((string) $hqLat) ?>" data-lng="<?= e((string) $hqLng) ?>"></div>
        </div>
    </div>
</section>

<section class="section branches" id="branches">
    <div class="container">
        <header class="section-head">
            <span class="section-index">05</span>
            <h2><?= e(t('branches_title')) ?></h2>
            <p><?= e(t('branches_sub')) ?></p>
        </header>
        <div class="branch-toolbar">
            <div class="branch-filters" role="tablist" aria-label="<?= e(t('region_label')) ?>">
                <button type="button" class="branch-filter is-active" data-region=""><?= e(t('branches_all')) ?></button>
                <?php foreach ($regions as $regionKey => $regionLabel): ?>
                    <button type="button" class="branch-filter" data-region="<?= e($regionKey) ?>"><?= e($regionLabel) ?></button>
                <?php endforeach; ?>
            </div>
            <p class="branch-count"><strong data-branch-count><?= count($branches) ?></strong> <?= e(t('branches_count')) ?></p>
        </div>
        <div class="branches-layout">
            <div class="branch-list-wrap">
                <ul class="branch-list" data-branch-list>
                    <?php foreach ($branches as $branch): ?>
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

<section class="section gallery" id="gallery">
    <div class="container">
        <header class="section-head">
            <span class="section-index">06</span>
            <h2><?= e(t('gallery_title')) ?></h2>
            <p><?= e(t('gallery_sub')) ?></p>
        </header>
        <div class="gallery-grid reveal-stagger">
            <?php foreach ($gallery as $item): ?>
                <button type="button" class="gallery-item" data-lightbox="<?= e(upload_url($item['image'])) ?>" aria-label="<?= e(field($item, 'title')) ?>">
                    <img src="<?= e(upload_url($item['image'])) ?>" alt="<?= e(field($item, 'title')) ?>" loading="lazy">
                    <span><?= e(field($item, 'title')) ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section contact" id="contact">
    <div class="container">
        <header class="section-head">
            <span class="section-index">07</span>
            <h2><?= e(t('contact_title')) ?></h2>
            <p><?= e(t('contact_sub')) ?></p>
        </header>
        <div class="contact-shell">
            <aside class="contact-panel">
                <img src="<?= e(url('assets/img/logo-white.png')) ?>" alt="<?= e(setting('site_name_' . $lang, 'UFUQ')) ?>" class="contact-logo">
                <h3><?= e(t('contact_panel_title')) ?></h3>
                <p><?= e(t('contact_panel_text')) ?></p>
                <ul class="contact-cards">
                    <li>
                        <span class="contact-ico" aria-hidden="true"></span>
                        <div>
                            <small><?= e(t('phone_label')) ?></small>
                            <a href="tel:<?= e(preg_replace('/\s+/', '', (string) setting('phone', ''))) ?>"><?= e(setting('phone', '')) ?></a>
                        </div>
                    </li>
                    <li>
                        <span class="contact-ico mail" aria-hidden="true"></span>
                        <div>
                            <small><?= e(t('email_label')) ?></small>
                            <a href="mailto:<?= e(setting('email', '')) ?>"><?= e(setting('email', '')) ?></a>
                        </div>
                    </li>
                    <li>
                        <span class="contact-ico pin" aria-hidden="true"></span>
                        <div>
                            <small><?= e(t('address_label')) ?></small>
                            <a href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener"><?= e(setting('address_' . $lang, '')) ?></a>
                        </div>
                    </li>
                </ul>
                <p class="contact-hours"><?= e($hours) ?></p>
                <a class="contact-map-link" href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener"><?= e(t('location_open_maps')) ?></a>
                <div class="social-links">
                    <?php if (setting('social_instagram')): ?><a href="<?= e(setting('social_instagram')) ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
                    <?php if (setting('social_twitter')): ?><a href="<?= e(setting('social_twitter')) ?>" target="_blank" rel="noopener">X</a><?php endif; ?>
                    <?php if (setting('social_linkedin')): ?><a href="<?= e(setting('social_linkedin')) ?>" target="_blank" rel="noopener">LinkedIn</a><?php endif; ?>
                </div>
            </aside>
            <form class="contact-form" method="post" action="#contact">
                <input type="hidden" name="form" value="contact">
                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['text']) ?></div>
                <?php endif; ?>
                <label>
                    <?= e(t('contact_name')) ?>
                    <input type="text" name="name" required>
                </label>
                <label>
                    <?= e(t('contact_email')) ?>
                    <input type="email" name="email" required>
                </label>
                <label>
                    <?= e(t('contact_phone')) ?>
                    <input type="text" name="phone">
                </label>
                <label>
                    <?= e(t('contact_subject')) ?>
                    <input type="text" name="subject">
                </label>
                <label class="full">
                    <?= e(t('contact_message')) ?>
                    <textarea name="message" rows="5" required></textarea>
                </label>
                <button type="submit" class="btn btn-accent"><?= e(t('contact_send')) ?></button>
            </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
