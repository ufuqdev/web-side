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

function t(string $key): string
{
    static $strings = [
        'ar' => [
            'nav_about' => 'عن الشركة',
            'nav_brands' => 'علاماتنا',
            'nav_services' => 'خدماتنا',
            'nav_branches' => 'فروعنا',
            'nav_location' => 'موقعنا',
            'nav_gallery' => 'المعرض',
            'nav_contact' => 'تواصل معنا',
            'about_title' => 'عن أفق الحروف',
            'brands_title' => 'علاماتنا التجارية',
            'brands_sub' => 'محفظة علامات مميزة تحت مظلة واحدة',
            'services_title' => 'خدماتنا',
            'services_sub' => 'حلول متكاملة لهوية ونمو العلامات',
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
            'email_label' => 'البريد',
            'address_label' => 'العنوان',
            'follow_us' => 'تابعنا',
            'contact_panel_title' => 'نسعد بتواصلكم',
            'contact_panel_text' => 'للاستفسارات والشراكات، تواصل معنا مباشرة أو أرسل رسالتك من النموذج.',
            'contact_hours' => 'يومياً عدا الجمعة · 10:00 صباحاً — 6:00 مساءً',
            'rights' => 'جميع الحقوق محفوظة',
            'menu' => 'القائمة',
            'close' => 'إغلاق',
            'prev_slide' => 'الشريحة السابقة',
            'next_slide' => 'الشريحة التالية',
        ],
        'en' => [
            'nav_about' => 'About',
            'nav_brands' => 'Brands',
            'nav_services' => 'Services',
            'nav_branches' => 'Branches',
            'nav_location' => 'Location',
            'nav_gallery' => 'Gallery',
            'nav_contact' => 'Contact',
            'about_title' => 'About UFUQ',
            'brands_title' => 'Our Brands',
            'brands_sub' => 'A portfolio of distinctive brands under one umbrella',
            'services_title' => 'Our Services',
            'services_sub' => 'Integrated solutions for brand identity and growth',
            'branches_title' => 'Our Branches',
            'branches_sub' => 'Ufuq Al-Huroof brand locations in Riyadh and Qassim',
            'branches_all' => 'All regions',
            'branches_count' => 'branches',
            'branches_empty' => 'No branches in this region.',
            'branches_open' => 'Show on map',
            'city_label' => 'City',
            'region_label' => 'Region',
            'brand_label' => 'Brand',
            'location_title' => 'Our Location',
            'location_sub' => 'Ufuq Al-Huroof headquarters in Buraidah',
            'location_hq' => 'Head Office',
            'location_open_maps' => 'Open in Google Maps',
            'location_directions' => 'Get directions',
            'hours_label' => 'Working hours',
            'gallery_title' => 'Gallery',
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
            'email_label' => 'Email',
            'address_label' => 'Address',
            'follow_us' => 'Follow Us',
            'contact_panel_title' => 'We would love to hear from you',
            'contact_panel_text' => 'For inquiries and partnerships, reach us directly or send a message through the form.',
            'contact_hours' => 'Daily except Friday · 10:00 AM — 6:00 PM',
            'rights' => 'All rights reserved',
            'menu' => 'Menu',
            'close' => 'Close',
            'prev_slide' => 'Previous slide',
            'next_slide' => 'Next slide',
        ],
    ];

    $lang = current_lang();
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
