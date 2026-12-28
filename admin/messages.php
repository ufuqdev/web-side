<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = db();

if (isset($_GET['read'])) {
    $pdo->prepare('UPDATE messages SET is_read = 1 WHERE id = ?')->execute([(int) $_GET['read']]);
    redirect(admin_url('messages.php'));
    exit;
}

if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM messages WHERE id = ?')->execute([(int) $_GET['delete']]);
    flash_set('success', 'تم حذف الرسالة');
    redirect(admin_url('messages.php'));
    exit;
}

$rows = $pdo->query('SELECT * FROM messages ORDER BY id DESC')->fetchAll();
admin_header('رسائل التواصل');
flash_show();
?>
<div class="panel">
    <h2>الوارد</h2>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>التاريخ</th>
                <th>الاسم</th>
                <th>البريد</th>
                <th>الموضوع</th>
                <th>الرسالة</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="6">لا توجد رسائل بعد.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <tr style="<?= $row['is_read'] ? '' : 'font-weight:700' ?>">
                    <td><?= e($row['created_at']) ?></td>
                    <td><?= e($row['name']) ?><br><small><?= e($row['phone']) ?></small></td>
                    <td><a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a></td>
                    <td><?= e($row['subject']) ?></td>
                    <td style="max-width:280px"><?= e($row['message']) ?></td>
                    <td class="actions">
                        <?php if (!$row['is_read']): ?>
                            <a class="btn btn-sm btn-ghost" href="?read=<?= (int) $row['id'] ?>">مقروء</a>
                        <?php endif; ?>
                        <a class="btn btn-sm btn-danger" href="?delete=<?= (int) $row['id'] ?>" onclick="return confirm('حذف الرسالة؟')">حذف</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php admin_footer(); ?>
