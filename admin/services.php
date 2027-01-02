<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = db();
$edit = null;
$icons = service_icon_choices();

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM services WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}

if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([(int) $_GET['delete']]);
    flash_set('success', 'تم حذف الخدمة');
    redirect(admin_url('services.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $data = [
        trim((string) ($_POST['title_ar'] ?? '')),
        trim((string) ($_POST['title_en'] ?? '')),
        trim((string) ($_POST['description_ar'] ?? '')),
        trim((string) ($_POST['description_en'] ?? '')),
        isset($icons[trim((string) ($_POST['icon'] ?? ''))]) ? trim((string) $_POST['icon']) : 'spark',
        (int) ($_POST['sort_order'] ?? 0),
        isset($_POST['is_active']) ? 1 : 0,
    ];
    if ($id > 0) {
        $pdo->prepare('UPDATE services SET title_ar=?, title_en=?, description_ar=?, description_en=?, icon=?, sort_order=?, is_active=? WHERE id=?')
            ->execute([...$data, $id]);
        flash_set('success', 'تم تحديث الخدمة');
    } else {
        $pdo->prepare('INSERT INTO services (title_ar, title_en, description_ar, description_en, icon, sort_order, is_active) VALUES (?,?,?,?,?,?,?)')
            ->execute($data);
        flash_set('success', 'تمت إضافة الخدمة');
    }
    redirect(admin_url('services.php'));
    exit;
}

$rows = $pdo->query('SELECT * FROM services ORDER BY sort_order, id')->fetchAll();
admin_header('إدارة الخدمات');
flash_show();
?>
<div class="panel">
    <h2><?= $edit ? 'تعديل خدمة' : 'إضافة خدمة' ?></h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
        <label>العنوان عربي<input type="text" name="title_ar" value="<?= e($edit['title_ar'] ?? '') ?>" required></label>
        <label>العنوان English<input type="text" name="title_en" value="<?= e($edit['title_en'] ?? '') ?>"></label>
        <label class="full">الوصف عربي<textarea name="description_ar" rows="3"><?= e($edit['description_ar'] ?? '') ?></textarea></label>
        <label class="full">الوصف English<textarea name="description_en" rows="3"><?= e($edit['description_en'] ?? '') ?></textarea></label>
        <label>الأيقونة
            <select name="icon">
                <?php foreach ($icons as $icon => $label): ?>
                    <option value="<?= e($icon) ?>" <?= service_icon_key($edit ?? ['icon' => 'spark']) === $icon ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>الترتيب<input type="number" name="sort_order" value="<?= e((string) ($edit['sort_order'] ?? 0)) ?>"></label>
        <label><span><input type="checkbox" name="is_active" <?= !isset($edit) || !empty($edit['is_active']) ? 'checked' : '' ?>> نشط</span></label>
        <div class="full actions">
            <button class="btn btn-accent" type="submit"><?= $edit ? 'تحديث' : 'إضافة' ?></button>
            <?php if ($edit): ?><a class="btn btn-ghost" href="services.php">إلغاء</a><?php endif; ?>
        </div>
    </form>
</div>
<div class="panel">
    <h2>الخدمات</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>العنوان</th><th>أيقونة</th><th>الترتيب</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= e($row['title_ar'] ?: $row['title_en']) ?></td>
                    <td>
                        <span class="service-icon-preview">
                            <img src="<?= e('../' . ltrim(service_icon_src($row), '/')) ?>" alt="">
                        </span>
                        <?= e($icons[service_icon_key($row)] ?? service_icon_key($row)) ?>
                    </td>
                    <td><?= (int) $row['sort_order'] ?></td>
                    <td><span class="badge <?= $row['is_active'] ? 'badge-on' : 'badge-off' ?>"><?= $row['is_active'] ? 'نشط' : 'موقوف' ?></span></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-ghost" href="?edit=<?= (int) $row['id'] ?>">تعديل</a>
                        <a class="btn btn-sm btn-danger" href="?delete=<?= (int) $row['id'] ?>" onclick="return confirm('حذف؟')">حذف</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php admin_footer(); ?>
