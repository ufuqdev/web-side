<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/config.php';

function admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void
{
    if (!admin_logged_in()) {
        redirect(admin_url('index.php'));
    }
}

function attempt_login(string $username, string $password): bool
{
    $stmt = db()->prepare('SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }
    $_SESSION['admin_id'] = (int) $user['id'];
    $_SESSION['admin_username'] = $user['username'];
    return true;
}

function admin_logout(): void
{
    unset($_SESSION['admin_id'], $_SESSION['admin_username']);
}

function admin_header(string $title): void
{
    $user = e($_SESSION['admin_username'] ?? 'admin');
    echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . e($title) . ' | UFUQ Admin</title>';
    echo '<link rel="icon" href="../favicon.ico?v=corners" sizes="any">';
    echo '<link rel="icon" type="image/png" sizes="16x16" href="../assets/img/favicon-16x16.png?v=corners">';
    echo '<link rel="icon" type="image/png" sizes="32x32" href="../assets/img/favicon-32x32.png?v=corners">';
    echo '<link rel="apple-touch-icon" href="../assets/img/apple-touch-icon.png?v=corners">';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
    echo '<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="../assets/css/admin.css?v=service-icons">';
    echo '</head><body class="admin-body"><aside class="admin-sidebar">';
    echo '<div class="admin-brand"><img src="../assets/img/logo-white.png" alt="UFUQ"><span>لوحة التحكم</span></div>';
    echo '<nav>';
    $links = [
        'dashboard.php' => 'الرئيسية',
        'banners.php' => 'البنرات',
        'sections.php' => 'وصف الأقسام',
        'brands.php' => 'العلامات',
        'goals.php' => 'أهدافنا',
        'values.php' => 'قيمنا',
        'services.php' => 'الخدمات',
        'certificates.php' => 'الاعتمادات',
        'branches.php' => 'الفروع',
        'gallery.php' => 'المعرض',
        'messages.php' => 'الرسائل',
        'contact.php' => 'التواصل',
        'settings.php' => 'الإعدادات',
    ];
    $current = basename($_SERVER['PHP_SELF'] ?? '');
    foreach ($links as $href => $label) {
        $active = $current === $href ? ' class="active"' : '';
        echo '<a href="' . e($href) . '"' . $active . '>' . e($label) . '</a>';
    }
    echo '</nav>';
    echo '<div class="admin-user"><span>' . $user . '</span><a href="logout.php">خروج</a></div>';
    echo '</aside><div class="admin-main"><header class="admin-top"><h1>' . e($title) . '</h1>';
    echo '<a class="btn btn-ghost" href="../index.php" target="_blank">عرض الموقع</a></header><div class="admin-content">';
}

function admin_footer(): void
{
    echo '</div></div></body></html>';
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_show(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    echo '<div class="alert alert-' . e($f['type']) . '">' . e($f['message']) . '</div>';
}
