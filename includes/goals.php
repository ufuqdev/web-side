<?php
declare(strict_types=1);

/**
 * Creates the goals table and adds the starter goals and values once.
 * The table holds both, told apart by `kind` ('goal' or 'value').
 */
function ensure_goals(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS goals (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title_ar TEXT NOT NULL DEFAULT '',
            title_en TEXT NOT NULL DEFAULT '',
            description_ar TEXT NOT NULL DEFAULT '',
            description_en TEXT NOT NULL DEFAULT '',
            icon TEXT NOT NULL DEFAULT '',
            sort_order INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1,
            kind TEXT NOT NULL DEFAULT 'goal'
        )
    ");
    if (!isset(table_columns($pdo, 'goals')['kind'])) {
        $pdo->exec("ALTER TABLE goals ADD COLUMN kind TEXT NOT NULL DEFAULT 'goal'");
    }

    seed_goal_rows($pdo, 'goals_seeded', 'goal', [
        [
            'ابتكار العلامات والمنتجات',
            'Brand and product innovation',
            'الاستثمار في خلق علامات تجارية تغطي أهم القطاعات، ونمتلك فيها حصة مؤثرة.',
            'Investing in new brands across key sectors and holding a strong share in each.',
            'assets/img/goal-innovation.svg',
        ],
        [
            'التوسع الجغرافي',
            'Geographic expansion',
            'التوسع من خلال الفروع المحورية في مناطق المملكة والخليج العربي.',
            'Expanding through key branches across the Kingdom and the Arabian Gulf.',
            'assets/img/goal-expansion.svg',
        ],
        [
            'بناء منظومة متكاملة',
            'An integrated ecosystem',
            'أنشطة تجارية مكمّلة وممكّنة لمنظومة أفق الحروف.',
            'Complementary businesses that support and enable the UFUQ ecosystem.',
            'assets/img/goal-ecosystem.svg',
        ],
    ]);

    seed_goal_rows($pdo, 'values_seeded', 'value', [
        ['إسعاد العميل', 'Customer happiness', '', '', 'assets/img/value-happiness.svg'],
        ['المرونة والسرعة', 'Agility and speed', '', '', 'assets/img/value-agility.svg'],
        ['الابتكار المستمر', 'Continuous innovation', '', '', 'assets/img/value-innovation.svg'],
        ['التميز والإتقان', 'Excellence and mastery', '', '', 'assets/img/value-excellence.svg'],
        ['الفعالية والإنتاجية', 'Effectiveness and productivity', '', '', 'assets/img/value-productivity.svg'],
    ]);
}

/** Seeds only once, so deleted entries do not come back. */
function seed_goal_rows(PDO $pdo, string $flag, string $kind, array $rows): void
{
    if (setting_value($pdo, $flag) === '1') {
        return;
    }
    $stmt = $pdo->prepare('INSERT INTO goals (title_ar, title_en, description_ar, description_en, icon, sort_order, kind) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($rows as $index => $row) {
        $stmt->execute([...$row, $index + 1, $kind]);
    }
    upsert_setting($pdo, $flag, '1');
}
