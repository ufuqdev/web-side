<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = db();
$edit = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM banners WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}

if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM banners WHERE id = ?')->execute([(int) $_GET['delete']]);
    flash_set('success', 'تم حذف البنر');
    redirect(admin_url('banners.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $image = handle_upload('image');
    $data = [
        trim((string) ($_POST['title_ar'] ?? '')),
        trim((string) ($_POST['title_en'] ?? '')),
        trim((string) ($_POST['subtitle_ar'] ?? '')),
        trim((string) ($_POST['subtitle_en'] ?? '')),
        trim((string) ($_POST['cta_label_ar'] ?? '')),
        trim((string) ($_POST['cta_label_en'] ?? '')),
        trim((string) ($_POST['cta_url'] ?? '')),
        (int) ($_POST['sort_order'] ?? 0),
        isset($_POST['is_active']) ? 1 : 0,
    ];

    if ($id > 0) {
        if ($image) {
            $pdo->prepare('UPDATE banners SET title_ar=?, title_en=?, subtitle_ar=?, subtitle_en=?, cta_label_ar=?, cta_label_en=?, cta_url=?, sort_order=?, is_active=?, image=? WHERE id=?')
                ->execute([...$data, $image, $id]);
        } else {
            $pdo->prepare('UPDATE banners SET title_ar=?, title_en=?, subtitle_ar=?, subtitle_en=?, cta_label_ar=?, cta_label_en=?, cta_url=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([...$data, $id]);
        }
        flash_set('success', 'تم تحديث البنر');
    } else {
        $img = $image ?: 'assets/img/hero-placeholder.svg';
        $pdo->prepare('INSERT INTO banners (title_ar, title_en, subtitle_ar, subtitle_en, cta_label_ar, cta_label_en, cta_url, sort_order, is_active, image) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([...$data, $img]);
        flash_set('success', 'تمت إضافة البنر');
    }
    redirect(admin_url('banners.php'));
    exit;
}

$rows = $pdo->query('SELECT * FROM banners ORDER BY sort_order, id')->fetchAll();
admin_header('إدارة البنرات');
flash_show();
?>
<div class="panel">
    <h2><?= $edit ? 'تعديل بنر' : 'إضافة بنر' ?></h2>
    <form method="post" enctype="multipart/form-data" class="form-grid">
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
        <label>العنوان عربي<input type="text" name="title_ar" value="<?= e($edit['title_ar'] ?? '') ?>" required></label>
        <label>العنوان English<input type="text" name="title_en" value="<?= e($edit['title_en'] ?? '') ?>"></label>
        <label>النص الفرعي عربي<textarea name="subtitle_ar" rows="2"><?= e($edit['subtitle_ar'] ?? '') ?></textarea></label>
        <label>النص الفرعي English<textarea name="subtitle_en" rows="2"><?= e($edit['subtitle_en'] ?? '') ?></textarea></label>
        <label>نص الزر عربي<input type="text" name="cta_label_ar" value="<?= e($edit['cta_label_ar'] ?? '') ?>"></label>
        <label>نص الزر English<input type="text" name="cta_label_en" value="<?= e($edit['cta_label_en'] ?? '') ?>"></label>
        <label>رابط الزر<input type="text" name="cta_url" value="<?= e($edit['cta_url'] ?? '#brands') ?>"></label>
        <label>الترتيب<input type="number" name="sort_order" value="<?= e((string) ($edit['sort_order'] ?? 0)) ?>"></label>
        <label class="full">صورة البنر
            <input type="file" name="image" accept="image/*">
            <?php if (!empty($edit['image'])): ?><small>الحالية: <?= e($edit['image']) ?></small><?php endif; ?>
        </label>
        <label><span><input type="checkbox" name="is_active" <?= !isset($edit) || !empty($edit['is_active']) ? 'checked' : '' ?>> نشط</span></label>
        <div class="full actions">
            <button class="btn btn-accent" type="submit"><?= $edit ? 'تحديث' : 'إضافة' ?></button>
            <?php if ($edit): ?><a class="btn btn-ghost" href="banners.php">إلغاء</a><?php endif; ?>
        </div>
    </form>
</div>
<div class="panel">
    <h2>البنرات الحالية</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>صورة</th><th>العنوان</th><th>الترتيب</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?php if ($row['image']): ?><img class="thumb" src="<?= e(upload_url($row['image'])) ?>" alt=""><?php endif; ?></td>
                    <td><?= e($row['title_ar'] ?: $row['title_en']) ?></td>
                    <td><?= (int) $row['sort_order'] ?></td>
                    <td><span class="badge <?= $row['is_active'] ? 'badge-on' : 'badge-off' ?>"><?= $row['is_active'] ? 'نشط' : 'موقوف' ?></span></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-ghost" href="?edit=<?= (int) $row['id'] ?>">تعديل</a>
                        <a class="btn btn-sm btn-danger" href="?delete=<?= (int) $row['id'] ?>" onclick="return confirm('حذف البنر؟')">حذف</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php admin_footer(); ?>
