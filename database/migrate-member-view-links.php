<?php
declare(strict_types=1);

if (($runFromMaintenance ?? false) !== true) {
    require __DIR__ . '/migration-bootstrap.php';
}
$links = \App\Core\Database::table('member_view_links');
$members = \App\Core\Database::table('team_members');
if (!preg_match('/^[A-Za-z0-9_]+$/', $links) || !preg_match('/^[A-Za-z0-9_]+$/', $members)) {
    throw new RuntimeException('Préfixe de table invalide.');
}

\App\Core\Database::pdo()->exec(
    "CREATE TABLE IF NOT EXISTS `$links` (
        `member_id` INT UNSIGNED NOT NULL,
        `token_hash` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        `token_cipher` VARCHAR(160) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`member_id`),
        UNIQUE KEY `uq_member_view_token` (`token_hash`),
        FOREIGN KEY (`member_id`) REFERENCES `$members` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
$linkColumn = \App\Core\Database::fetch(
    'SELECT COLUMN_NAME FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
    ['table' => $links, 'column' => 'token_cipher']
);
if ($linkColumn === null) {
    \App\Core\Database::pdo()->exec("ALTER TABLE `$links` ADD COLUMN `token_cipher` VARCHAR(160) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL AFTER `token_hash`");
}
$comments = \App\Core\Database::table('comments');
if (!preg_match('/^[A-Za-z0-9_]+$/', $comments)) {
    throw new RuntimeException('Préfixe de table invalide.');
}
$column = \App\Core\Database::fetch(
    'SELECT COLUMN_NAME FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
    ['table' => $comments, 'column' => 'member_author_name']
);
if ($column === null) {
    \App\Core\Database::pdo()->exec("ALTER TABLE `$comments` ADD COLUMN `member_author_name` VARCHAR(120) DEFAULT NULL AFTER `user_id`");
}
echo "Migration des liens de lecture terminée.\n";
