<?php
$lang = current_lang();
$dir = is_rtl() ? 'rtl' : 'ltr';
$siteName = setting('site_name_' . $lang, $lang === 'ar' ? 'أفق الحروف' : 'UFUQ');
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($siteName) ?></title>
    <meta name="description" content="<?= e(setting('about_' . $lang, '')) ?>">
    <link rel="icon" href="<?= e(url('favicon.ico')) ?>?v=round" sizes="any">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= e(url('assets/img/favicon-16x16.png')) ?>?v=round">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(url('assets/img/favicon-32x32.png')) ?>?v=round">
    <link rel="apple-touch-icon" href="<?= e(url('assets/img/apple-touch-icon.png')) ?>?v=round">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Manrope:wght@400;500;600;700&family=Syne:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<header class="site-header" id="top">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>#top" aria-label="<?= e($siteName) ?>">
            <img src="<?= e(url('assets/img/logo-white.png')) ?>" alt="<?= e($siteName) ?>" class="brand-logo">
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="<?= e(t('menu')) ?>">
            <span></span><span></span><span></span>
        </button>
        <nav class="site-nav" id="site-nav">
            <a href="#brands"><?= e(t('nav_brands')) ?></a>
            <a href="#about"><?= e(t('nav_about')) ?></a>
            <a href="#services"><?= e(t('nav_services')) ?></a>
            <a href="#location"><?= e(t('nav_location')) ?></a>
            <a href="#branches"><?= e(t('nav_branches')) ?></a>
            <a href="#gallery"><?= e(t('nav_gallery')) ?></a>
            <a href="#contact"><?= e(t('nav_contact')) ?></a>
            <div class="lang-switch" role="group" aria-label="Language">
                <a class="<?= $lang === 'ar' ? 'active' : '' ?>" href="<?= e(lang_switch_url('ar')) ?>">عربي</a>
                <a class="<?= $lang === 'en' ? 'active' : '' ?>" href="<?= e(lang_switch_url('en')) ?>">EN</a>
            </div>
        </nav>
    </div>
</header>
<main>
