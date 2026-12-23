<?php
declare(strict_types=1);

if (($runFromMaintenance ?? false) !== true) {
    require __DIR__ . '/migration-bootstrap.php';
}

$members = \App\Core\Database::table('team_members');
foreach (['comments', 'attachments'] as $name) {
    $table = \App\Core\Database::table($name);
    if (!preg_match('/^[A-Za-z0-9_]+$/D', $table) || !preg_match('/^[A-Za-z0-9_]+$/D', $members)) {
        throw new RuntimeException('Préfixe de table invalide.');
    }
    $column = \App\Core\Database::fetch(
        'SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
        ['table' => $table, 'column' => 'member_author_id']
    );
    if ($column === null) {
        \App\Core\Database::pdo()->exec("ALTER TABLE `$table` ADD COLUMN `member_author_id` INT UNSIGNED DEFAULT NULL");
    }
    $foreignKey = \App\Core\Database::fetch(
        'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column
           AND REFERENCED_TABLE_NAME = :referenced',
        ['table' => $table, 'column' => 'member_author_id', 'referenced' => $members]
    );
    if ($foreignKey === null) {
        \App\Core\Database::pdo()->exec(
            "ALTER TABLE `$table` ADD FOREIGN KEY (`member_author_id`) REFERENCES `$members` (`id`) ON DELETE SET NULL"
        );
    }
}
echo "Auteurs membres disponibles pour les commentaires et pièces jointes.\n";
