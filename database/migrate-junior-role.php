<?php
declare(strict_types=1);

if (($runFromMaintenance ?? false) !== true) {
    require __DIR__ . '/migration-bootstrap.php';
}
$users = \App\Core\Database::table('users');
if (!preg_match('/^[A-Za-z0-9_]+$/', $users)) {
    throw new RuntimeException('Préfixe de table invalide.');
}

\App\Core\Database::pdo()->exec(
    "ALTER TABLE `$users` MODIFY `role` ENUM('admin','contributor','junior') NOT NULL DEFAULT 'contributor'"
);
echo "Rôle « contributeur junior » ajouté.\n";
