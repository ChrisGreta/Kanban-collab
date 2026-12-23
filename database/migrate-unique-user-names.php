<?php
declare(strict_types=1);

if (($runFromMaintenance ?? false) !== true) {
    require __DIR__ . '/migration-bootstrap.php';
}
$users = \App\Core\Database::table('users');
if (!preg_match('/^[A-Za-z0-9_]+$/', $users)) {
    throw new RuntimeException('Préfixe de table invalide.');
}

$index = \App\Core\Database::fetchAll(
    'SELECT COLUMN_NAME, NON_UNIQUE, SUB_PART FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND INDEX_NAME = :index_name
     ORDER BY SEQ_IN_INDEX',
    ['table' => $users, 'index_name' => 'uq_users_name']
);
if ($index !== []) {
    if (count($index) !== 1 || $index[0]['COLUMN_NAME'] !== 'name'
        || (int) $index[0]['NON_UNIQUE'] !== 0 || $index[0]['SUB_PART'] !== null) {
        throw new RuntimeException('L’index uq_users_name existe mais ne garantit pas l’unicité des noms.');
    }
    echo "Les noms de comptes sont déjà uniques.\n";
    return;
}

$duplicates = \App\Core\Database::fetchColumn(
    'SELECT COUNT(*) FROM (SELECT name FROM `' . $users . '` GROUP BY name HAVING COUNT(*) > 1) AS duplicates'
);
if ((int) $duplicates > 0) {
    throw new RuntimeException('Des noms de comptes sont identiques. Renommez les comptes concernés avant de relancer la migration.');
}

\App\Core\Database::pdo()->exec("ALTER TABLE `$users` ADD UNIQUE KEY `uq_users_name` (`name`)");
echo "Unicité des noms de comptes activée.\n";
