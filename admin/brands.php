<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = db();
$edit = null;
$galleryRows = [];

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM brands WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
    if ($edit) {
        $gStmt = $pdo->prepare('SELECT * FROM brand_gallery WHERE brand_id = ? ORDER BY sort_order, id');
        $gStmt->execute([(int) $edit['id']]);
        $galleryRows = $gStmt->fetchAll();
    }
}

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $pdo->prepare('DELETE FROM brand_gallery WHERE brand_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM brands WHERE id = ?')->execute([$id]);
    flash_set('success', 'تم حذف العلامة');
    redirect(admin_url('brands.php'));
    exit;
}

if (isset($_GET['delete_gallery'])) {
    $gid = (int) $_GET['delete_gallery'];
    $brandId = (int) ($_GET['edit'] ?? 0);
    $pdo->prepare('DELETE FROM brand_gallery WHERE id = ?')->execute([$gid]);
    flash_set('success', 'تم حذف صورة المعرض');
    redirect(admin_url('brands.php?edit=' . $brandId));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $logo = handle_upload('logo');
    $hero = handle_upload('hero_image');
    $name = trim((string) ($_POST['name'] ?? ''));
    $nameAr = trim((string) ($_POST['name_ar'] ?? ''));
    $nameEn = trim((string) ($_POST['name_en'] ?? ''));
    $slugInput = trim((string) ($_POST['slug'] ?? ''));
    $slug = brand_make_slug($slugInput !== '' ? $slugInput : ($nameEn ?: $name), $id);
    $url = brand_href($_POST['url'] ?? '');
    $website = brand_href($_POST['website_url'] ?? '');
    $instagram = brand_href($_POST['instagram_url'] ?? '');
    $tiktok = brand_href($_POST['tiktok_url'] ?? '');
    $xUrl = brand_href($_POST['x_url'] ?? '');
    $branchesUrl = brand_href($_POST['branches_url'] ?? '');
    $catalogUrl = brand_href($_POST['catalog_url'] ?? '');
    $taglineAr = trim((string) ($_POST['tagline_ar'] ?? ''));
    $taglineEn = trim((string) ($_POST['tagline_en'] ?? ''));
    $aboutAr = trim((string) ($_POST['about_ar'] ?? ''));
    $aboutEn = trim((string) ($_POST['about_en'] ?? ''));
    $sort = (int) ($_POST['sort_order'] ?? 0);
    $active = isset($_POST['is_active']) ? 1 : 0;
    $wholesale = isset($_POST['is_wholesale']) ? 1 : 0;

    if ($id > 0) {
        $current = $pdo->prepare('SELECT logo, hero_image FROM brands WHERE id = ?');
        $current->execute([$id]);
        $existing = $current->fetch() ?: ['logo' => '', 'hero_image' => ''];
        $logoValue = $logo ?: (string) $existing['logo'];
        $heroValue = $hero ?: (string) $existing['hero_image'];
        $pdo->prepare('UPDATE brands SET name=?, name_ar=?, name_en=?, slug=?, url=?, website_url=?, instagram_url=?, tiktok_url=?, x_url=?, branches_url=?, catalog_url=?, tagline_ar=?, tagline_en=?, about_ar=?, about_en=?, sort_order=?, is_active=?, is_wholesale=?, logo=?, hero_image=? WHERE id=?')
            ->execute([$name, $nameAr, $nameEn, $slug, $url, $website, $instagram, $tiktok, $xUrl, $branchesUrl, $catalogUrl, $taglineAr, $taglineEn, $aboutAr, $aboutEn, $sort, $active, $wholesale, $logoValue, $heroValue, $id]);
        $brandId = $id;
        flash_set('success', 'تم تحديث العلامة');
    } else {
        $pdo->prepare('INSERT INTO brands (name, name_ar, name_en, slug, url, website_url, instagram_url, tiktok_url, x_url, branches_url, catalog_url, tagline_ar, tagline_en, about_ar, about_en, sort_order, is_active, is_wholesale, logo, hero_image) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$name, $nameAr ?: $name, $nameEn ?: $name, $slug, $url, $website, $instagram, $tiktok, $xUrl, $branchesUrl, $catalogUrl, $taglineAr, $taglineEn, $aboutAr, $aboutEn, $sort, $active, $wholesale, $logo ?: '', $hero ?: '']);
        $brandId = (int) $pdo->lastInsertId();
        flash_set('success', 'تمت إضافة العلامة');
    }

    $galleryUploads = handle_uploads('gallery');
    if ($galleryUploads) {
        $maxSort = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM brand_gallery WHERE brand_id = ' . $brandId)->fetchColumn();
        $insert = $pdo->prepare('INSERT INTO brand_gallery (brand_id, image, sort_order) VALUES (?, ?, ?)');
        foreach ($galleryUploads as $image) {
            $maxSort++;
            $insert->execute([$brandId, $image, $maxSort]);
        }
    }

    if (!empty($_POST['gallery_sort']) && is_array($_POST['gallery_sort'])) {
        $sortStmt = $pdo->prepare('UPDATE brand_gallery SET sort_order = ? WHERE id = ? AND brand_id = ?');
        foreach ($_POST['gallery_sort'] as $galleryId => $order) {
            $sortStmt->execute([(int) $order, (int) $galleryId, $brandId]);
        }
    }

    redirect(admin_url('brands.php?edit=' . $brandId));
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
        <label>المسار slug<input type="text" name="slug" value="<?= e($edit['slug'] ?? '') ?>" placeholder="mdee"></label>
        <label>الاسم عربي<input type="text" name="name_ar" value="<?= e($edit['name_ar'] ?? '') ?>"></label>
        <label>الاسم English<input type="text" name="name_en" value="<?= e($edit['name_en'] ?? '') ?>"></label>
        <label>الشعار عربي<input type="text" name="tagline_ar" value="<?= e($edit['tagline_ar'] ?? '') ?>"></label>
        <label>الشعار English<input type="text" name="tagline_en" value="<?= e($edit['tagline_en'] ?? '') ?>"></label>
        <label class="full">نبذة عربي<textarea name="about_ar" rows="4"><?= e($edit['about_ar'] ?? '') ?></textarea></label>
        <label class="full">نبذة English<textarea name="about_en" rows="4"><?= e($edit['about_en'] ?? '') ?></textarea></label>
        <label>رابط الموقع<input type="text" name="website_url" value="<?= e($edit['website_url'] ?? ($edit['url'] ?? '')) ?>" placeholder="https://example.com" inputmode="url"></label>
        <label>رابط خارجي قديم<input type="text" name="url" value="<?= e(($edit['url'] ?? '') === '#' ? '' : ($edit['url'] ?? '')) ?>" placeholder="https://example.com" inputmode="url"></label>
        <label>Instagram<input type="text" name="instagram_url" value="<?= e($edit['instagram_url'] ?? '') ?>" placeholder="https://instagram.com/..." inputmode="url"></label>
        <label>TikTok<input type="text" name="tiktok_url" value="<?= e($edit['tiktok_url'] ?? '') ?>" placeholder="https://tiktok.com/..." inputmode="url"></label>
        <label>X<input type="text" name="x_url" value="<?= e($edit['x_url'] ?? '') ?>" placeholder="https://x.com/..." inputmode="url"></label>
        <label>رابط الفروع<input type="text" name="branches_url" value="<?= e($edit['branches_url'] ?? '') ?>" placeholder="https://maps.google.com/..." inputmode="url"></label>
        <label>رابط الكتالوج<input type="text" name="catalog_url" value="<?= e($edit['catalog_url'] ?? '') ?>" placeholder="https://..." inputmode="url"></label>
        <label>الترتيب<input type="number" name="sort_order" value="<?= e((string) ($edit['sort_order'] ?? 0)) ?>"></label>
        <label>الشعار<input type="file" name="logo" accept="image/*"></label>
        <label>صورة الغلاف<input type="file" name="hero_image" accept="image/*"></label>
        <label class="full">صور المعرض<input type="file" name="gallery[]" accept="image/*" multiple></label>
        <?php if (!empty($edit['logo']) || !empty($edit['hero_image'])): ?>
            <div class="full" style="display:flex;gap:1rem;flex-wrap:wrap;">
                <?php if (!empty($edit['logo'])): ?><img class="thumb" src="<?= e(upload_url($edit['logo'])) ?>" alt=""><?php endif; ?>
                <?php if (!empty($edit['hero_image'])): ?><img class="thumb" src="<?= e(upload_url($edit['hero_image'])) ?>" alt="" style="width:120px;height:72px;object-fit:cover;"><?php endif; ?>
            </div>
        <?php endif; ?>
        <label><span><input type="checkbox" name="is_active" <?= !isset($edit) || !empty($edit['is_active']) ? 'checked' : '' ?>> نشط</span></label>
        <label><span><input type="checkbox" name="is_wholesale" <?= !empty($edit['is_wholesale']) ? 'checked' : '' ?>> تظهر في قائمة الجملة</span></label>
        <?php if ($galleryRows): ?>
            <div class="full">
                <strong>معرض العلامة</strong>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:0.8rem;margin-top:0.7rem;">
                    <?php foreach ($galleryRows as $item): ?>
                        <div style="border:1px solid #d6d6d6;padding:0.5rem;background:#fff;">
                            <img src="<?= e(upload_url($item['image'])) ?>" alt="" style="width:100%;height:90px;object-fit:cover;">
                            <label>الترتيب<input type="number" name="gallery_sort[<?= (int) $item['id'] ?>]" value="<?= (int) $item['sort_order'] ?>"></label>
                            <a class="btn btn-sm btn-danger" href="?edit=<?= (int) $edit['id'] ?>&delete_gallery=<?= (int) $item['id'] ?>" onclick="return confirm('حذف الصورة؟')">حذف</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        <div class="full actions">
            <button class="btn btn-accent" type="submit"><?= $edit ? 'تحديث' : 'إضافة' ?></button>
            <?php if ($edit): ?>
                <a class="btn btn-ghost" href="../brand.php?slug=<?= e(urlencode((string) $edit['slug'])) ?>" target="_blank">عرض الصفحة</a>
                <a class="btn btn-ghost" href="brands.php">إلغاء</a>
            <?php endif; ?>
        </div>
    </form>
</div>
<div class="panel">
    <h2>العلامات</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>شعار</th><th>الاسم</th><th>الصفحة</th><th>الترتيب</th><th>الحالة</th><th>الجملة</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?php if ($row['logo']): ?><img class="thumb" src="<?= e(upload_url($row['logo'])) ?>" alt=""><?php else: ?><strong><?= e($row['name']) ?></strong><?php endif; ?></td>
                    <td><?= e($row['name']) ?></td>
                    <td><?php if (!empty($row['slug'])): ?><a href="../brand.php?slug=<?= e(urlencode((string) $row['slug'])) ?>" target="_blank"><?= e($row['slug']) ?></a><?php else: ?>—<?php endif; ?></td>
                    <td><?= (int) $row['sort_order'] ?></td>
                    <td><span class="badge <?= $row['is_active'] ? 'badge-on' : 'badge-off' ?>"><?= $row['is_active'] ? 'نشط' : 'موقوف' ?></span></td>
                    <td><span class="badge <?= !empty($row['is_wholesale']) ? 'badge-on' : 'badge-off' ?>"><?= !empty($row['is_wholesale']) ? 'جملة' : '—' ?></span></td>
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
