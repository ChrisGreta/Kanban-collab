<?php
declare(strict_types=1);

if (($runFromMaintenance ?? false) !== true) {
    require __DIR__ . '/migration-bootstrap.php';
}
$cards = \App\Core\Database::table('cards');
if (!preg_match('/^[A-Za-z0-9_]+$/', $cards)) {
    throw new RuntimeException('Préfixe de table invalide.');
}

$column = \App\Core\Database::fetch(
    'SELECT COLUMN_NAME FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
    ['table' => $cards, 'column' => 'priority']
);
if ($column === null) {
    \App\Core\Database::pdo()->exec(
        "ALTER TABLE `$cards` ADD COLUMN `priority` ENUM('low','medium','high') DEFAULT NULL AFTER `due_date`"
    );
}
echo "Colonne priorité disponible pour les cartes.\n";
