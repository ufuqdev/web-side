<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$lang = current_lang();
$pageTitle = t('privacy_title') . ' — ' . setting('site_name_' . $lang, $lang === 'ar' ? 'أفق الحروف' : 'UFUQ');
$bodyClass = 'legal-page';

require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container legal-copy">
        <header class="section-head">
            <h1><?= e(t('privacy_title')) ?></h1>
        </header>
        <?php if ($lang === 'ar'): ?>
            <p>تحترم أفق الحروف التجارية خصوصية زوار الموقع والعملاء. توضح هذه الصفحة البيانات التي نجمعها وكيف نستخدمها، والسياسة العامة لاستخدام الموقع.</p>
            <h2>البيانات التي نجمعها</h2>
            <p>قد نجمع الاسم والبريد الإلكتروني ورقم الجوال والرسالة عند استخدام نموذج التواصل، إضافة إلى بيانات تقنية أساسية مثل نوع المتصفح وعنوان IP لتحسين عمل الموقع.</p>
            <h2>استخدام البيانات</h2>
            <ul>
                <li>الرد على الاستفسارات وطلبات الجملة والتوظيف.</li>
                <li>تحسين خدمات الموقع وتجربة الزوار.</li>
                <li>الالتزام بالمتطلبات النظامية عند الحاجة.</li>
            </ul>
            <h2>مشاركة البيانات</h2>
            <p>لا نبيع البيانات الشخصية. قد نشاركها فقط مع مزودي الخدمة اللازمين لتشغيل الموقع أو عند طلب جهة مختصة وفق الأنظمة المعمول بها.</p>
            <h2>ملفات الارتباط</h2>
            <p>يستخدم الموقع ملفات ارتباط ضرورية مثل تفضيل اللغة. يمكنك التحكم بها من إعدادات المتصفح.</p>
            <h2>سياسة استخدام الموقع</h2>
            <p>المحتوى المنشور على الموقع مخصص للتعريف بالشركة وعلاماتها وخدماتها. لا يجوز نسخ المواد أو إعادة استخدامها دون إذن مسبق.</p>
            <h2>الملكية الفكرية</h2>
            <p>الشعارات والصور والنصوص والعلامات التجارية الظاهرة في الموقع مملوكة لأفق الحروف أو للعلامات التابعة لها، ما لم يُذكر خلاف ذلك.</p>
            <h2>دقة المعلومات</h2>
            <p>نسعى لتحديث معلومات الفروع والمنتجات والتواصل بشكل مستمر، وقد تتغير بعض التفاصيل دون إشعار مسبق.</p>
            <h2>التواصل</h2>
            <p>لأي استفسار حول الخصوصية أو السياسة، يمكن التواصل عبر صفحة تواصل معنا أو البريد المسجل في الموقع.</p>
        <?php else: ?>
            <p>Ufuq Al Horouf Trading respects the privacy of website visitors and customers. This page explains what information we collect, how we use it, and the general policy for using the website.</p>
            <h2>Information we collect</h2>
            <p>We may collect your name, email, phone number, and message when you use the contact form, along with basic technical data such as browser type and IP address to keep the website working properly.</p>
            <h2>How we use information</h2>
            <ul>
                <li>To respond to inquiries, wholesale requests, and career applications.</li>
                <li>To improve the website and visitor experience.</li>
                <li>To meet legal requirements when needed.</li>
            </ul>
            <h2>Sharing information</h2>
            <p>We do not sell personal data. We may share it only with service providers needed to operate the website, or when required by a competent authority under applicable regulations.</p>
            <h2>Cookies</h2>
            <p>The website uses necessary cookies, such as language preference. You can control cookies from your browser settings.</p>
            <h2>Website policy</h2>
            <p>The content on this website is provided to introduce the company, its brands, and its services. Materials may not be copied or reused without prior permission.</p>
            <h2>Intellectual property</h2>
            <p>Logos, images, text, and trademarks shown on this website belong to Ufuq Al Horouf or its brands, unless stated otherwise.</p>
            <h2>Accuracy of information</h2>
            <p>We aim to keep branch, product, and contact information up to date. Some details may change without prior notice.</p>
            <h2>Contact</h2>
            <p>For privacy or policy questions, please use the contact page or the email address published on this website.</p>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
