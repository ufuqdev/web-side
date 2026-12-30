<?php
declare(strict_types=1);

function migrate_brands_schema(PDO $pdo): void
{
    $cols = table_columns($pdo, 'brands');
    $add = [
        'slug' => "TEXT NOT NULL DEFAULT ''",
        'name_ar' => "TEXT NOT NULL DEFAULT ''",
        'name_en' => "TEXT NOT NULL DEFAULT ''",
        'tagline_ar' => "TEXT NOT NULL DEFAULT ''",
        'tagline_en' => "TEXT NOT NULL DEFAULT ''",
        'about_ar' => "TEXT NOT NULL DEFAULT ''",
        'about_en' => "TEXT NOT NULL DEFAULT ''",
        'hero_image' => "TEXT NOT NULL DEFAULT ''",
        'website_url' => "TEXT NOT NULL DEFAULT ''",
        'instagram_url' => "TEXT NOT NULL DEFAULT ''",
        'tiktok_url' => "TEXT NOT NULL DEFAULT ''",
        'x_url' => "TEXT NOT NULL DEFAULT ''",
        'branches_url' => "TEXT NOT NULL DEFAULT ''",
        'is_wholesale' => 'INTEGER NOT NULL DEFAULT 0',
    ];
    foreach ($add as $name => $ddl) {
        if (!isset($cols[$name])) {
            $pdo->exec('ALTER TABLE brands ADD COLUMN ' . $name . ' ' . $ddl);
        }
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS brand_gallery (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            brand_id INTEGER NOT NULL,
            image TEXT NOT NULL DEFAULT '',
            sort_order INTEGER NOT NULL DEFAULT 0
        )
    ");

    $pdo->exec("UPDATE brands SET logo = REPLACE(logo, '.jpg', '.png') WHERE logo LIKE 'assets/img/brand-%.jpg'");
}

function brand_normalize_key(?string $value): string
{
    return strtoupper((string) preg_replace('/[^A-Z0-9]+/i', '', (string) $value));
}

function brand_make_slug(string $name, int $ignoreId = 0): string
{
    $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
    if ($slug === '') {
        $slug = 'brand';
    }

    $base = $slug;
    $i = 2;
    $stmt = db()->prepare('SELECT id FROM brands WHERE slug = ? AND id != ? LIMIT 1');
    while (true) {
        $stmt->execute([$slug, $ignoreId]);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $i;
        $i++;
    }
}

function brand_page_url(array $brand): string
{
    $slug = trim((string) ($brand['slug'] ?? ''));
    if ($slug === '') {
        $slug = (string) ($brand['id'] ?? '');
    }
    return url('brand.php') . '?slug=' . rawurlencode($slug);
}

function brand_display_name(array $brand): string
{
    $lang = current_lang();
    $localized = trim((string) ($brand['name_' . $lang] ?? ''));
    if ($localized !== '') {
        return $localized;
    }
    return trim((string) ($brand['name'] ?? ''));
}

function brand_related_branches(array $brand): array
{
    $keys = array_filter([
        brand_normalize_key($brand['name'] ?? ''),
        brand_normalize_key($brand['name_ar'] ?? ''),
        brand_normalize_key($brand['name_en'] ?? ''),
        brand_normalize_key($brand['slug'] ?? ''),
    ]);
    if (!$keys) {
        return [];
    }

    $rows = db()->query("SELECT * FROM branches WHERE is_active = 1 AND kind != 'hq' ORDER BY sort_order, id")->fetchAll();
    return array_values(array_filter($rows, static function (array $row) use ($keys): bool {
        return in_array(brand_normalize_key($row['brand'] ?? ''), $keys, true);
    }));
}

function active_brands(): array
{
    return db()->query('SELECT * FROM brands WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
}

function brand_is_wholesale(array $brand): bool
{
    return !empty($brand['is_wholesale']);
}

function wholesale_brands(): array
{
    return array_values(array_filter(active_brands(), 'brand_is_wholesale'));
}

/** Marks HINT and KIB as wholesale once, so later dashboard choices stay as saved. */
function ensure_wholesale_brands(PDO $pdo): void
{
    if (setting_value($pdo, 'wholesale_brands_seeded') === '1') {
        return;
    }

    $pdo->exec("UPDATE brands SET is_wholesale = 1 WHERE LOWER(TRIM(slug)) IN ('hint', 'kib') OR UPPER(TRIM(name)) IN ('HINT', 'KIB')");
    upsert_setting($pdo, 'wholesale_brands_seeded', '1');
}

function ensure_portfolio_brands(PDO $pdo): void
{
    // Run once only, so brands deleted or renamed in the dashboard stay that way.
    if (setting('portfolio_brands_added') === '1') {
        return;
    }

    $wanted = [
        ['MDEE', 'assets/img/brand-mdee.png', 1],
        ['HINT', 'assets/img/brand-hint.png', 2],
        ['MLT', 'assets/img/brand-mlt.png', 3],
        ['KIB', 'assets/img/brand-kib.png', 4],
        ['BAHI', 'assets/img/brand-bahi.png', 5],
        ['SANBOSA', 'assets/img/brand-sanbosa.png', 6],
        ['GATEAU', 'assets/img/brand-gateau.png', 7],
        ['CRELO', 'assets/img/brand-crelo.png', 8],
    ];

    $rows = $pdo->query('SELECT id, name, name_ar, name_en, slug FROM brands')->fetchAll();
    $existing = [];
    foreach ($rows as $row) {
        foreach ([$row['name'] ?? '', $row['name_ar'] ?? '', $row['name_en'] ?? '', $row['slug'] ?? ''] as $value) {
            $key = brand_normalize_key((string) $value);
            if ($key !== '') {
                $existing[$key] = true;
            }
        }
    }

    $insert = $pdo->prepare('INSERT INTO brands (name, logo, url, sort_order, is_active) VALUES (?, ?, ?, ?, 1)');
    foreach ($wanted as [$name, $logo, $order]) {
        if (!isset($existing[brand_normalize_key($name)])) {
            $insert->execute([$name, $logo, '', $order]);
        }
    }

    set_setting('portfolio_brands_added', '1');
}

function page_section_url(string $hash): string
{
    $hash = '#' . ltrim($hash, '#');
    $script = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
    if ($script === 'index.php' || $script === '') {
        return $hash;
    }
    return url('index.php') . $hash;
}

function sync_brand_pages(PDO $pdo): void
{
    $defaults = [
        'MDEE' => [
            'slug' => 'mdee',
            'name_ar' => 'MDEE',
            'name_en' => 'MDEE',
            'tagline_ar' => 'علامة يومية بطابع عصري وحضور واضح',
            'tagline_en' => 'A contemporary everyday brand with a clear presence',
            'about_ar' => 'MDEE علامة ضمن محفظة أفق الحروف، تقدّم تجربة متكاملة بهوية واضحة وفروع قريبة من العملاء في مختلف المدن.',
            'about_en' => 'MDEE is part of the UFUQ portfolio, offering a complete experience with a clear identity and branches close to customers.',
            'hero_image' => 'assets/img/gallery-1.jpg',
            'gallery' => ['assets/img/gallery-1.jpg', 'assets/img/gallery-2.jpg', 'assets/img/gallery-3.jpg'],
        ],
        'HINT' => [
            'slug' => 'hint',
            'name_ar' => 'HINT',
            'name_en' => 'HINT',
            'tagline_ar' => 'تفاصيل صغيرة تصنع تجربة مختلفة',
            'tagline_en' => 'Small details that shape a different experience',
            'about_ar' => 'HINT علامة تركز على الذوق والتفاصيل، وتقدّم تجربة هادئة وأنيقة ضمن علامات أفق الحروف.',
            'about_en' => 'HINT focuses on taste and detail, offering a calm and refined experience within the UFUQ brand family.',
            'hero_image' => 'assets/img/gallery-2.jpg',
            'gallery' => ['assets/img/gallery-2.jpg', 'assets/img/gallery-4.jpg', 'assets/img/gallery-6.jpg'],
        ],
        'MLT' => [
            'slug' => 'mlt',
            'name_ar' => 'MLT',
            'name_en' => 'MLT',
            'tagline_ar' => 'حضور قوي وتجربة قريبة من العميل',
            'tagline_en' => 'A strong presence and a customer-close experience',
            'about_ar' => 'MLT علامة متنامية في محفظة أفق الحروف، تجمع بين جودة المنتج وسهولة الوصول عبر شبكة الفروع.',
            'about_en' => 'MLT is a growing UFUQ brand that combines product quality with easy access through its branch network.',
            'hero_image' => 'assets/img/gallery-3.jpg',
            'gallery' => ['assets/img/gallery-3.jpg', 'assets/img/gallery-5.jpg', 'assets/img/gallery-1.jpg'],
        ],
        'KIB' => [
            'slug' => 'kib',
            'name_ar' => 'KIB',
            'name_en' => 'KIB',
            'tagline_ar' => 'نكهة واضحة وهوية لا تُنسى',
            'tagline_en' => 'A clear flavor and a memorable identity',
            'about_ar' => 'KIB علامة ضمن أفق الحروف، تقدّم تجربة مميزة بهوية بصرية قوية وفروع مختارة لخدمة العملاء.',
            'about_en' => 'KIB is a UFUQ brand offering a distinctive experience with a strong visual identity and selected branches.',
            'hero_image' => 'assets/img/gallery-4.jpg',
            'gallery' => ['assets/img/gallery-4.jpg', 'assets/img/gallery-2.jpg', 'assets/img/gallery-5.jpg'],
        ],
        'BAHI' => [
            'slug' => 'bahi',
            'name_ar' => 'BAHI',
            'name_en' => 'BAHI',
            'tagline_ar' => 'أناقة هادئة وتجربة راقية',
            'tagline_en' => 'Quiet elegance and a refined experience',
            'about_ar' => 'BAHI علامة راقية في محفظة أفق الحروف، تركّز على التجربة البصرية وجودة التقديم في كل تفصيل.',
            'about_en' => 'BAHI is a refined UFUQ brand focused on visual experience and quality in every detail.',
            'hero_image' => 'assets/img/gallery-6.jpg',
            'gallery' => ['assets/img/gallery-6.jpg', 'assets/img/gallery-3.jpg', 'assets/img/gallery-4.jpg'],
        ],
        'SANBOSA' => [
            'slug' => 'sanbosa',
            'name_ar' => 'SANBOSA',
            'name_en' => 'SANBOSA',
            'tagline_ar' => 'مذاق مقرمش وحضور يومي قريب',
            'tagline_en' => 'A crisp taste with an everyday presence',
            'about_ar' => 'SANBOSA علامة ضمن محفظة أفق الحروف، تقدّم تجربة مخبوزات ومقبلات بطابع واضح وهوية سهلة التذكّر.',
            'about_en' => 'SANBOSA is a UFUQ brand offering bakery and savory bites with a clear identity and a memorable presence.',
            'hero_image' => 'assets/img/gallery-5.jpg',
            'gallery' => ['assets/img/gallery-5.jpg', 'assets/img/gallery-1.jpg', 'assets/img/gallery-3.jpg'],
        ],
        'GATEAU' => [
            'slug' => 'gateau',
            'name_ar' => 'GATEAU',
            'name_en' => 'GATEAU',
            'tagline_ar' => 'حلويات راقية بطابع احتفالي',
            'tagline_en' => 'Refined sweets with a celebratory character',
            'about_ar' => 'GATEAU علامة حلويات في محفظة أفق الحروف، تركّز على التقديم الجميل وجودة المذاق في كل قطعة.',
            'about_en' => 'GATEAU is a UFUQ sweets brand focused on beautiful presentation and quality in every piece.',
            'hero_image' => 'assets/img/gallery-2.jpg',
            'gallery' => ['assets/img/gallery-2.jpg', 'assets/img/gallery-4.jpg', 'assets/img/gallery-6.jpg'],
        ],
        'CRELO' => [
            'slug' => 'crelo',
            'name_ar' => 'CRELO',
            'name_en' => 'CRELO',
            'tagline_ar' => 'لمسة حلوة وتجربة خفيفة',
            'tagline_en' => 'A sweet touch and a light experience',
            'about_ar' => 'CRELO علامة ضمن أفق الحروف، تقدّم تجربة حلويات عصرية بهوية ناعمة وحضور مميز.',
            'about_en' => 'CRELO is a UFUQ brand offering a contemporary sweets experience with a soft identity and a distinct presence.',
            'hero_image' => 'assets/img/gallery-4.jpg',
            'gallery' => ['assets/img/gallery-4.jpg', 'assets/img/gallery-5.jpg', 'assets/img/gallery-2.jpg'],
        ],
    ];

    $rows = $pdo->query('SELECT * FROM brands ORDER BY id')->fetchAll();
    $update = $pdo->prepare('UPDATE brands SET slug=?, name_ar=?, name_en=?, tagline_ar=?, tagline_en=?, about_ar=?, about_en=?, hero_image=?, website_url=? WHERE id=?');
    $galleryCount = $pdo->prepare('SELECT COUNT(*) FROM brand_gallery WHERE brand_id = ?');
    $galleryInsert = $pdo->prepare('INSERT INTO brand_gallery (brand_id, image, sort_order) VALUES (?, ?, ?)');

    foreach ($rows as $row) {
        $key = brand_normalize_key($row['name'] ?? '');
        $preset = $defaults[$key] ?? null;
        $slug = trim((string) ($row['slug'] ?? ''));
        if ($slug === '') {
            $slug = $preset['slug'] ?? brand_make_slug((string) $row['name'], (int) $row['id']);
        }

        $nameAr = trim((string) ($row['name_ar'] ?? '')) ?: ($preset['name_ar'] ?? (string) $row['name']);
        $nameEn = trim((string) ($row['name_en'] ?? '')) ?: ($preset['name_en'] ?? (string) $row['name']);
        $taglineAr = trim((string) ($row['tagline_ar'] ?? '')) ?: ($preset['tagline_ar'] ?? '');
        $taglineEn = trim((string) ($row['tagline_en'] ?? '')) ?: ($preset['tagline_en'] ?? '');
        $aboutAr = trim((string) ($row['about_ar'] ?? '')) ?: ($preset['about_ar'] ?? '');
        $aboutEn = trim((string) ($row['about_en'] ?? '')) ?: ($preset['about_en'] ?? '');
        $hero = trim((string) ($row['hero_image'] ?? '')) ?: ($preset['hero_image'] ?? '');
        $website = trim((string) ($row['website_url'] ?? ''));
        if ($website === '') {
            $website = brand_href($row['url'] ?? '');
        }

        $update->execute([$slug, $nameAr, $nameEn, $taglineAr, $taglineEn, $aboutAr, $aboutEn, $hero, $website, (int) $row['id']]);

        $galleryCount->execute([(int) $row['id']]);
        if ((int) $galleryCount->fetchColumn() === 0 && !empty($preset['gallery'])) {
            foreach ($preset['gallery'] as $index => $image) {
                $galleryInsert->execute([(int) $row['id'], $image, $index + 1]);
            }
        }
    }
}

function brand_logo_fs_path(string $logo): string
{
    $logo = trim($logo);
    if ($logo === '') {
        return '';
    }
    if (str_starts_with($logo, 'assets/')) {
        return ROOT_PATH . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $logo);
    }
    return UPLOAD_PATH . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $logo), DIRECTORY_SEPARATOR);
}

function brand_hex(int $r, int $g, int $b): string
{
    return sprintf('#%02x%02x%02x', max(0, min(255, $r)), max(0, min(255, $g)), max(0, min(255, $b)));
}

function brand_mix_hex(string $hex, string $toward, float $amount): string
{
    $amount = max(0, min(1, $amount));
    $from = sscanf(ltrim($hex, '#'), '%02x%02x%02x') ?: [0, 0, 0];
    $to = sscanf(ltrim($toward, '#'), '%02x%02x%02x') ?: [255, 255, 255];
    return brand_hex(
        (int) round($from[0] + ($to[0] - $from[0]) * $amount),
        (int) round($from[1] + ($to[1] - $from[1]) * $amount),
        (int) round($from[2] + ($to[2] - $from[2]) * $amount)
    );
}

function brand_theme_from_logo(string $logo): array
{
    $theme = [
        'ink' => '#1c1c1c',
        'accent' => '#3a3a3a',
        'accent_deep' => '#222222',
        'paper' => '#f4f4f2',
        'mist' => '#ececea',
        'hero' => '#111111',
        'on_accent' => '#ffffff',
    ];

    $path = brand_logo_fs_path($logo);
    if ($path === '' || !is_file($path) || !function_exists('imagecreatefromstring')) {
        return $theme;
    }

    $raw = @file_get_contents($path);
    $img = $raw !== false ? @imagecreatefromstring($raw) : false;
    if (!$img) {
        return $theme;
    }

    $width = imagesx($img);
    $height = imagesy($img);
    $stepX = max(1, (int) floor($width / 56));
    $stepY = max(1, (int) floor($height / 56));
    $buckets = [];
    $bg = ['n' => 0, 'r' => 0, 'g' => 0, 'b' => 0];

    for ($y = 0; $y < $height; $y += $stepY) {
        for ($x = 0; $x < $width; $x += $stepX) {
            $rgba = imagecolorat($img, $x, $y);
            $alpha = ($rgba & 0x7F000000) >> 24;
            $r = ($rgba >> 16) & 0xFF;
            $g = ($rgba >> 8) & 0xFF;
            $b = $rgba & 0xFF;
            if ($alpha > 96) {
                continue;
            }
            $lum = (0.2126 * $r) + (0.7152 * $g) + (0.0722 * $b);
            if ($lum >= 238) {
                $bg['n']++;
                $bg['r'] += $r;
                $bg['g'] += $g;
                $bg['b'] += $b;
                continue;
            }
            $key = ((int) ($r / 18)) . '-' . ((int) ($g / 18)) . '-' . ((int) ($b / 18));
            if (!isset($buckets[$key])) {
                $buckets[$key] = ['n' => 0, 'r' => 0, 'g' => 0, 'b' => 0, 'lum' => 0.0, 'sat' => 0.0];
            }
            $max = max($r, $g, $b);
            $min = min($r, $g, $b);
            $buckets[$key]['n']++;
            $buckets[$key]['r'] += $r;
            $buckets[$key]['g'] += $g;
            $buckets[$key]['b'] += $b;
            $buckets[$key]['lum'] += $lum;
            $buckets[$key]['sat'] += $max === 0 ? 0 : (($max - $min) / $max);
        }
    }
    imagedestroy($img);

    if (!$buckets) {
        return $theme;
    }

    $colors = [];
    foreach ($buckets as $bucket) {
        $n = max(1, $bucket['n']);
        $colors[] = [
            'n' => $bucket['n'],
            'r' => (int) round($bucket['r'] / $n),
            'g' => (int) round($bucket['g'] / $n),
            'b' => (int) round($bucket['b'] / $n),
            'lum' => $bucket['lum'] / $n,
            'sat' => $bucket['sat'] / $n,
        ];
    }

    usort($colors, static fn(array $a, array $b): int => $b['n'] <=> $a['n']);
    $ink = $colors[0];
    foreach ($colors as $color) {
        if ($color['lum'] < $ink['lum'] && $color['n'] >= max(2, (int) ($colors[0]['n'] * 0.18))) {
            $ink = $color;
        }
    }

    $accent = $ink;
    foreach ($colors as $color) {
        if ($color['sat'] > $accent['sat'] + 0.08 && $color['lum'] > 28 && $color['lum'] < 220) {
            $accent = $color;
        }
    }
    if ($accent['sat'] < 0.12) {
        $accent = [
            'r' => min(255, $ink['r'] + 28),
            'g' => min(255, $ink['g'] + 28),
            'b' => min(255, $ink['b'] + 28),
            'lum' => min(255, $ink['lum'] + 28),
        ];
    }

    $paper = $bg['n'] > 0
        ? brand_hex((int) round($bg['r'] / $bg['n']), (int) round($bg['g'] / $bg['n']), (int) round($bg['b'] / $bg['n']))
        : '#f4f4f2';
    $paper = brand_mix_hex($paper, '#ffffff', 0.18);

    $inkHex = brand_hex($ink['r'], $ink['g'], $ink['b']);
    $accentHex = brand_hex((int) $accent['r'], (int) $accent['g'], (int) $accent['b']);
    $accentLum = (0.2126 * $accent['r']) + (0.7152 * $accent['g']) + (0.0722 * $accent['b']);

    return [
        'ink' => $inkHex,
        'accent' => $accentHex,
        'accent_deep' => brand_mix_hex($accentHex, '#000000', 0.22),
        'paper' => $paper,
        'mist' => brand_mix_hex($paper, $inkHex, 0.08),
        'hero' => brand_mix_hex($inkHex, '#000000', 0.28),
        'on_accent' => $accentLum > 168 ? '#141414' : '#ffffff',
    ];
}

function brand_theme_style(array $theme): string
{
    return implode(';', [
        '--brand-ink:' . $theme['ink'],
        '--brand-accent:' . $theme['accent'],
        '--brand-accent-deep:' . $theme['accent_deep'],
        '--brand-paper:' . $theme['paper'],
        '--brand-mist:' . $theme['mist'],
        '--brand-hero:' . $theme['hero'],
        '--brand-on-accent:' . $theme['on_accent'],
    ]);
}
