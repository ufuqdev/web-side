<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$lang = current_lang();
$pdo = db();

$banners = $pdo->query('SELECT * FROM banners WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$brands = $pdo->query('SELECT * FROM brands WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$services = $pdo->query('SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$goals = $pdo->query("SELECT * FROM goals WHERE is_active = 1 AND kind = 'goal' ORDER BY sort_order, id")->fetchAll();
$companyValues = $pdo->query("SELECT * FROM goals WHERE is_active = 1 AND kind = 'value' ORDER BY sort_order, id")->fetchAll();
$certificates = $pdo->query('SELECT * FROM certificates WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$allBranches = $pdo->query('SELECT * FROM branches WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$hqBranches = array_values(array_filter($allBranches, static fn(array $b): bool => ($b['kind'] ?? '') === 'hq'));
$branches = array_values(array_filter($allBranches, static fn(array $b): bool => ($b['kind'] ?? 'branch') !== 'hq'));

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
                        <h1><?= e(field($banner, 'title')) ?></h1>
                        <p class="hero-sub"><?= e(field($banner, 'subtitle')) ?></p>
                        <div class="hero-actions">
                            <?php if (field($banner, 'cta_label')): ?>
                                <?php $ctaUrl = $banner['cta_url'] ?: '#brands'; ?>
                                <a class="btn btn-accent" href="<?= e($ctaUrl === '#gallery' ? url('gallery.php') : $ctaUrl) ?>"><?= e(field($banner, 'cta_label')) ?></a>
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
            <h2><?= e(t('brands_title')) ?></h2>
            <?php if ($sub = section_text('brands_sub')): ?><p><?= e($sub) ?></p><?php endif; ?>
        </header>
        <div class="brands-grid reveal-stagger">
            <?php foreach ($brands as $brand): ?>
                <?php
                $logo = (string) ($brand['logo'] ?? '');
                $isPlaceholderLogo = $logo === '' || str_starts_with($logo, 'assets/img/brand-');
                ?>
                <a class="brand-item" href="<?= e(brand_page_url($brand)) ?>">
                    <?php if (!$isPlaceholderLogo): ?>
                        <img src="<?= e(upload_url($logo)) ?>" alt="<?= e(brand_display_name($brand)) ?>">
                    <?php else: ?>
                        <span class="brand-fallback"><?= e(brand_display_name($brand)) ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section services" id="services">
    <div class="container">
        <header class="section-head">
            <h2><?= e(t('services_title')) ?></h2>
            <?php if ($sub = section_text('services_sub')): ?><p><?= e($sub) ?></p><?php endif; ?>
        </header>
        <div class="services-grid reveal-stagger">
            <?php foreach ($services as $service): ?>
                <article class="service-item">
                    <span class="service-icon" aria-hidden="true">
                        <img src="<?= e(service_icon_src($service)) ?>" alt="">
                    </span>
                    <div class="service-copy">
                        <h3><?= e(field($service, 'title')) ?></h3>
                        <p><?= e(field($service, 'description')) ?></p>
                    </div>
                </article>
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
            <h2><?= e(t('about_title')) ?></h2>
            <p><?= nl2br(e(setting('about_' . $lang, ''))) ?></p>
        </div>
    </div>
</section>

<?php if ($goals): ?>
<section class="section goals" id="goals">
    <div class="container">
        <header class="section-head">
            <h2><?= e(section_text('goals_title') ?: t('goals_title')) ?></h2>
            <?php if ($sub = section_text('goals_sub')): ?><p><?= e($sub) ?></p><?php endif; ?>
        </header>
        <div class="goals-grid reveal-stagger">
            <?php foreach ($goals as $goal): ?>
                <article class="goal-card">
                    <?php if (!empty($goal['icon'])): ?>
                        <span class="goal-icon"><img src="<?= e(upload_url($goal['icon'])) ?>" alt=""></span>
                    <?php endif; ?>
                    <h3><?= e(field($goal, 'title')) ?></h3>
                    <p><?= e(field($goal, 'description')) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($companyValues): ?>
<section class="section values" id="values">
    <div class="container">
        <header class="section-head">
            <h2><?= e(section_text('values_title') ?: t('values_title')) ?></h2>
            <?php if ($sub = section_text('values_sub')): ?><p><?= e($sub) ?></p><?php endif; ?>
        </header>
        <div class="values-grid reveal-stagger">
            <?php foreach ($companyValues as $value): ?>
                <article class="value-card">
                    <?php if (!empty($value['icon'])): ?>
                        <?php // Transparent formats are repainted gold by CSS; others are shown as uploaded. ?>
                        <span class="value-icon" aria-hidden="true">
                            <?php if (in_array(strtolower(pathinfo($value['icon'], PATHINFO_EXTENSION)), ['svg', 'png', 'webp'], true)): ?>
                                <span class="value-glyph" style="--icon: url('<?= e(upload_url($value['icon'])) ?>')"></span>
                            <?php else: ?>
                                <img src="<?= e(upload_url($value['icon'])) ?>" alt="">
                            <?php endif; ?>
                        </span>
                    <?php endif; ?>
                    <h3><?= e(field($value, 'title')) ?></h3>
                    <?php if ($description = field($value, 'description')): ?><p><?= e($description) ?></p><?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section branches" id="branches">
    <div class="container">
        <header class="section-head">
            <h2><?= e(t('branches_title')) ?></h2>
            <?php if ($sub = section_text('branches_sub')): ?><p><?= e($sub) ?></p><?php endif; ?>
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

<section class="section location" id="location">
    <div class="container">
        <header class="section-head">
            <h2><?= e(t('location_title')) ?></h2>
            <?php if ($sub = section_text('location_sub')): ?><p><?= e($sub) ?></p><?php endif; ?>
        </header>
        <div class="contact-shell location-layout">
            <aside class="contact-panel location-card">
                <span class="location-kicker"><?= e(t('location_hq')) ?></span>
                <h3><?= e(setting('site_name_' . $lang, $hqName)) ?></h3>
                <ul class="contact-cards">
                    <li>
                        <span class="contact-ico pin" aria-hidden="true"></span>
                        <div>
                            <small><?= e(t('address_label')) ?></small>
                            <a href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener"><?= e(setting('address_' . $lang, '')) ?></a>
                        </div>
                    </li>
                    <li>
                        <span class="contact-ico" aria-hidden="true"></span>
                        <div>
                            <small><?= e(t('phone_label')) ?></small>
                            <a href="tel:<?= e(preg_replace('/\s+/', '', (string) setting('phone', ''))) ?>"><?= e(setting('phone', '')) ?></a>
                        </div>
                    </li>
                    <li>
                        <span class="contact-ico clock" aria-hidden="true"></span>
                        <div>
                            <small><?= e(t('hours_label')) ?></small>
                            <strong><?= e($hours) ?></strong>
                        </div>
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

<section class="section contact" id="contact">
    <div class="container">
        <header class="section-head">
            <h2><?= e(t('contact_title')) ?></h2>
            <?php if ($sub = section_text('contact_sub')): ?><p><?= e($sub) ?></p><?php endif; ?>
        </header>
        <div class="contact-shell">
            <aside class="contact-panel">
                <img src="<?= e(url('assets/img/logo-white.png')) ?>" alt="<?= e(setting('site_name_' . $lang, 'UFUQ')) ?>" class="contact-logo">
                <h3><?= e(t('contact_panel_title')) ?></h3>
                <?php if ($sub = section_text('contact_panel_text')): ?><p><?= e($sub) ?></p><?php endif; ?>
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
                <?php if ($whatsapp = whatsapp_url()): ?>
                    <a class="btn btn-whatsapp" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener">
                        <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" fill="currentColor"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.9 9.9 0 0 0 4.74 1.21c5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm0 18.15a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.22 8.22 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.24-8.24 4.54 0 8.24 3.7 8.24 8.24 0 4.54-3.7 8.24-8.24 8.24zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.12-.17.25-.64.81-.78.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.38.11-.51.11-.11.25-.29.37-.43.12-.14.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.22.25-.86.85-.86 2.07s.89 2.4 1.01 2.56c.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.67-1.18.21-.58.21-1.07.14-1.18-.06-.1-.22-.16-.47-.29z"/></svg>
                        <span><?= e(t('whatsapp_button')) ?></span>
                    </a>
                <?php endif; ?>
                <p class="contact-hours"><?= e($hours) ?></p>
                <a class="contact-map-link" href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener"><?= e(t('location_open_maps')) ?></a>
                <div class="social-links">
                    <?php if (setting('social_instagram')): ?>
                        <a href="<?= e(setting('social_instagram')) ?>" target="_blank" rel="noopener" aria-label="Instagram" title="Instagram">
                            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r="1.2" fill="currentColor" stroke="none"/></svg>
                        </a>
                    <?php endif; ?>
                    <?php if (setting('social_twitter')): ?>
                        <a href="<?= e(setting('social_twitter')) ?>" target="_blank" rel="noopener" aria-label="X" title="X">
                            <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        </a>
                    <?php endif; ?>
                    <?php if (setting('social_linkedin')): ?>
                        <a href="<?= e(setting('social_linkedin')) ?>" target="_blank" rel="noopener" aria-label="LinkedIn" title="LinkedIn">
                            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="currentColor"><path d="M20.45 20.45h-3.55v-5.57c0-1.33-.03-3.04-1.85-3.04-1.86 0-2.14 1.45-2.14 2.94v5.67H9.35V9h3.41v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.46v6.28zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 0 1 0 4.12zM7.12 20.45H3.56V9h3.56v11.45z"/></svg>
                        </a>
                    <?php endif; ?>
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
                    <textarea name="message" rows="4" required></textarea>
                </label>
                <button type="submit" class="btn btn-accent"><?= e(t('contact_send')) ?></button>
            </form>
        </div>
    </div>
</section>

<?php if ($certificates): ?>
<section class="section certificates" id="certificates">
    <div class="container">
        <header class="certs-head">
            <span></span>
            <h2><?= e(t('certificates_title')) ?></h2>
            <span></span>
        </header>
        <?php if ($sub = section_text('certificates_sub')): ?><p class="certs-sub"><?= e($sub) ?></p><?php endif; ?>
        <div class="certs-grid reveal-stagger">
            <?php foreach ($certificates as $certificate): ?>
                <article class="cert-card">
                    <?php
                    $certTitle = field($certificate, 'title');
                    $certDescription = field($certificate, 'description');
                    ?>
                    <?php if (!empty($certificate['image'])): ?>
                        <img src="<?= e(upload_url($certificate['image'])) ?>" alt="<?= e($certDescription ?: $certTitle) ?>">
                    <?php endif; ?>
                    <?php if ($certTitle !== ''): ?>
                        <h3><?= e($certTitle) ?></h3>
                    <?php endif; ?>
                    <?php if ($certDescription !== ''): ?>
                        <p><?= e($certDescription) ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
