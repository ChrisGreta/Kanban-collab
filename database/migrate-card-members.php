<?php
declare(strict_types=1);

if (($runFromMaintenance ?? false) !== true) {
    require __DIR__ . '/migration-bootstrap.php';
}
$cards = \App\Core\Database::table('cards');
$members = \App\Core\Database::table('team_members');
$assignments = \App\Core\Database::table('card_members');
foreach ([$cards, $members, $assignments] as $table) {
    if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
        throw new RuntimeException('Préfixe de table invalide.');
    }
}

\App\Core\Database::pdo()->exec(
    "CREATE TABLE IF NOT EXISTS `$assignments` (
        `card_id` INT UNSIGNED NOT NULL,
        `member_id` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`card_id`, `member_id`),
        KEY `idx_card_members_member` (`member_id`),
        FOREIGN KEY (`card_id`) REFERENCES `$cards` (`id`) ON DELETE CASCADE,
        FOREIGN KEY (`member_id`) REFERENCES `$members` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
\App\Core\Database::pdo()->exec(
    "INSERT IGNORE INTO `$assignments` (`card_id`, `member_id`)
     SELECT `id`, `assigned_member_id` FROM `$cards` WHERE `assigned_member_id` IS NOT NULL"
);
echo "Migration des affectations multiples terminée.\n";
