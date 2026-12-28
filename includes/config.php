<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('ROOT_PATH', dirname(__DIR__));
define('DATA_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'data');
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('DB_PATH', DATA_PATH . DIRECTORY_SEPARATOR . 'ufuq.sqlite');
define('BASE_URL', ''); // e.g. '' or '/ufuq-web' if in subfolder

if (!is_dir(DATA_PATH)) {
    mkdir(DATA_PATH, 0755, true);
}
if (!is_dir(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0755, true);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_URL . '/' . $path;
}

function admin_url(string $path = 'dashboard.php'): string
{
    return url('admin/' . ltrim($path, '/'));
}

function redirect(string $path): void
{
    header('Location: ' . $path, true, 302);
    exit;
}

function brand_href(?string $url): string
{
    $url = trim((string) $url);
    if ($url === '' || $url === '#') {
        return '';
    }
    if (preg_match('#^(https?:)?//#i', $url) || str_starts_with($url, 'mailto:') || str_starts_with($url, 'tel:') || str_starts_with($url, '/') || str_starts_with($url, '#')) {
        return $url;
    }
    return 'https://' . ltrim($url, '/');
}

function maps_url(): string
{
    $url = trim((string) setting('maps_url', ''));
    return $url !== '' ? $url : 'https://maps.app.goo.gl/d7EewyGSkCGtwmgB9';
}

function maps_lat(): float
{
    $lat = (float) setting('map_lat', '26.4055718');
    return $lat !== 0.0 ? $lat : 26.4055718;
}

function maps_lng(): float
{
    $lng = (float) setting('map_lng', '43.9034549');
    return $lng !== 0.0 ? $lng : 43.9034549;
}

function upload_url(?string $filename): string
{
    if (!$filename) {
        return '';
    }
    if (str_starts_with($filename, 'http://') || str_starts_with($filename, 'https://') || str_starts_with($filename, 'assets/')) {
        return url($filename);
    }
    return url('uploads/' . ltrim($filename, '/'));
}

function &settings_cache(): array
{
    static $cache = [];
    return $cache;
}

function setting(string $key, ?string $default = null): ?string
{
    $cache = &settings_cache();
    if ($cache === []) {
        $rows = db()->query('SELECT key, value FROM settings')->fetchAll();
        foreach ($rows as $row) {
            $cache[$row['key']] = $row['value'];
        }
    }
    return $cache[$key] ?? $default;
}

function set_setting(string $key, string $value): void
{
    $stmt = db()->prepare('INSERT INTO settings (key, value) VALUES (?, ?)
        ON CONFLICT(key) DO UPDATE SET value = excluded.value');
    $stmt->execute([$key, $value]);
    $cache = &settings_cache();
    $cache[$key] = $value;
}

function handle_upload(string $field, string $subdir = ''): ?string
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, $allowed, true)) {
        return null;
    }
    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/svg+xml' => 'svg',
        default => 'bin',
    };
    $dir = UPLOAD_PATH . ($subdir ? DIRECTORY_SEPARATOR . trim($subdir, '/\\') : '');
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = $dir . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return null;
    }
    $relative = ($subdir ? trim($subdir, '/\\') . '/' : '') . $name;
    return $relative;
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/i18n.php';
