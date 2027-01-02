<?php
declare(strict_types=1);

require_once __DIR__ . '/branches.php';
require_once __DIR__ . '/brands.php';
require_once __DIR__ . '/goals.php';

function init_database(): void
{
    $pdo = db();
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            key TEXT PRIMARY KEY,
            value TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS banners (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title_ar TEXT NOT NULL DEFAULT '',
            title_en TEXT NOT NULL DEFAULT '',
            subtitle_ar TEXT NOT NULL DEFAULT '',
            subtitle_en TEXT NOT NULL DEFAULT '',
            image TEXT NOT NULL DEFAULT '',
            cta_label_ar TEXT NOT NULL DEFAULT '',
            cta_label_en TEXT NOT NULL DEFAULT '',
            cta_url TEXT NOT NULL DEFAULT '',
            sort_order INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1
        );
        CREATE TABLE IF NOT EXISTS brands (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            logo TEXT NOT NULL DEFAULT '',
            url TEXT NOT NULL DEFAULT '',
            sort_order INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1,
            slug TEXT NOT NULL DEFAULT '',
            name_ar TEXT NOT NULL DEFAULT '',
            name_en TEXT NOT NULL DEFAULT '',
            tagline_ar TEXT NOT NULL DEFAULT '',
            tagline_en TEXT NOT NULL DEFAULT '',
            about_ar TEXT NOT NULL DEFAULT '',
            about_en TEXT NOT NULL DEFAULT '',
            hero_image TEXT NOT NULL DEFAULT '',
            website_url TEXT NOT NULL DEFAULT '',
            instagram_url TEXT NOT NULL DEFAULT '',
            tiktok_url TEXT NOT NULL DEFAULT '',
            x_url TEXT NOT NULL DEFAULT '',
            branches_url TEXT NOT NULL DEFAULT '',
            catalog_url TEXT NOT NULL DEFAULT '',
            is_wholesale INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE IF NOT EXISTS brand_gallery (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            brand_id INTEGER NOT NULL,
            image TEXT NOT NULL DEFAULT '',
            sort_order INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE IF NOT EXISTS services (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title_ar TEXT NOT NULL DEFAULT '',
            title_en TEXT NOT NULL DEFAULT '',
            description_ar TEXT NOT NULL DEFAULT '',
            description_en TEXT NOT NULL DEFAULT '',
            icon TEXT NOT NULL DEFAULT 'spark',
            sort_order INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1
        );
        CREATE TABLE IF NOT EXISTS branches (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name_ar TEXT NOT NULL DEFAULT '',
            name_en TEXT NOT NULL DEFAULT '',
            address_ar TEXT NOT NULL DEFAULT '',
            address_en TEXT NOT NULL DEFAULT '',
            phone TEXT NOT NULL DEFAULT '',
            lat REAL NOT NULL DEFAULT 0,
            lng REAL NOT NULL DEFAULT 0,
            sort_order INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1,
            region_ar TEXT NOT NULL DEFAULT '',
            region_en TEXT NOT NULL DEFAULT '',
            city_ar TEXT NOT NULL DEFAULT '',
            city_en TEXT NOT NULL DEFAULT '',
            brand TEXT NOT NULL DEFAULT '',
            maps_url TEXT NOT NULL DEFAULT '',
            kind TEXT NOT NULL DEFAULT 'branch',
            source_key TEXT NOT NULL DEFAULT ''
        );
        CREATE TABLE IF NOT EXISTS gallery (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title_ar TEXT NOT NULL DEFAULT '',
            title_en TEXT NOT NULL DEFAULT '',
            image TEXT NOT NULL DEFAULT '',
            sort_order INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1
        );
        CREATE TABLE IF NOT EXISTS certificates (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title_ar TEXT NOT NULL DEFAULT '',
            title_en TEXT NOT NULL DEFAULT '',
            description_ar TEXT NOT NULL DEFAULT '',
            description_en TEXT NOT NULL DEFAULT '',
            image TEXT NOT NULL DEFAULT '',
            sort_order INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1
        );
        CREATE TABLE IF NOT EXISTS messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            phone TEXT NOT NULL DEFAULT '',
            subject TEXT NOT NULL DEFAULT '',
            message TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            is_read INTEGER NOT NULL DEFAULT 0
        );
    ");

    migrate_branches_schema($pdo);
    migrate_brands_schema($pdo);
    $pdo->exec("UPDATE brands SET url = '' WHERE TRIM(url) IN ('', '#')");
    seed_certificates($pdo);
    ensure_quality_certificates($pdo);
    ensure_goals($pdo);
    ensure_al_horouf_spelling($pdo);

    $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count === 0) {
        seed_database($pdo);
    }

    ensure_portfolio_brands($pdo);
    sync_brand_pages($pdo);
    ensure_wholesale_brands($pdo);
    ensure_wholesale_contacts($pdo);
    ensure_service_icons($pdo);

    sync_headquarters($pdo);
    sync_meltwater_branches($pdo);
}

function table_columns(PDO $pdo, string $table): array
{
    $cols = [];
    foreach ($pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll() as $col) {
        $cols[$col['name']] = true;
    }
    return $cols;
}

function migrate_branches_schema(PDO $pdo): void
{
    $cols = table_columns($pdo, 'branches');
    $add = [
        'region_ar' => "TEXT NOT NULL DEFAULT ''",
        'region_en' => "TEXT NOT NULL DEFAULT ''",
        'city_ar' => "TEXT NOT NULL DEFAULT ''",
        'city_en' => "TEXT NOT NULL DEFAULT ''",
        'brand' => "TEXT NOT NULL DEFAULT ''",
        'maps_url' => "TEXT NOT NULL DEFAULT ''",
        'kind' => "TEXT NOT NULL DEFAULT 'branch'",
        'source_key' => "TEXT NOT NULL DEFAULT ''",
    ];
    foreach ($add as $name => $ddl) {
        if (!isset($cols[$name])) {
            $pdo->exec('ALTER TABLE branches ADD COLUMN ' . $name . ' ' . $ddl);
        }
    }
}

function setting_value(PDO $pdo, string $key): ?string
{
    $stmt = $pdo->prepare('SELECT value FROM settings WHERE key = ?');
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    return $value === false ? null : (string) $value;
}

function upsert_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare('INSERT INTO settings (key, value) VALUES (?, ?)
        ON CONFLICT(key) DO UPDATE SET value = excluded.value');
    $stmt->execute([$key, $value]);
}

function is_placeholder_contact(?string $value): bool
{
    $value = trim((string) $value);
    if ($value === '') {
        return true;
    }
    $needles = [
        'الرياض',
        'Riyadh',
        'العليا',
        'Olaya',
        'برج الأفق',
        'طريق الملك فهد',
        '000 0000',
        '456 7890',
        '11 000',
        '11 456',
    ];
    foreach ($needles as $needle) {
        if (stripos($value, $needle) !== false) {
            return true;
        }
    }
    return false;
}

function sync_headquarters(PDO $pdo): void
{
    $hq = [
        'phone' => '+966 16 325 2627',
        'address_ar' => 'طريق الملك عبدالله بن عبدالعزيز، حي الريان، بريدة 52382',
        'address_en' => 'King Abdullah bin Abdulaziz Road, Ar Rayyan, Buraidah 52382',
        'map_lat' => '26.4055718',
        'map_lng' => '43.9034549',
        'maps_url' => 'https://maps.app.goo.gl/d7EewyGSkCGtwmgB9',
        'hours_ar' => 'يومياً عدا الجمعة · 10:00 صباحاً — 6:00 مساءً',
        'hours_en' => 'Daily except Friday · 10:00 AM — 6:00 PM',
    ];

    foreach (['maps_url', 'hours_ar', 'hours_en'] as $key) {
        if (setting_value($pdo, $key) === null) {
            upsert_setting($pdo, $key, $hq[$key]);
        }
    }

    foreach (['phone', 'address_ar', 'address_en'] as $key) {
        if (is_placeholder_contact(setting_value($pdo, $key))) {
            upsert_setting($pdo, $key, $hq[$key]);
        }
    }

    $lat = setting_value($pdo, 'map_lat');
    $lng = setting_value($pdo, 'map_lng');
    if ($lat === null || $lat === '' || $lat === '24.7136' || $lat === '24.7111') {
        upsert_setting($pdo, 'map_lat', $hq['map_lat']);
    }
    if ($lng === null || $lng === '' || $lng === '46.6753' || $lng === '46.6750') {
        upsert_setting($pdo, 'map_lng', $hq['map_lng']);
    }

    $dummy = $pdo->query("SELECT id, name_ar, name_en, address_ar, address_en, phone, source_key FROM branches")->fetchAll();
    $dummyIds = [];
    $dummyNames = [
        'الفرع الرئيسي — الرياض',
        'Main Branch — Riyadh',
        'فرع جدة',
        'Jeddah Branch',
        'فرع الدمام',
        'Dammam Branch',
    ];
    foreach ($dummy as $row) {
        if (!empty($row['source_key'])) {
            continue;
        }
        $nameAr = trim((string) $row['name_ar']);
        $nameEn = trim((string) $row['name_en']);
        $blob = implode(' ', [$nameAr, $nameEn, $row['address_ar'], $row['address_en'], $row['phone']]);
        $isDummyName = in_array($nameAr, $dummyNames, true) || in_array($nameEn, $dummyNames, true);
        $isDummyCity = (
            (str_contains($blob, 'جدة') || str_contains($blob, 'Jeddah') || str_contains($blob, 'الدمام') || str_contains($blob, 'Dammam'))
            && !str_contains($blob, 'المقر')
            && !str_contains($blob, 'Head Office')
        );
        if ($isDummyName || $isDummyCity) {
            $dummyIds[] = (int) $row['id'];
        }
    }
    if ($dummyIds) {
        $pdo->exec('DELETE FROM branches WHERE id IN (' . implode(',', $dummyIds) . ')');
    }

    $hqRow = $pdo->query("SELECT id FROM branches WHERE kind = 'hq' OR name_ar LIKE '%المقر الرئيسي%' OR name_en LIKE '%Head Office%' LIMIT 1")->fetch();
    $deletedKeys = deleted_branch_keys($pdo);
    if (!$hqRow && empty($deletedKeys['hq'])) {
        $pdo->prepare('INSERT INTO branches (name_ar, name_en, address_ar, address_en, phone, lat, lng, sort_order, is_active, region_ar, region_en, city_ar, city_en, brand, maps_url, kind, source_key) VALUES (?,?,?,?,?,?,?,?,1,?,?,?,?,?,?,?,?)')
            ->execute([
                'المقر الرئيسي — بريدة',
                'Head Office — Buraidah',
                $hq['address_ar'],
                $hq['address_en'],
                $hq['phone'],
                26.4055718,
                43.9034549,
                1,
                'منطقة القصيم',
                'Qassim Region',
                'بريدة',
                'Buraidah',
                '',
                $hq['maps_url'],
                'hq',
                'hq',
            ]);
    } else {
        $pdo->prepare("UPDATE branches SET kind = 'hq', source_key = CASE WHEN source_key = '' THEN 'hq' ELSE source_key END, region_ar = CASE WHEN region_ar = '' THEN 'منطقة القصيم' ELSE region_ar END, region_en = CASE WHEN region_en = '' THEN 'Qassim Region' ELSE region_en END, city_ar = CASE WHEN city_ar = '' THEN 'بريدة' ELSE city_ar END, city_en = CASE WHEN city_en = '' THEN 'Buraidah' ELSE city_en END, maps_url = CASE WHEN maps_url = '' THEN ? ELSE maps_url END WHERE id = ?")
            ->execute([$hq['maps_url'], (int) $hqRow['id']]);
    }

    $banner = $pdo->query("SELECT id FROM banners WHERE title_ar = 'نمو يمتد عبر المملكة'")->fetchAll();
    $bannerStmt = $pdo->prepare('UPDATE banners SET cta_url = ?, cta_label_ar = ?, cta_label_en = ? WHERE id = ?');
    foreach ($banner as $row) {
        $bannerStmt->execute(['#branches', 'فروعنا', 'Our Branches', $row['id']]);
    }
}

function sync_meltwater_branches(PDO $pdo): void
{
    $imported = (int) $pdo->query("SELECT COUNT(*) FROM branches WHERE source_key LIKE 'meltwater:%'")->fetchColumn();
    if ($imported > 0) {
        return;
    }
    if (setting_value($pdo, 'meltwater_branches_imported') === '1') {
        return;
    }
    $count = import_meltwater_branches($pdo, true);
    if ($count > 0) {
        upsert_setting($pdo, 'meltwater_branches_imported', '1');
    }
}

function seed_database(PDO $pdo): void
{
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)')->execute(['admin', $hash]);

    $settings = [
        'site_name_ar' => 'أفق الحروف التجارية',
        'site_name_en' => 'Ufuq Al Horouf Trading',
        'about_ar' => 'أفق الحروف شركة تجارية رائدة تجمع تحت مظلتها علامات تجارية متميزة، وتقدّم حلول هوية وتسويق وإدارة علامات بمعايير عالية الجودة والاحترافية.',
        'about_en' => 'Ufuq Al Horouf is a leading trading company that unites distinguished brands under one umbrella, delivering identity, marketing, and brand management solutions with high standards of quality and professionalism.',
        'phone' => '+966 16 325 2627',
        'email' => 'info@ufuq.sa',
        'address_ar' => 'طريق الملك عبدالله بن عبدالعزيز، حي الريان، بريدة 52382',
        'address_en' => 'King Abdullah bin Abdulaziz Road, Ar Rayyan, Buraidah 52382',
        'social_instagram' => 'https://instagram.com',
        'social_twitter' => 'https://x.com',
        'social_linkedin' => 'https://linkedin.com',
        'map_lat' => '26.4055718',
        'map_lng' => '43.9034549',
        'maps_url' => 'https://maps.app.goo.gl/d7EewyGSkCGtwmgB9',
        'hours_ar' => 'يومياً عدا الجمعة · 10:00 صباحاً — 6:00 مساءً',
        'hours_en' => 'Daily except Friday · 10:00 AM — 6:00 PM',
    ];
    $stmt = $pdo->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)');
    foreach ($settings as $k => $v) {
        $stmt->execute([$k, $v]);
    }

    $banners = [
        [
            'هوية تجمع علامات مميزة',
            'Identity that unites distinctive brands',
            'محفظة علامات تجارية تحت سقف واحد بمعايير احترافية',
            'A portfolio of brands under one roof with professional standards',
            'assets/img/banner-1.jpg',
            'اكتشف علاماتنا',
            'Explore Our Brands',
            '#brands',
            1,
        ],
        [
            'حضور يليق بالعلامة',
            'A presence worthy of the brand',
            'مساحات وهويات تُصمَّم لتعكس قيمة كل علامة تجارية',
            'Spaces and identities crafted to reflect the value of every brand',
            'assets/img/banner-2.jpg',
            'تعرف علينا',
            'About UFUQ',
            '#about',
            2,
        ],
        [
            'علامات تُروى بتجربة فاخرة',
            'Brands told through a luxury experience',
            'من العرض إلى المنتج، نبني رحلة متكاملة للحواس',
            'From showcase to product, we build a complete sensory journey',
            'assets/img/banner-3.jpg',
            'شاهد المعرض',
            'View Gallery',
            '#gallery',
            3,
        ],
        [
            'نمو يمتد عبر المملكة',
            'Growth that spans the Kingdom',
            'فروع وخدمات تقرب أفق الحروف من شركائها وعملائها',
            'Branches and services that bring UFUQ closer to partners and clients',
            'assets/img/banner-4.jpg',
            'فروعنا',
            'Our Branches',
            '#branches',
            4,
        ],
    ];
    $bannerStmt = $pdo->prepare('INSERT INTO banners (title_ar, title_en, subtitle_ar, subtitle_en, image, cta_label_ar, cta_label_en, cta_url, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($banners as $banner) {
        $bannerStmt->execute($banner);
    }

    $brands = [
        ['MDEE', 'assets/img/brand-mdee.png', 1],
        ['HINT', 'assets/img/brand-hint.png', 2],
        ['MLT', 'assets/img/brand-mlt.png', 3],
        ['KIB', 'assets/img/brand-kib.png', 4],
        ['BAHI', 'assets/img/brand-bahi.png', 5],
        ['SANBOSA', 'assets/img/brand-sanbosa.png', 6],
        ['GATEAU', 'assets/img/brand-gateau.png', 7],
        ['CRELO', 'assets/img/brand-crelo.png', 8],
    ];
    $bStmt = $pdo->prepare('INSERT INTO brands (name, logo, url, sort_order) VALUES (?, ?, ?, ?)');
    foreach ($brands as [$name, $logo, $order]) {
        $bStmt->execute([$name, $logo, '', $order]);
    }

    $services = [
        ['إدارة العلامات التجارية', 'Brand Management', 'إدارة وتطوير محفظة العلامات التجارية بخطط استراتيجية متكاملة.', 'Managing and growing brand portfolios with integrated strategic plans.', 'layers', 1],
        ['التسويق والإعلان', 'Marketing & Advertising', 'حملات تسويقية مدروسة تعزّز حضور العلامة في السوق.', 'Thoughtful campaigns that strengthen brand presence in the market.', 'megaphone', 2],
        ['تصميم الهوية', 'Identity Design', 'بناء هوية بصرية متماسكة تعكس قيم العلامة التجارية.', 'Building a cohesive visual identity that reflects brand values.', 'palette', 3],
        ['الاستشارات التجارية', 'Business Consulting', 'استشارات متخصصة لدعم النمو والتوسع التجاري.', 'Specialized consulting to support growth and commercial expansion.', 'compass', 4],
    ];
    $sStmt = $pdo->prepare('INSERT INTO services (title_ar, title_en, description_ar, description_en, icon, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($services as $row) {
        $sStmt->execute($row);
    }

    $pdo->prepare('INSERT INTO branches (name_ar, name_en, address_ar, address_en, phone, lat, lng, sort_order, is_active, region_ar, region_en, city_ar, city_en, maps_url, kind, source_key) VALUES (?,?,?,?,?,?,?,?,1,?,?,?,?,?,?,?)')
        ->execute([
            'المقر الرئيسي — بريدة',
            'Head Office — Buraidah',
            'طريق الملك عبدالله بن عبدالعزيز، حي الريان، بريدة 52382',
            'King Abdullah bin Abdulaziz Road, Ar Rayyan, Buraidah 52382',
            '+966 16 325 2627',
            26.4055718,
            43.9034549,
            1,
            'منطقة القصيم',
            'Qassim Region',
            'بريدة',
            'Buraidah',
            'https://maps.app.goo.gl/d7EewyGSkCGtwmgB9',
            'hq',
            'hq',
        ]);

    $gallery = [
        ['مساحة العمل', 'Workspace', 'assets/img/gallery-1.jpg', 1],
        ['هوية بصرية', 'Visual Identity', 'assets/img/gallery-2.jpg', 2],
        ['عرض العلامات', 'Brand Showcase', 'assets/img/gallery-3.jpg', 3],
        ['فريق العمل', 'Our Team', 'assets/img/gallery-4.jpg', 4],
        ['المقر', 'Headquarters', 'assets/img/gallery-5.jpg', 5],
        ['المنتجات', 'Products', 'assets/img/gallery-6.jpg', 6],
    ];
    $gStmt = $pdo->prepare('INSERT INTO gallery (title_ar, title_en, image, sort_order) VALUES (?, ?, ?, ?)');
    foreach ($gallery as $row) {
        $gStmt->execute($row);
    }
}

function seed_certificates(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM certificates')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $certificates = [
        ['شهادة', 'Certificate', 'تحليل المخاطر ونقاط التحكم الحرجة في عنيزة', 'HACCP for Unaizah', 'assets/img/cert-haccp-unaizah.png', 1],
        ['شهادة', 'Certificate', 'تحليل المخاطر ونقاط التحكم الحرجة في مامولا', 'HACCP for Mamola', 'assets/img/cert-haccp-mamola.png', 2],
        ['شهادة', 'Certificate', 'نظام إدارة الجودة', 'Quality Management System', 'assets/img/cert-iso.png', 3],
        ['شهادة', 'Certificate', 'افضل مكان للعمل', 'Best Place to Work', 'assets/img/cert-gptw.png', 4],
        ['شهادة', 'Certificate', 'نظام إدارة سلامة الغذاء ISO 22000', 'ISO 22000 Food Safety Management', 'assets/img/cert-iso-22000.png', 5],
        ['شهادة', 'Certificate', 'صناعة سعودية', 'Saudi Made', 'assets/img/cert-saudi-made.png', 6],
    ];
    $stmt = $pdo->prepare('INSERT INTO certificates (title_ar, title_en, description_ar, description_en, image, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($certificates as $row) {
        $stmt->execute($row);
    }
}

/** Adds ISO 22000 and Saudi Made once, so later deletions stay deleted. */
function ensure_quality_certificates(PDO $pdo): void
{
    if (setting_value($pdo, 'quality_certificates_added') === '1') {
        return;
    }

    $wanted = [
        ['شهادة', 'Certificate', 'نظام إدارة سلامة الغذاء ISO 22000', 'ISO 22000 Food Safety Management', 'assets/img/cert-iso-22000.png', 5],
        ['شهادة', 'Certificate', 'صناعة سعودية', 'Saudi Made', 'assets/img/cert-saudi-made.png', 6],
    ];
    $exists = $pdo->prepare('SELECT id FROM certificates WHERE image = ? LIMIT 1');
    $insert = $pdo->prepare('INSERT INTO certificates (title_ar, title_en, description_ar, description_en, image, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($wanted as $row) {
        $exists->execute([$row[4]]);
        if (!$exists->fetch()) {
            $insert->execute($row);
        }
    }
    upsert_setting($pdo, 'quality_certificates_added', '1');
}

/** Normalizes the English company name to Ufuq Al Horouf. */
function ensure_al_horouf_spelling(PDO $pdo): void
{
    if (setting_value($pdo, 'al_horouf_spelling_v2') === '1') {
        return;
    }

    $replace = static function (string $value): string {
        return str_replace(
            ['Al-Huroof', 'Al-Horouf', 'Al Huroof', 'AL-HOROUF', 'AL-HUROOF'],
            'Al Horouf',
            $value
        );
    };

    foreach ($pdo->query('SELECT key, value FROM settings')->fetchAll() as $row) {
        $updated = $replace((string) $row['value']);
        if ($updated !== $row['value']) {
            upsert_setting($pdo, (string) $row['key'], $updated);
        }
    }

    upsert_setting($pdo, 'al_horouf_spelling_v2', '1');
}

init_database();
