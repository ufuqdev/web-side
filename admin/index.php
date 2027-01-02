<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (admin_logged_in()) {
    redirect(admin_url('dashboard.php'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if (attempt_login($username, $password)) {
        redirect(admin_url('dashboard.php'));
    }
    $error = 'بيانات الدخول غير صحيحة';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول | UFUQ Admin</title>
    <link rel="icon" href="../favicon.ico?v=corners" sizes="any">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/img/favicon-16x16.png?v=corners">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/favicon-32x32.png?v=corners">
    <link rel="apple-touch-icon" href="../assets/img/apple-touch-icon.png?v=corners">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css?v=service-icons">
</head>
<body class="login-page">
    <div class="login-box">
        <img src="../assets/img/logo-clear.png" alt="UFUQ">
        <h1>لوحة تحكم أفق الحروف</h1>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="<?= e(admin_url('index.php')) ?>">
            <label>اسم المستخدم
                <input type="text" name="username" required autocomplete="username" value="admin">
            </label>
            <label>كلمة المرور
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button class="btn btn-accent" type="submit">دخول</button>
        </form>
        <p class="login-hint">الافتراضي: admin / admin123</p>
    </div>
</body>
</html>
