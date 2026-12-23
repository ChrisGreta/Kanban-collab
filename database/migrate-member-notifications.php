<?php
declare(strict_types=1);

if (($runFromMaintenance ?? false) !== true) {
    require __DIR__ . '/migration-bootstrap.php';
}
$table = \App\Core\Database::table('member_notifications');
$members = \App\Core\Database::table('team_members');
$cards = \App\Core\Database::table('cards');
foreach ([$table, $members, $cards] as $name) {
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
        throw new RuntimeException('Préfixe de table invalide.');
    }
}
\App\Core\Database::pdo()->exec(
    "CREATE TABLE IF NOT EXISTS `$table` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `member_id` INT UNSIGNED NOT NULL,
        `card_id` INT UNSIGNED NOT NULL,
        `type` VARCHAR(40) NOT NULL,
        `body` VARCHAR(255) NOT NULL,
        `is_read` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_member_notifications_member` (`member_id`, `is_read`, `id`),
        KEY `idx_member_notifications_card` (`card_id`),
        FOREIGN KEY (`member_id`) REFERENCES `$members` (`id`) ON DELETE CASCADE,
        FOREIGN KEY (`card_id`) REFERENCES `$cards` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
echo "Table des notifications membres disponible.\n";
