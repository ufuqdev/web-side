<?php
$lang = current_lang();
$siteName = setting('site_name_' . $lang, 'UFUQ');
$year = date('Y');
$mapsUrl = maps_url();
$hours = setting('hours_' . $lang, t('contact_hours'));
?>
</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <img src="<?= e(url('assets/img/logo-white.png')) ?>" alt="<?= e($siteName) ?>" class="footer-logo">
            <p><?= e(mb_substr((string) setting('about_' . $lang, ''), 0, 120)) ?>…</p>
        </div>
        <div class="footer-links">
            <a href="<?= e(page_section_url('brands')) ?>"><?= e(t('nav_brands')) ?></a>
            <a href="<?= e(page_section_url('about')) ?>"><?= e(t('nav_about')) ?></a>
            <a href="<?= e(page_section_url('services')) ?>"><?= e(t('nav_services')) ?></a>
            <a href="<?= e(page_section_url('certificates')) ?>"><?= e(t('nav_certificates')) ?></a>
            <a href="<?= e(page_section_url('location')) ?>"><?= e(t('nav_location')) ?></a>
            <a href="<?= e(page_section_url('branches')) ?>"><?= e(t('nav_branches')) ?></a>
            <a href="<?= e(page_section_url('gallery')) ?>"><?= e(t('nav_gallery')) ?></a>
            <a href="<?= e(page_section_url('contact')) ?>"><?= e(t('nav_contact')) ?></a>
        </div>
        <div class="footer-contact">
            <p><strong><?= e(t('phone_label')) ?></strong> <a href="tel:<?= e(preg_replace('/\s+/', '', (string) setting('phone', ''))) ?>"><?= e(setting('phone', '')) ?></a></p>
            <p><strong><?= e(t('email_label')) ?></strong> <a href="mailto:<?= e(setting('email', '')) ?>"><?= e(setting('email', '')) ?></a></p>
            <p><strong><?= e(t('address_label')) ?></strong> <a href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener"><?= e(setting('address_' . $lang, '')) ?></a></p>
            <p><strong><?= e(t('hours_label')) ?></strong> <?= e($hours) ?></p>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <p>&copy; <?= e($year) ?> <?= e($siteName) ?>. <?= e(t('rights')) ?>.</p>
        </div>
    </div>
</footer>

<div class="lightbox" id="lightbox" hidden>
    <button type="button" class="lightbox-close" aria-label="<?= e(t('close')) ?>">&times;</button>
    <img src="" alt="">
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body>
</html>
