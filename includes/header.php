<?php
$lang = current_lang();
$dir = is_rtl() ? 'rtl' : 'ltr';
$siteName = setting('site_name_' . $lang, $lang === 'ar' ? 'أفق الحروف' : 'UFUQ');
$pageTitle = $pageTitle ?? $siteName;
$pageDescription = $pageDescription ?? (string) setting('about_' . $lang, '');
$navBrands = active_brands();
$wholesaleSlugs = ['hint', 'kib'];
$navWholesale = array_values(array_filter(
    $navBrands,
    static fn(array $brand): bool => in_array(strtolower(trim((string) ($brand['slug'] ?? ''))), $wholesaleSlugs, true)
));
$bodyClass = trim((string) ($bodyClass ?? ''));
$bodyStyle = trim((string) ($bodyStyle ?? ''));
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <link rel="icon" href="<?= e(url('favicon.ico')) ?>?v=round" sizes="any">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= e(url('assets/img/favicon-16x16.png')) ?>?v=round">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(url('assets/img/favicon-32x32.png')) ?>?v=round">
    <link rel="apple-touch-icon" href="<?= e(url('assets/img/apple-touch-icon.png')) ?>?v=round">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=wholesale-1">
</head>
<body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?><?= $bodyStyle !== '' ? ' style="' . e($bodyStyle) . '"' : '' ?>>
<header class="site-header" id="top">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>#top" aria-label="<?= e($siteName) ?>">
            <img src="<?= e(url('assets/img/logo-white.png')) ?>" alt="<?= e($siteName) ?>" class="brand-logo">
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="<?= e(t('menu')) ?>">
            <span></span><span></span><span></span>
        </button>
        <nav class="site-nav" id="site-nav">
            <div class="nav-drop">
                <button class="nav-drop-toggle" type="button" aria-expanded="false" aria-controls="brands-menu">
                    <span><?= e(t('nav_brands')) ?></span>
                    <svg class="nav-drop-caret" viewBox="0 0 12 8" aria-hidden="true" focusable="false">
                        <path d="M1.2 1.6 6 6.2 10.8 1.6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
                <div class="nav-drop-menu" id="brands-menu">
                    <?php foreach ($navBrands as $navBrand): ?>
                        <a href="<?= e(brand_page_url($navBrand)) ?>">
                            <?php if (!empty($navBrand['logo'])): ?>
                                <img src="<?= e(upload_url($navBrand['logo'])) ?>" alt="">
                            <?php endif; ?>
                            <span><?= e(brand_display_name($navBrand)) ?></span>
                        </a>
                    <?php endforeach; ?>
                    <a class="nav-drop-all" href="<?= e(page_section_url('brands')) ?>"><?= e(t('nav_brands_all')) ?></a>
                </div>
            </div>
            <?php if ($navWholesale): ?>
            <div class="nav-drop">
                <button class="nav-drop-toggle" type="button" aria-expanded="false" aria-controls="wholesale-menu">
                    <span><?= e(t('nav_wholesale')) ?></span>
                    <svg class="nav-drop-caret" viewBox="0 0 12 8" aria-hidden="true" focusable="false">
                        <path d="M1.2 1.6 6 6.2 10.8 1.6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
                <div class="nav-drop-menu" id="wholesale-menu">
                    <?php foreach ($navWholesale as $navBrand): ?>
                        <a href="<?= e(brand_page_url($navBrand)) ?>">
                            <?php if (!empty($navBrand['logo'])): ?>
                                <img src="<?= e(upload_url($navBrand['logo'])) ?>" alt="">
                            <?php endif; ?>
                            <span><?= e(brand_display_name($navBrand)) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            <a href="https://survey.ufuq.co" target="_blank" rel="noopener"><?= e(t('nav_services')) ?></a>
            <a href="<?= e(page_section_url('about')) ?>"><?= e(t('nav_about')) ?></a>
            <a href="<?= e(page_section_url('branches')) ?>"><?= e(t('nav_branches')) ?></a>
            <a href="<?= e(page_section_url('location')) ?>"><?= e(t('nav_location')) ?></a>
            <a href="<?= e(url('gallery.php')) ?>"><?= e(t('nav_gallery')) ?></a>
            <a href="<?= e(page_section_url('contact')) ?>"><?= e(t('nav_contact')) ?></a>
            <a href="<?= e('https://www.jisr.net/ar/goodfood-corporation/careers-page?host=1&id=21b99eb8-a6c3-4c81-9e96-c6853c7a90a1') ?>" target="_blank" rel="noopener"><?= e(t('nav_certificates')) ?></a>
            <div class="lang-switch" role="group" aria-label="Language">
                <a class="<?= $lang === 'ar' ? 'active' : '' ?>" href="<?= e(lang_switch_url('ar')) ?>">عربي</a>
                <a class="<?= $lang === 'en' ? 'active' : '' ?>" href="<?= e(lang_switch_url('en')) ?>">EN</a>
            </div>
        </nav>
    </div>
</header>
<main>
