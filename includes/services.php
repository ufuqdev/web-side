<?php
declare(strict_types=1);

function service_icon_choices(): array
{
    return [
        'coffee' => 'القهوة',
        'sweets' => 'الحلويات',
        'spark' => 'عام',
        'layers' => 'طبقات',
        'megaphone' => 'إعلان',
        'palette' => 'تصميم',
        'compass' => 'استشارات',
    ];
}

function service_icon_key(array $service): string
{
    $icon = strtolower(trim((string) ($service['icon'] ?? '')));
    $choices = service_icon_choices();
    $title = trim((string) ($service['title_ar'] ?? '') . ' ' . (string) ($service['title_en'] ?? ''));
    $legacy = ['', 'spark', 'layers', 'megaphone', 'palette', 'compass'];

    if (in_array($icon, $legacy, true)) {
        if (service_title_matches($title, ['قهو', 'coffee'])) {
            return 'coffee';
        }
        if (service_title_matches($title, ['حلو', 'sweet', 'dessert', 'pastry', 'cake'])) {
            return 'sweets';
        }
    }

    return isset($choices[$icon]) ? $icon : 'spark';
}

function service_icon_src(array $service): string
{
    return url('assets/img/service-' . service_icon_key($service) . '.svg') . '?v=service-icons-2';
}

function service_title_matches(string $title, array $needles): bool
{
    foreach ($needles as $needle) {
        $found = function_exists('mb_stripos')
            ? mb_stripos($title, $needle, 0, 'UTF-8')
            : stripos($title, $needle);
        if ($found !== false) {
            return true;
        }
    }

    return false;
}

function ensure_service_icons(PDO $pdo): void
{
    $rows = $pdo->query('SELECT id, title_ar, title_en, icon FROM services')->fetchAll();
    $update = $pdo->prepare('UPDATE services SET icon = ? WHERE id = ?');

    foreach ($rows as $row) {
        $resolved = service_icon_key($row);
        if (in_array($resolved, ['coffee', 'sweets'], true) && $resolved !== (string) ($row['icon'] ?? '')) {
            $update->execute([$resolved, (int) $row['id']]);
        }
    }
}
