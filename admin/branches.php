<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = db();
$edit = null;
$regionFilter = trim((string) ($_GET['region'] ?? ''));

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM branches WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare('SELECT * FROM branches WHERE id = ?');
    $stmt->execute([$id]);
    $branch = $stmt->fetch();
    if ($branch) {
        remember_deleted_branch($pdo, $branch);
        $pdo->prepare('DELETE FROM branches WHERE id = ?')->execute([$id]);
        flash_set('success', 'تم حذف الفرع');
    }
    redirect(admin_url('branches.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'save');
    if ($action === 'import') {
        $count = import_meltwater_branches($pdo, true);
        upsert_setting($pdo, 'meltwater_branches_imported', '1');
        flash_set('success', $count > 0 ? ('تم استيراد ' . $count . ' فرعاً من مشروع Meltwater') : 'لا توجد فروع جديدة للاستيراد');
        redirect(admin_url('branches.php'));
        exit;
    }

    $id = (int) ($_POST['id'] ?? 0);
    $lat = (float) ($_POST['lat'] ?? 0);
    $lng = (float) ($_POST['lng'] ?? 0);
    $mapsUrl = trim((string) ($_POST['maps_url'] ?? ''));
    if ($mapsUrl === '' && $lat && $lng) {
        $mapsUrl = branch_maps_url($lat, $lng);
    }
    $kind = (string) ($_POST['kind'] ?? 'branch');
    if (!in_array($kind, ['hq', 'branch'], true)) {
        $kind = 'branch';
    }
    $data = [
        trim((string) ($_POST['name_ar'] ?? '')),
        trim((string) ($_POST['name_en'] ?? '')),
        trim((string) ($_POST['address_ar'] ?? '')),
        trim((string) ($_POST['address_en'] ?? '')),
        trim((string) ($_POST['phone'] ?? '')),
        $lat,
        $lng,
        (int) ($_POST['sort_order'] ?? 0),
        isset($_POST['is_active']) ? 1 : 0,
        trim((string) ($_POST['region_ar'] ?? '')),
        trim((string) ($_POST['region_en'] ?? '')),
        trim((string) ($_POST['city_ar'] ?? '')),
        trim((string) ($_POST['city_en'] ?? '')),
        trim((string) ($_POST['brand'] ?? '')),
        $mapsUrl,
        $kind,
    ];
    if ($id > 0) {
        $pdo->prepare('UPDATE branches SET name_ar=?, name_en=?, address_ar=?, address_en=?, phone=?, lat=?, lng=?, sort_order=?, is_active=?, region_ar=?, region_en=?, city_ar=?, city_en=?, brand=?, maps_url=?, kind=? WHERE id=?')
            ->execute([...$data, $id]);
        flash_set('success', 'تم تحديث الفرع');
    } else {
        $pdo->prepare('INSERT INTO branches (name_ar, name_en, address_ar, address_en, phone, lat, lng, sort_order, is_active, region_ar, region_en, city_ar, city_en, brand, maps_url, kind) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute($data);
        flash_set('success', 'تمت إضافة الفرع');
    }
    redirect(admin_url('branches.php'));
    exit;
}

$regions = $pdo->query("SELECT DISTINCT region_ar FROM branches WHERE region_ar <> '' ORDER BY region_ar")->fetchAll(PDO::FETCH_COLUMN);
if ($regionFilter !== '') {
    $stmt = $pdo->prepare('SELECT * FROM branches WHERE region_ar = ? ORDER BY sort_order, id');
    $stmt->execute([$regionFilter]);
    $rows = $stmt->fetchAll();
} else {
    $rows = $pdo->query('SELECT * FROM branches ORDER BY sort_order, id')->fetchAll();
}

admin_header('إدارة الفروع');
flash_show();
?>
<div class="panel">
    <h2><?= $edit ? 'تعديل فرع' : 'إضافة فرع' ?></h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
        <label>الاسم عربي<input type="text" name="name_ar" value="<?= e($edit['name_ar'] ?? '') ?>" required></label>
        <label>الاسم English<input type="text" name="name_en" value="<?= e($edit['name_en'] ?? '') ?>"></label>
        <label>المنطقة عربي<input type="text" name="region_ar" value="<?= e($edit['region_ar'] ?? '') ?>" placeholder="منطقة الرياض"></label>
        <label>المنطقة English<input type="text" name="region_en" value="<?= e($edit['region_en'] ?? '') ?>" placeholder="Riyadh Region"></label>
        <label>المدينة عربي<input type="text" name="city_ar" value="<?= e($edit['city_ar'] ?? '') ?>"></label>
        <label>المدينة English<input type="text" name="city_en" value="<?= e($edit['city_en'] ?? '') ?>"></label>
        <label>العلامة<input type="text" name="brand" value="<?= e($edit['brand'] ?? '') ?>" placeholder="M DEE"></label>
        <label>النوع
            <select name="kind">
                <option value="branch" <?= (($edit['kind'] ?? 'branch') !== 'hq') ? 'selected' : '' ?>>فرع</option>
                <option value="hq" <?= (($edit['kind'] ?? '') === 'hq') ? 'selected' : '' ?>>المقر الرئيسي</option>
            </select>
        </label>
        <label>العنوان عربي<textarea name="address_ar" rows="2"><?= e($edit['address_ar'] ?? '') ?></textarea></label>
        <label>العنوان English<textarea name="address_en" rows="2"><?= e($edit['address_en'] ?? '') ?></textarea></label>
        <label>الهاتف<input type="text" name="phone" value="<?= e($edit['phone'] ?? '') ?>"></label>
        <label>رابط الخريطة<input type="url" name="maps_url" value="<?= e($edit['maps_url'] ?? '') ?>"></label>
        <label>الترتيب<input type="number" name="sort_order" value="<?= e((string) ($edit['sort_order'] ?? 0)) ?>"></label>
        <label>خط العرض (Lat)<input type="number" step="any" name="lat" value="<?= e((string) ($edit['lat'] ?? '0')) ?>"></label>
        <label>خط الطول (Lng)<input type="number" step="any" name="lng" value="<?= e((string) ($edit['lng'] ?? '0')) ?>"></label>
        <label><span><input type="checkbox" name="is_active" <?= !isset($edit) || !empty($edit['is_active']) ? 'checked' : '' ?>> نشط</span></label>
        <div class="full actions">
            <button class="btn btn-accent" type="submit"><?= $edit ? 'تحديث' : 'إضافة' ?></button>
            <?php if ($edit): ?><a class="btn btn-ghost" href="branches.php">إلغاء</a><?php endif; ?>
        </div>
    </form>
</div>
<div class="panel">
    <div class="actions" style="justify-content:space-between;margin-bottom:1rem">
        <h2 style="margin:0">الفروع</h2>
        <form method="post">
            <input type="hidden" name="action" value="import">
            <button class="btn btn-ghost" type="submit">استيراد الفروع من Meltwater</button>
        </form>
    </div>
    <form method="get" class="actions" style="margin-bottom:1rem">
        <label style="min-width:220px">تصفية حسب المنطقة
            <select name="region" onchange="this.form.submit()">
                <option value="">كل المناطق</option>
                <?php foreach ($regions as $region): ?>
                    <option value="<?= e((string) $region) ?>" <?= $regionFilter === $region ? 'selected' : '' ?>><?= e((string) $region) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>الاسم</th><th>العلامة</th><th>المنطقة</th><th>المدينة</th><th>الإحداثيات</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= e($row['name_ar'] ?: $row['name_en']) ?><?= (($row['kind'] ?? '') === 'hq') ? ' · المقر' : '' ?></td>
                    <td><?= e($row['brand'] ?? '') ?></td>
                    <td><?= e($row['region_ar'] ?? '') ?></td>
                    <td><?= e($row['city_ar'] ?? '') ?></td>
                    <td><?= e($row['lat'] . ', ' . $row['lng']) ?></td>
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
