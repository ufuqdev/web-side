<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$lang = current_lang();
$pageTitle = t('policies_title') . ' — ' . setting('site_name_' . $lang, $lang === 'ar' ? 'أفق الحروف' : 'UFUQ');
$bodyClass = 'legal-page';

require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container legal-copy">
        <header class="section-head">
            <h1><?= e(t('policies_title')) ?></h1>
        </header>
        <?php if ($lang === 'ar'): ?>
            <p>باستخدامك موقع أفق الحروف التجارية فإنك توافق على الشروط والأحكام التالية.</p>
            <h2>قبول الشروط</h2>
            <p>دخولك إلى الموقع أو استخدامه يعني موافقتك على هذه الشروط. إذا لم توافق عليها، يرجى التوقف عن استخدام الموقع.</p>
            <h2>استخدام الموقع</h2>
            <p>المحتوى المنشور على الموقع مخصص للتعريف بالشركة وعلاماتها وخدماتها. لا يجوز نسخ المواد أو إعادة استخدامها دون إذن مسبق.</p>
            <h2>الملكية الفكرية</h2>
            <p>الشعارات والصور والنصوص والعلامات التجارية الظاهرة في الموقع مملوكة لأفق الحروف أو للعلامات التابعة لها، ما لم يُذكر خلاف ذلك.</p>
            <h2>دقة المعلومات</h2>
            <p>نسعى لتحديث معلومات الفروع والمنتجات والتواصل بشكل مستمر، وقد تتغير بعض التفاصيل دون إشعار مسبق.</p>
            <h2>الروابط الخارجية</h2>
            <p>قد يحتوي الموقع على روابط لمواقع أخرى مثل صفحات التوظيف أو الاستبيان أو وسائل التواصل. لسنا مسؤولين عن محتوى تلك المواقع أو سياساتها.</p>
            <h2>التواصل</h2>
            <p>للاستفسار عن هذه الشروط والأحكام، يرجى استخدام صفحة تواصل معنا.</p>
        <?php else: ?>
            <p>By using the Ufuq Al Horouf Trading website, you agree to the following terms and conditions.</p>
            <h2>Acceptance of terms</h2>
            <p>Accessing or using this website means you agree to these terms. If you do not agree, please stop using the website.</p>
            <h2>Use of the website</h2>
            <p>The content on this website is provided to introduce the company, its brands, and its services. Materials may not be copied or reused without prior permission.</p>
            <h2>Intellectual property</h2>
            <p>Logos, images, text, and trademarks shown on this website belong to Ufuq Al Horouf or its brands, unless stated otherwise.</p>
            <h2>Accuracy of information</h2>
            <p>We aim to keep branch, product, and contact information up to date. Some details may change without prior notice.</p>
            <h2>External links</h2>
            <p>The website may link to other sites such as careers, survey, or social media pages. We are not responsible for the content or policies of those websites.</p>
            <h2>Contact</h2>
            <p>For questions about these terms and conditions, please use the contact page.</p>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
