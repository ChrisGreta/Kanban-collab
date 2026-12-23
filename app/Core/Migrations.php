<?php
declare(strict_types=1);

namespace App\Core;

final class Migrations
{
    private const ALL = [
        '001-card-emoji' => ['Émoticônes des cartes', 'migrate-card-emoji.php'],
        '002-junior-role' => ['Rôle contributeur junior', 'migrate-junior-role.php'],
        '003-member-view-links' => ['Liens membres et commentaires', 'migrate-member-view-links.php'],
        '004-card-members' => ['Affectations multiples', 'migrate-card-members.php'],
        '005-unique-user-names' => ['Unicité des noms de comptes', 'migrate-unique-user-names.php'],
        '006-optional-user-email' => ['Emails facultatifs', 'migrate-optional-user-email.php'],
        '007-card-priority' => ['Priorité des cartes', 'migrate-card-priority.php'],
        '008-member-notifications' => ['Notifications des membres', 'migrate-member-notifications.php'],
        '009-member-authors' => ['Auteurs membres des commentaires et pièces jointes', 'migrate-member-authors.php'],
        '010-contributor-card-members' => ['Affectation des contributeurs aux cartes', 'migrate-contributor-card-members.php'],
        '011-member-avatars' => ['Avatars des membres et utilisateurs', 'migrate-member-avatars.php'],
        '012-card-revisions' => ['Protection des modifications simultanées', 'migrate-card-revisions.php'],
    ];

    private static function table(): string
    {
        $table = Database::table('schema_migrations');
        if (!preg_match('/^[A-Za-z0-9_]+$/D', $table)) {
            throw new \RuntimeException('Préfixe de table invalide.');
        }
        return $table;
    }

    public static function status(): array
    {
        $table = self::table();
        $exists = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table',
            ['table' => $table]
        ) > 0;
        $applied = [];
        if ($exists) {
            foreach (Database::fetchAll('SELECT version, applied_at FROM `' . $table . '` ORDER BY version') as $row) {
                $applied[$row['version']] = $row['applied_at'];
            }
        }
        $unknown = array_diff(array_keys($applied), array_keys(self::ALL));
        $migrations = [];
        foreach (self::ALL as $version => [$title, $script]) {
            $migrations[] = [
                'version' => $version,
                'title' => $title,
                'applied_at' => $applied[$version] ?? null,
            ];
        }
        return ['migrations' => $migrations, 'unknown' => array_values($unknown), 'has_history' => $exists];
    }

    public static function runPending(): int
    {
        $lockName = 'kanban-migrate-' . substr(hash('sha256', (string) Config::get('db.database', '') . ':' . self::table()), 0, 40);
        $locked = (int) Database::fetchColumn('SELECT GET_LOCK(:name, 0)', ['name' => $lockName]);
        if ($locked !== 1) {
            throw new \RuntimeException('Une migration est déjà en cours ou le verrou est indisponible.');
        }

        try {
            $table = self::table();
            Database::pdo()->exec(
                "CREATE TABLE IF NOT EXISTS `$table` (
                    `version` VARCHAR(64) NOT NULL,
                    `applied_at` DATETIME NOT NULL,
                    PRIMARY KEY (`version`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
            $status = self::status();
            if ($status['unknown'] !== []) {
                throw new \RuntimeException('La base contient des migrations inconnues de cette version. Mettez à jour les fichiers avant de continuer.');
            }
            $count = 0;
            foreach ($status['migrations'] as $entry) {
                if ($entry['applied_at'] !== null) {
                    continue;
                }
                $version = $entry['version'];
                $script = self::ALL[$version][1];
                $file = dirname(__DIR__, 2) . '/database/' . $script;
                if (!is_file($file)) {
                    throw new \RuntimeException('Fichier de migration introuvable : ' . $script);
                }
                try {
                    self::executeScript($file);
                } catch (\Throwable $exception) {
                    throw new \RuntimeException('Migration ' . $version . ' : ' . $exception->getMessage(), 0, $exception);
                }
                Database::insert($table, ['version' => $version, 'applied_at' => now()]);
                $count++;
            }
            return $count;
        } finally {
            Database::fetchColumn('SELECT RELEASE_LOCK(:name)', ['name' => $lockName]);
        }
    }

    private static function executeScript(string $file): void
    {
        $runFromMaintenance = true;
        ob_start();
        try {
            require $file;
        } finally {
            ob_end_clean();
        }
    }
}
