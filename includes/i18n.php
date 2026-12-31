<?php
declare(strict_types=1);

function current_lang(): string
{
    static $lang = null;
    if ($lang !== null) {
        return $lang;
    }

    if (isset($_GET['lang']) && in_array($_GET['lang'], ['ar', 'en'], true)) {
        if (!headers_sent()) {
            setcookie('ufuq_lang', $_GET['lang'], [
                'expires' => time() + 60 * 60 * 24 * 365,
                'path' => '/',
                'samesite' => 'Lax',
            ]);
        }
        $lang = $_GET['lang'];
        return $lang;
    }
    if (!empty($_COOKIE['ufuq_lang']) && in_array($_COOKIE['ufuq_lang'], ['ar', 'en'], true)) {
        $lang = $_COOKIE['ufuq_lang'];
        return $lang;
    }
    $lang = 'ar';
    return $lang;
}

function is_rtl(): bool
{
    return current_lang() === 'ar';
}

/**
 * Section descriptions editable from the dashboard (admin/sections.php).
 * A saved empty value hides the line; an unsaved one uses the built-in text.
 */
function section_text(string $key, ?string $lang = null): string
{
    $lang = $lang ?? current_lang();
    $default = t($key, $lang);
    if ($default === $key) {
        $default = '';
    }
    return trim((string) setting($key . '_' . $lang, $default));
}

function t(string $key, ?string $lang = null): string
{
    static $strings = [
        'ar' => [
            'nav_about' => 'عن الشركة',
            'nav_brands' => 'علاماتنا',
            'nav_brands_all' => 'كل العلامات',
            'nav_wholesale' => 'الجملة',
            'wholesale_contact' => 'تواصل للجملة',
            'wholesale_manager' => 'مدير المبيعات',
            'wholesale_email' => 'بريد المبيعات',
            'wholesale_whatsapp' => 'واتساب المبيعات',
            'brand_open_catalog' => 'Catalog',
            'nav_services' => 'الاستبيان',
            'nav_certificates' => 'انضم إلينا',
            'nav_branches' => 'فروعنا',
            'nav_location' => 'موقعنا',
            'nav_gallery' => 'المعرض',
            'nav_contact' => 'تواصل معنا',
            'about_title' => 'عن أفق الحروف',
            'brands_title' => 'علاماتنا التجارية',
            'brands_sub' => 'محفظة علامات مميزة تحت مظلة واحدة',
            'services_title' => 'خدماتنا',
            'services_sub' => 'حلول متكاملة لهوية ونمو العلامات',
            'certificates_title' => 'اعتماداتنا',
            'branches_title' => 'فروعنا',
            'branches_sub' => 'فروع علامات أفق الحروف في الرياض والقصيم',
            'branches_all' => 'كل المناطق',
            'branches_count' => 'فرع',
            'branches_empty' => 'لا توجد فروع في هذه المنطقة.',
            'branches_open' => 'عرض على الخريطة',
            'city_label' => 'المدينة',
            'region_label' => 'المنطقة',
            'brand_label' => 'العلامة',
            'location_title' => 'موقعنا',
            'location_sub' => 'المقر الرئيسي لشركة أفق الحروف في بريدة',
            'location_hq' => 'المقر الرئيسي',
            'location_open_maps' => 'افتح في خرائط Google',
            'location_directions' => 'احصل على الاتجاهات',
            'hours_label' => 'ساعات العمل',
            'gallery_title' => 'المعرض',
            'goals_title' => 'أهدافنا الإستراتيجية 2030',
            'values_title' => 'قيم أفق الحروف',
            'goals_sub' => 'ما نسعى إلى تحقيقه',
            'values_sub' => 'المبادئ التي نعمل بها',
            'gallery_sub' => 'لحظات من عالم أفق الحروف',
            'contact_title' => 'تواصل معنا',
            'contact_sub' => 'نسعد باستقبال استفساراتكم',
            'contact_name' => 'الاسم',
            'contact_email' => 'البريد الإلكتروني',
            'contact_phone' => 'الجوال',
            'contact_subject' => 'الموضوع',
            'contact_message' => 'الرسالة',
            'contact_send' => 'إرسال',
            'contact_success' => 'تم إرسال رسالتك بنجاح. شكراً لتواصلك معنا.',
            'contact_error' => 'تعذر إرسال الرسالة. يرجى المحاولة مرة أخرى.',
            'phone_label' => 'الهاتف',
            'whatsapp_button' => 'تواصل عبر واتساب',
            'email_label' => 'البريد',
            'address_label' => 'العنوان',
            'follow_us' => 'تابعنا',
            'contact_panel_title' => 'نسعد بتواصلكم',
            'contact_panel_text' => 'للاستفسارات والشراكات، تواصل معنا مباشرة أو أرسل رسالتك من النموذج.',
            'contact_hours' => 'يومياً عدا الجمعة · 10:00 صباحاً — 6:00 مساءً',
            'rights' => 'جميع الحقوق محفوظة',
            'footer_privacy' => 'سياسة الخصوصية',
            'footer_terms' => 'الشروط والأحكام',
            'footer_contact' => 'تواصل معنا',
            'privacy_title' => 'سياسة الخصوصية',
            'policies_title' => 'الشروط والأحكام',
            'menu' => 'القائمة',
            'close' => 'إغلاق',
            'prev_slide' => 'الشريحة السابقة',
            'next_slide' => 'الشريحة التالية',
            'brand_page_kicker' => 'من أفق الحروف',
            'brand_visit_site' => 'زيارة الموقع',
            'brand_visit_branches' => 'زيارة الفروع',
            'brand_about_title' => 'عن %s',
            'brand_stat_branches' => 'عدد الفروع',
            'brand_stat_regions' => 'المناطق',
            'brand_about_sub' => 'القصة والتجربة',
            'brand_about_empty' => 'سيتم إضافة النبذة قريباً.',
            'brand_gallery_title' => 'معرض العلامة',
            'brand_gallery_sub' => 'لقطات من عالم العلامة',
            'brand_website' => 'الموقع',
            'brand_branches_title' => 'فروع %s',
            'brand_branches_sub' => 'تعرّف على أقرب فرع إليك',
        ],
        'en' => [
            'nav_about' => 'About',
            'nav_brands' => 'Brands',
            'nav_brands_all' => 'All brands',
            'nav_wholesale' => 'Wholesale',
            'wholesale_contact' => 'Contact for Wholesale',
            'wholesale_manager' => 'Sales Manager',
            'wholesale_email' => 'Sales email',
            'wholesale_whatsapp' => 'Sales WhatsApp',
            'brand_open_catalog' => 'Catalog',
            'nav_services' => 'Survey',
            'nav_certificates' => 'Join Us',
            'nav_branches' => 'Branches',
            'nav_location' => 'Location',
            'nav_gallery' => 'Gallery',
            'nav_contact' => 'Contact',
            'about_title' => 'About UFUQ',
            'brands_title' => 'Our Brands',
            'brands_sub' => 'A portfolio of distinctive brands under one umbrella',
            'services_title' => 'Our Services',
            'services_sub' => 'Integrated solutions for brand identity and growth',
            'certificates_title' => 'Accreditations',
            'branches_title' => 'Our Branches',
            'branches_sub' => 'Ufuq Al Horouf brand locations in Riyadh and Qassim',
            'branches_all' => 'All regions',
            'branches_count' => 'branches',
            'branches_empty' => 'No branches in this region.',
            'branches_open' => 'Show on map',
            'city_label' => 'City',
            'region_label' => 'Region',
            'brand_label' => 'Brand',
            'location_title' => 'Our Location',
            'location_sub' => 'Ufuq Al Horouf headquarters in Buraidah',
            'location_hq' => 'Head Office',
            'location_open_maps' => 'Open in Google Maps',
            'location_directions' => 'Get directions',
            'hours_label' => 'Working hours',
            'gallery_title' => 'Gallery',
            'goals_title' => 'Our 2030 strategic goals',
            'values_title' => 'UFUQ values',
            'goals_sub' => 'What we are working to achieve',
            'values_sub' => 'The principles we work by',
            'gallery_sub' => 'Moments from the world of UFUQ',
            'contact_title' => 'Contact Us',
            'contact_sub' => 'We welcome your inquiries',
            'contact_name' => 'Name',
            'contact_email' => 'Email',
            'contact_phone' => 'Phone',
            'contact_subject' => 'Subject',
            'contact_message' => 'Message',
            'contact_send' => 'Send',
            'contact_success' => 'Your message was sent successfully. Thank you.',
            'contact_error' => 'Could not send the message. Please try again.',
            'phone_label' => 'Phone',
            'whatsapp_button' => 'Chat on WhatsApp',
            'email_label' => 'Email',
            'address_label' => 'Address',
            'follow_us' => 'Follow Us',
            'contact_panel_title' => 'We would love to hear from you',
            'contact_panel_text' => 'For inquiries and partnerships, reach us directly or send a message through the form.',
            'contact_hours' => 'Daily except Friday · 10:00 AM — 6:00 PM',
            'rights' => 'All rights reserved',
            'footer_privacy' => 'Privacy Policy',
            'footer_terms' => 'Terms & Conditions',
            'footer_contact' => 'Contact Us',
            'privacy_title' => 'Privacy Policy',
            'policies_title' => 'Terms & Conditions',
            'menu' => 'Menu',
            'close' => 'Close',
            'prev_slide' => 'Previous slide',
            'next_slide' => 'Next slide',
            'brand_page_kicker' => 'By UFUQ',
            'brand_visit_site' => 'Visit website',
            'brand_visit_branches' => 'Visit branches',
            'brand_about_title' => 'About %s',
            'brand_stat_branches' => 'Branches',
            'brand_stat_regions' => 'Regions',
            'brand_about_sub' => 'The story and experience',
            'brand_about_empty' => 'The story will be added soon.',
            'brand_gallery_title' => 'Brand gallery',
            'brand_gallery_sub' => 'Moments from the brand world',
            'brand_website' => 'Website',
            'brand_branches_title' => '%s branches',
            'brand_branches_sub' => 'Find the location nearest you',
        ],
    ];

    $lang = $lang ?? current_lang();
    return $strings[$lang][$key] ?? $key;
}

function field(array $row, string $base): string
{
    $lang = current_lang();
    $key = $base . '_' . $lang;
    if (!empty($row[$key])) {
        return (string) $row[$key];
    }
    $fallback = $base . '_' . ($lang === 'ar' ? 'en' : 'ar');
    return (string) ($row[$fallback] ?? '');
}

function lang_switch_url(string $target): string
{
    $params = $_GET;
    $params['lang'] = $target;
    $query = http_build_query($params);
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    return $path . ($query ? '?' . $query : '');
}
