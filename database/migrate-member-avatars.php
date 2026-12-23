<?php
declare(strict_types=1);

if (($runFromMaintenance ?? false) !== true) {
    require __DIR__ . '/migration-bootstrap.php';
}

foreach (['users' => 'avatar_color', 'team_members' => 'color'] as $name => $after) {
    $table = \App\Core\Database::table($name);
    if (!preg_match('/^[A-Za-z0-9_]+$/D', $table)) {
        throw new RuntimeException('Préfixe de table invalide.');
    }
    $column = \App\Core\Database::fetch(
        'SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
        ['table' => $table, 'column' => 'avatar_path']
    );
    if ($column === null) {
        \App\Core\Database::pdo()->exec("ALTER TABLE `$table` ADD COLUMN `avatar_path` VARCHAR(80) DEFAULT NULL AFTER `$after`");
    }
}

echo "Avatars activés pour les membres et utilisateurs.\n";
