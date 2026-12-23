<?php
declare(strict_types=1);

if (($runFromMaintenance ?? false) !== true) {
    require __DIR__ . '/migration-bootstrap.php';
}
$users = \App\Core\Database::table('users');
if (!preg_match('/^[A-Za-z0-9_]+$/', $users)) {
    throw new RuntimeException('Préfixe de table invalide.');
}

$column = \App\Core\Database::fetch(
    'SELECT IS_NULLABLE, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, CHARACTER_SET_NAME, COLLATION_NAME
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
    ['table' => $users, 'column' => 'email']
);
if ($column === null || $column['DATA_TYPE'] !== 'varchar' || (int) $column['CHARACTER_MAXIMUM_LENGTH'] !== 190
    || !preg_match('/^[A-Za-z0-9_]+$/', (string) $column['CHARACTER_SET_NAME'])
    || !preg_match('/^[A-Za-z0-9_]+$/', (string) $column['COLLATION_NAME'])) {
    throw new RuntimeException('La colonne email est introuvable ou possède une définition inattendue.');
}
if ($column['IS_NULLABLE'] === 'YES') {
    echo "Les adresses email sont déjà facultatives en base.\n";
    return;
}

$charset = $column['CHARACTER_SET_NAME'];
$collation = $column['COLLATION_NAME'];
\App\Core\Database::pdo()->exec(
    "ALTER TABLE `$users` MODIFY `email` VARCHAR(190) CHARACTER SET $charset COLLATE $collation DEFAULT NULL"
);
echo "Les adresses email sont facultatives en base.\n";
