<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = db();
$edit = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM brands WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}

if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM brands WHERE id = ?')->execute([(int) $_GET['delete']]);
    flash_set('success', 'تم حذف العلامة');
    redirect(admin_url('brands.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $logo = handle_upload('logo');
    $name = trim((string) ($_POST['name'] ?? ''));
    $url = brand_href($_POST['url'] ?? '');
    $sort = (int) ($_POST['sort_order'] ?? 0);
    $active = isset($_POST['is_active']) ? 1 : 0;

    if ($id > 0) {
        if ($logo) {
            $pdo->prepare('UPDATE brands SET name=?, url=?, sort_order=?, is_active=?, logo=? WHERE id=?')
                ->execute([$name, $url, $sort, $active, $logo, $id]);
        } else {
            $pdo->prepare('UPDATE brands SET name=?, url=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$name, $url, $sort, $active, $id]);
        }
        flash_set('success', 'تم تحديث العلامة');
    } else {
        $pdo->prepare('INSERT INTO brands (name, url, sort_order, is_active, logo) VALUES (?,?,?,?,?)')
            ->execute([$name, $url, $sort, $active, $logo ?: '']);
        flash_set('success', 'تمت إضافة العلامة');
    }
    redirect(admin_url('brands.php'));
    exit;
}

$rows = $pdo->query('SELECT * FROM brands ORDER BY sort_order, id')->fetchAll();
admin_header('إدارة العلامات التجارية');
flash_show();
?>
<div class="panel">
    <h2><?= $edit ? 'تعديل علامة' : 'إضافة علامة' ?></h2>
    <form method="post" enctype="multipart/form-data" class="form-grid">
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
        <label>الاسم<input type="text" name="name" value="<?= e($edit['name'] ?? '') ?>" required></label>
        <label>رابط العلامة<input type="text" name="url" value="<?= e(($edit['url'] ?? '') === '#' ? '' : ($edit['url'] ?? '')) ?>" placeholder="https://example.com" inputmode="url"></label>
        <p class="full" style="margin:0;color:#6b6b6b;font-size:0.88rem;">يُفتح هذا الرابط في نافذة جديدة عند الضغط على العلامة في الموقع.</p>
        <label>الترتيب<input type="number" name="sort_order" value="<?= e((string) ($edit['sort_order'] ?? 0)) ?>"></label>
        <label>الشعار<input type="file" name="logo" accept="image/*"></label>
        <label><span><input type="checkbox" name="is_active" <?= !isset($edit) || !empty($edit['is_active']) ? 'checked' : '' ?>> نشط</span></label>
        <div class="full actions">
            <button class="btn btn-accent" type="submit"><?= $edit ? 'تحديث' : 'إضافة' ?></button>
            <?php if ($edit): ?><a class="btn btn-ghost" href="brands.php">إلغاء</a><?php endif; ?>
        </div>
    </form>
</div>
<div class="panel">
    <h2>العلامات</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>شعار</th><th>الاسم</th><th>الرابط</th><th>الترتيب</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?php if ($row['logo']): ?><img class="thumb" src="<?= e(upload_url($row['logo'])) ?>" alt=""><?php else: ?><strong><?= e($row['name']) ?></strong><?php endif; ?></td>
                    <td><?= e($row['name']) ?></td>
                    <td><?php $href = brand_href($row['url'] ?? ''); ?><?php if ($href !== ''): ?><a href="<?= e($href) ?>" target="_blank" rel="noopener"><?= e($href) ?></a><?php else: ?>—<?php endif; ?></td>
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
