<?php
$lang = current_lang();
$siteName = setting('site_name_' . $lang, 'UFUQ');
$year = '2027';
?>
</main>
<footer class="site-footer">
    <div class="footer-bottom">
        <div class="container">
            <nav class="footer-links" aria-label="<?= e($lang === 'ar' ? 'روابط التذييل' : 'Footer links') ?>">
                <a href="<?= e(url('privacy.php')) ?>"><?= e(t('footer_privacy')) ?></a>
                <span class="footer-sep" aria-hidden="true">|</span>
                <a href="<?= e(url('policies.php')) ?>"><?= e(t('footer_terms')) ?></a>
                <span class="footer-sep" aria-hidden="true">|</span>
                <a href="<?= e(page_section_url('contact')) ?>"><?= e(t('footer_contact')) ?></a>
            </nav>
            <p>&copy; <?= e($year) ?> <?= e($siteName) ?>. <?= e(t('rights')) ?>.</p>
        </div>
    </div>
</footer>

<div class="lightbox" id="lightbox" hidden>
    <button type="button" class="lightbox-close" aria-label="<?= e(t('close')) ?>">&times;</button>
    <img src="" alt="">
    <?php if (($bodyClass ?? '') === 'gallery-page'): ?>
        <button type="button" class="lightbox-nav lightbox-prev" data-lightbox-prev aria-label="<?= $lang === 'ar' ? 'الصورة السابقة' : 'Previous photo' ?>">&lsaquo;</button>
        <button type="button" class="lightbox-nav lightbox-next" data-lightbox-next aria-label="<?= $lang === 'ar' ? 'الصورة التالية' : 'Next photo' ?>">&rsaquo;</button>
        <p class="lightbox-caption"><span data-lightbox-caption></span><span data-lightbox-count dir="ltr"></span></p>
    <?php endif; ?>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="<?= e(url('assets/js/main.js')) ?>?v=gray-theme-898989"></script>
</body>
</html>
