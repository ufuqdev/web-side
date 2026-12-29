<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_admin();

// values.php sets $kind before including this file.
$kind = ($kind ?? 'goal') === 'value' ? 'value' : 'goal';
$page = $kind === 'value' ? 'values.php' : 'goals.php';
$text = $kind === 'value'
    ? ['page' => 'إدارة قيمنا', 'list' => 'القيم', 'add' => 'إضافة قيمة', 'edit' => 'تعديل قيمة', 'added' => 'تمت إضافة القيمة', 'updated' => 'تم تحديث القيمة', 'deleted' => 'تم حذف القيمة']
    : ['page' => 'إدارة أهدافنا', 'list' => 'الأهداف', 'add' => 'إضافة هدف', 'edit' => 'تعديل هدف', 'added' => 'تمت إضافة الهدف', 'updated' => 'تم تحديث الهدف', 'deleted' => 'تم حذف الهدف'];

$pdo = db();
$edit = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM goals WHERE id = ? AND kind = ?');
    $stmt->execute([(int) $_GET['edit'], $kind]);
    $edit = $stmt->fetch() ?: null;
}

if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM goals WHERE id = ? AND kind = ?')->execute([(int) $_GET['delete'], $kind]);
    flash_set('success', $text['deleted']);
    redirect(admin_url($page));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $back = admin_url($page) . ($id > 0 ? '?edit=' . $id : '');
    $icon = handle_upload('icon');
    if (!$icon && ($_FILES['icon']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        flash_set('error', 'تعذر رفع الأيقونة. استخدم ملف PNG أو SVG أو JPG أو WEBP بحجم صغير');
        redirect($back);
    }

    $data = [
        trim((string) ($_POST['title_ar'] ?? '')),
        trim((string) ($_POST['title_en'] ?? '')),
        trim((string) ($_POST['description_ar'] ?? '')),
        trim((string) ($_POST['description_en'] ?? '')),
        (int) ($_POST['sort_order'] ?? 0),
        isset($_POST['is_active']) ? 1 : 0,
    ];

    if ($id > 0) {
        $pdo->prepare('UPDATE goals SET title_ar=?, title_en=?, description_ar=?, description_en=?, sort_order=?, is_active=? WHERE id=? AND kind=?')
            ->execute([...$data, $id, $kind]);
        if ($icon) {
            $pdo->prepare('UPDATE goals SET icon=? WHERE id=? AND kind=?')->execute([$icon, $id, $kind]);
        }
        flash_set('success', $text['updated']);
    } else {
        if (!$icon) {
            flash_set('error', 'يرجى اختيار أيقونة');
            redirect($back);
        }
        $pdo->prepare('INSERT INTO goals (title_ar, title_en, description_ar, description_en, sort_order, is_active, icon, kind) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([...$data, $icon, $kind]);
        flash_set('success', $text['added']);
    }
    redirect(admin_url($page));
}

$stmt = $pdo->prepare('SELECT * FROM goals WHERE kind = ? ORDER BY sort_order, id');
$stmt->execute([$kind]);
$rows = $stmt->fetchAll();
admin_header($text['page']);
flash_show();
?>
<div class="panel">
    <h2><?= e($edit ? $text['edit'] : $text['add']) ?></h2>
    <form method="post" enctype="multipart/form-data" class="form-grid">
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
        <label>العنوان عربي<input type="text" name="title_ar" value="<?= e($edit['title_ar'] ?? '') ?>" required></label>
        <label>العنوان English<input type="text" name="title_en" value="<?= e($edit['title_en'] ?? '') ?>"></label>
        <label class="full">الوصف عربي (اختياري)<textarea name="description_ar" rows="3"><?= e($edit['description_ar'] ?? '') ?></textarea></label>
        <label class="full">الوصف English (اختياري)<textarea name="description_en" rows="3"><?= e($edit['description_en'] ?? '') ?></textarea></label>
        <label>الأيقونة (PNG أو SVG بخلفية شفافة)<input type="file" name="icon" accept="image/png,image/svg+xml,image/webp,image/jpeg,image/gif" <?= $edit ? '' : 'required' ?>></label>
        <label>الترتيب<input type="number" name="sort_order" value="<?= e((string) ($edit['sort_order'] ?? 0)) ?>"></label>
        <?php if (!empty($edit['icon'])): ?>
            <div class="full"><img class="thumb" src="<?= e(upload_url($edit['icon'])) ?>" alt=""></div>
        <?php endif; ?>
        <label><span><input type="checkbox" name="is_active" <?= !isset($edit) || !empty($edit['is_active']) ? 'checked' : '' ?>> نشط</span></label>
        <div class="full actions">
            <button class="btn btn-accent" type="submit"><?= $edit ? 'تحديث' : 'إضافة' ?></button>
            <?php if ($edit): ?><a class="btn btn-ghost" href="<?= e($page) ?>">إلغاء</a><?php endif; ?>
        </div>
    </form>
</div>
<div class="panel">
    <h2><?= e($text['list']) ?></h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>الأيقونة</th><th>العنوان</th><th>الوصف</th><th>الترتيب</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?php if ($row['icon']): ?><img class="thumb" src="<?= e(upload_url($row['icon'])) ?>" alt=""><?php endif; ?></td>
                    <td><?= e($row['title_ar'] ?: $row['title_en']) ?></td>
                    <td><?= e($row['description_ar'] ?: $row['description_en']) ?></td>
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
