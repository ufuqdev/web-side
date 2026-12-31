<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = db();
$edit = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM certificates WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}

if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM certificates WHERE id = ?')->execute([(int) $_GET['delete']]);
    flash_set('success', 'تم حذف الاعتماد');
    redirect(admin_url('certificates.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $image = handle_upload('image');
    $titleAr = trim((string) ($_POST['title_ar'] ?? ''));
    $titleEn = trim((string) ($_POST['title_en'] ?? ''));
    $descAr = trim((string) ($_POST['description_ar'] ?? ''));
    $descEn = trim((string) ($_POST['description_en'] ?? ''));
    $sort = (int) ($_POST['sort_order'] ?? 0);
    $active = isset($_POST['is_active']) ? 1 : 0;

    if ($id > 0) {
        if ($image) {
            $pdo->prepare('UPDATE certificates SET title_ar=?, title_en=?, description_ar=?, description_en=?, sort_order=?, is_active=?, image=? WHERE id=?')
                ->execute([$titleAr, $titleEn, $descAr, $descEn, $sort, $active, $image, $id]);
        } else {
            $pdo->prepare('UPDATE certificates SET title_ar=?, title_en=?, description_ar=?, description_en=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$titleAr, $titleEn, $descAr, $descEn, $sort, $active, $id]);
        }
        flash_set('success', 'تم تحديث الاعتماد');
    } else {
        if (!$image) {
            flash_set('error', 'يرجى اختيار صورة الاعتماد');
            redirect(admin_url('certificates.php'));
            exit;
        }
        $pdo->prepare('INSERT INTO certificates (title_ar, title_en, description_ar, description_en, sort_order, is_active, image) VALUES (?,?,?,?,?,?,?)')
            ->execute([$titleAr, $titleEn, $descAr, $descEn, $sort, $active, $image]);
        flash_set('success', 'تمت إضافة الاعتماد');
    }
    redirect(admin_url('certificates.php'));
    exit;
}

$rows = $pdo->query('SELECT * FROM certificates ORDER BY sort_order, id')->fetchAll();
admin_header('إدارة الاعتمادات');
flash_show();
?>
<div class="panel">
    <h2><?= $edit ? 'تعديل اعتماد' : 'إضافة اعتماد' ?></h2>
    <form method="post" enctype="multipart/form-data" class="form-grid">
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
        <label>العنوان عربي <small>(اختياري)</small><input type="text" name="title_ar" value="<?= e($edit['title_ar'] ?? '') ?>"></label>
        <label>العنوان English <small>(optional)</small><input type="text" name="title_en" value="<?= e($edit['title_en'] ?? '') ?>"></label>
        <label class="full">الوصف عربي<textarea name="description_ar" rows="3"><?= e($edit['description_ar'] ?? '') ?></textarea></label>
        <label class="full">الوصف English<textarea name="description_en" rows="3"><?= e($edit['description_en'] ?? '') ?></textarea></label>
        <label>الترتيب<input type="number" name="sort_order" value="<?= e((string) ($edit['sort_order'] ?? 0)) ?>"></label>
        <label>صورة الاعتماد<input type="file" name="image" accept="image/*" <?= $edit ? '' : 'required' ?>></label>
        <?php if (!empty($edit['image'])): ?>
            <div class="full"><img class="thumb" src="<?= e(upload_url($edit['image'])) ?>" alt=""></div>
        <?php endif; ?>
        <label><span><input type="checkbox" name="is_active" <?= !isset($edit) || !empty($edit['is_active']) ? 'checked' : '' ?>> نشط</span></label>
        <div class="full actions">
            <button class="btn btn-accent" type="submit"><?= $edit ? 'تحديث' : 'إضافة' ?></button>
            <?php if ($edit): ?><a class="btn btn-ghost" href="certificates.php">إلغاء</a><?php endif; ?>
        </div>
    </form>
</div>
<div class="panel">
    <h2>الاعتمادات</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>الصورة</th><th>العنوان</th><th>الوصف</th><th>الترتيب</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?php if ($row['image']): ?><img class="thumb" src="<?= e(upload_url($row['image'])) ?>" alt=""><?php endif; ?></td>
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
