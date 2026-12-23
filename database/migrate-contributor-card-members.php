<?php
declare(strict_types=1);

if (($runFromMaintenance ?? false) !== true) {
    require __DIR__ . '/migration-bootstrap.php';
}

$members = \App\Core\Database::table('team_members');
$users = \App\Core\Database::table('users');
foreach ([$members, $users] as $table) {
    if (!preg_match('/^[A-Za-z0-9_]+$/D', $table)) {
        throw new RuntimeException('Préfixe de table invalide.');
    }
}

$column = \App\Core\Database::fetch(
    'SELECT COLUMN_NAME FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column',
    ['table' => $members, 'column' => 'user_id']
);
if ($column === null) {
    \App\Core\Database::pdo()->exec("ALTER TABLE `$members` ADD COLUMN `user_id` INT UNSIGNED DEFAULT NULL AFTER `board_id`");
}

$index = \App\Core\Database::fetch(
    'SELECT INDEX_NAME FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND INDEX_NAME = :index',
    ['table' => $members, 'index' => 'uq_team_members_user_board']
);
if ($index === null) {
    \App\Core\Database::pdo()->exec("ALTER TABLE `$members` ADD UNIQUE KEY `uq_team_members_user_board` (`board_id`, `user_id`)");
}

$constraint = \App\Core\Database::fetch(
    'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = :table AND CONSTRAINT_NAME = :constraint',
    ['table' => $members, 'constraint' => 'fk_team_members_account']
);
if ($constraint === null) {
    \App\Core\Database::pdo()->exec(
        "ALTER TABLE `$members` ADD CONSTRAINT `fk_team_members_account`
         FOREIGN KEY (`user_id`) REFERENCES `$users` (`id`) ON DELETE CASCADE"
    );
}

$contributors = \App\Core\Database::fetchAll(
    'SELECT bm.board_id, bm.user_id
     FROM `' . \App\Models\BoardMember::tableName() . '` bm
     INNER JOIN `' . \App\Models\User::tableName() . '` u ON u.id = bm.user_id
     WHERE u.role = :role',
    ['role' => \App\Models\User::ROLE_CONTRIBUTOR]
);
foreach ($contributors as $contributor) {
    \App\Models\Member::syncContributor((int) $contributor['board_id'], (int) $contributor['user_id']);
}

echo "Contributeurs disponibles pour l’affectation des cartes.\n";
