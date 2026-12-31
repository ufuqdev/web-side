<?php
declare(strict_types=1);

function branch_city_en(string $city): string
{
    return [
        'الرياض' => 'Riyadh',
        'بريدة' => 'Buraidah',
        'الرس' => 'Ar Rass',
        'عنيزة' => 'Unaizah',
    ][$city] ?? $city;
}

function branch_region_en(string $region): string
{
    return [
        'منطقة الرياض' => 'Riyadh Region',
        'منطقة القصيم' => 'Qassim Region',
    ][$region] ?? $region;
}

function branch_place_en_map(): array
{
    return [
        'السويدي الغربي' => 'West Al Suwaidi',
        'عمر بن الخطاب (جديد)' => 'Omar bin Al Khattab (New)',
        'المنتزه (ادريس)' => 'Al Muntazah (Idris)',
        'المنار (ادريس)' => 'Al Manar (Idris)',
        'حي لبن' => 'Laban District',
        'السليمانية' => 'Al Sulimaniyah',
        'الربيع 1' => 'Al Rabie 1',
        'الربيع 2' => 'Al Rabie 2',
        'الياسمين' => 'Al Yasmin',
        'العارض' => 'Al Arid',
        'السالم' => 'Al Salam',
        'الصفاء' => 'Al Safa',
        'خريص' => 'Khurais',
        'القادسية' => 'Al Qadisiyah',
        'السويدي' => 'Al Suwaidi',
        'اشبيلية' => 'Ishbiliyah',
        'اليرموك' => 'Al Yarmouk',
        'طويق' => 'Tuwaiq',
        'التعاون' => 'Al Taawun',
        'الثمامه' => 'Al Thumamah',
        'الاندلس' => 'Al Andalus',
        'النظيم' => 'Al Nadheem',
        'العزيزية' => 'Al Aziziyah',
        'التخصصي' => 'Al Takhassusi',
        'المونسية' => 'Al Munsiyah',
        'الشهداء' => 'Al Shuhada',
        'السعادة' => 'Al Saadah',
        'الشفاء' => 'Al Shifa',
        'الريان' => 'Al Rayyan',
        'البخاري' => 'Al Bukhari',
        'البساتين' => 'Al Basatin',
        'أبو بكر' => 'Abu Bakr',
        'الصفراء' => 'Al Safra',
        'الملك فهد' => 'King Fahd',
        'لبن' => 'Laban',
    ];
}

function translate_branch_text_en(string $text): string
{
    $text = str_replace(
        ['(كشك)', '(درايف ثرو)', 'كشك', 'درايف ثرو'],
        ['(Kiosk)', '(Drive-thru)', 'Kiosk', 'Drive-thru'],
        $text
    );
    $places = branch_place_en_map();
    uksort($places, static fn(string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
    foreach ($places as $ar => $en) {
        $text = str_replace($ar, $en, $text);
    }
    $text = str_replace(
        ['الرياض', 'بريدة', 'الرس', 'عنيزة'],
        ['Riyadh', 'Buraidah', 'Ar Rass', 'Unaizah'],
        $text
    );
    return $text;
}

function branch_maps_url(float $lat, float $lng, ?string $existing = null): string
{
    $existing = trim((string) $existing);
    if ($existing !== '') {
        return $existing;
    }
    return 'https://www.google.com/maps?q=' . rawurlencode($lat . ',' . $lng);
}

function meltwater_sqlite_path(): ?string
{
    $candidates = [
        dirname(ROOT_PATH, 2) . DIRECTORY_SEPARATOR . 'laravel' . DIRECTORY_SEPARATOR . 'ufuq-meltwater' . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'database.sqlite',
        dirname(ROOT_PATH) . DIRECTORY_SEPARATOR . 'laravel' . DIRECTORY_SEPARATOR . 'ufuq-meltwater' . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'database.sqlite',
    ];
    foreach ($candidates as $path) {
        if (is_file($path)) {
            return $path;
        }
    }
    return null;
}

function load_meltwater_branches(): array
{
    $path = meltwater_sqlite_path();
    if ($path !== null) {
        try {
            $src = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $rows = $src->query('SELECT b.id, b.name, b.city, b.region, b.address, b.lat, b.lng, b.google_maps_url, b.is_active, br.name AS brand
                FROM branches b
                LEFT JOIN brands br ON br.id = b.brand_id
                ORDER BY b.id')->fetchAll();
            if ($rows) {
                return $rows;
            }
        } catch (Throwable $e) {
            // Fall back to the bundled snapshot when the sibling project cannot be read.
        }
    }

    $fallback = __DIR__ . '/meltwater_fallback.php';
    if (is_file($fallback)) {
        $rows = require $fallback;
        return is_array($rows) ? $rows : [];
    }
    return [];
}

function normalize_meltwater_branch(array $row, int $order): array
{
    $nameAr = trim((string) ($row['name'] ?? ''));
    $cityAr = trim((string) ($row['city'] ?? ''));
    $regionAr = trim((string) ($row['region'] ?? ''));
    $addressAr = trim((string) ($row['address'] ?? ''));
    $lat = (float) ($row['lat'] ?? 0);
    $lng = (float) ($row['lng'] ?? 0);
    $brand = trim((string) ($row['brand'] ?? ''));

    return [
        'name_ar' => $nameAr,
        'name_en' => translate_branch_text_en($nameAr),
        'address_ar' => $addressAr,
        'address_en' => translate_branch_text_en($addressAr),
        'phone' => '',
        'lat' => $lat,
        'lng' => $lng,
        'sort_order' => $order,
        'is_active' => !empty($row['is_active']) ? 1 : 0,
        'region_ar' => $regionAr,
        'region_en' => branch_region_en($regionAr),
        'city_ar' => $cityAr,
        'city_en' => branch_city_en($cityAr),
        'brand' => $brand,
        'maps_url' => branch_maps_url($lat, $lng, $row['google_maps_url'] ?? null),
        'kind' => 'branch',
        'source_key' => 'meltwater:' . (int) ($row['id'] ?? 0),
    ];
}

function import_meltwater_branches(PDO $pdo, bool $onlyMissing = true): int
{
    $rows = load_meltwater_branches();
    if (!$rows) {
        return 0;
    }

    $existing = deleted_branch_keys($pdo);
    foreach ($pdo->query("SELECT source_key FROM branches WHERE source_key <> ''")->fetchAll() as $item) {
        $existing[(string) $item['source_key']] = true;
    }

    $insert = $pdo->prepare('INSERT INTO branches (
        name_ar, name_en, address_ar, address_en, phone, lat, lng, sort_order, is_active,
        region_ar, region_en, city_ar, city_en, brand, maps_url, kind, source_key
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');

    $imported = 0;
    $order = 10;
    foreach ($rows as $row) {
        $data = normalize_meltwater_branch($row, $order++);
        if ($data['source_key'] === 'meltwater:0' || $data['name_ar'] === '') {
            continue;
        }
        if ($onlyMissing && isset($existing[$data['source_key']])) {
            continue;
        }
        $insert->execute([
            $data['name_ar'],
            $data['name_en'],
            $data['address_ar'],
            $data['address_en'],
            $data['phone'],
            $data['lat'],
            $data['lng'],
            $data['sort_order'],
            $data['is_active'],
            $data['region_ar'],
            $data['region_en'],
            $data['city_ar'],
            $data['city_en'],
            $data['brand'],
            $data['maps_url'],
            $data['kind'],
            $data['source_key'],
        ]);
        $imported++;
    }

    return $imported;
}

function deleted_branch_keys(PDO $pdo): array
{
    $raw = setting_value($pdo, 'deleted_branch_keys');
    $keys = $raw ? json_decode($raw, true) : [];
    if (!is_array($keys)) {
        return [];
    }
    $clean = [];
    foreach ($keys as $key) {
        $key = trim((string) $key);
        if ($key !== '') {
            $clean[$key] = true;
        }
    }
    return $clean;
}

function remember_deleted_branch(PDO $pdo, array $branch): void
{
    $key = trim((string) ($branch['source_key'] ?? ''));
    if ($key === '' && (($branch['kind'] ?? '') === 'hq')) {
        $key = 'hq';
    }
    if ($key === '') {
        return;
    }
    $keys = deleted_branch_keys($pdo);
    $keys[$key] = true;
    upsert_setting($pdo, 'deleted_branch_keys', json_encode(array_keys($keys), JSON_UNESCAPED_UNICODE));
}

function branch_regions(array $branches, string $lang): array
{
    $regions = [];
    foreach ($branches as $branch) {
        $key = trim((string) ($branch['region_ar'] ?? ''));
        if ($key === '') {
            continue;
        }
        $label = $lang === 'ar' ? $key : (string) (($branch['region_en'] ?? '') ?: $key);
        $regions[$key] = $label;
    }
    return $regions;
}
