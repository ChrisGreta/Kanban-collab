<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\App;
use App\Core\Config;
use App\Core\Database;
use App\Core\Migrations;
use App\Core\Request;
use App\Models\Board;
use App\Models\Folder;
use App\Models\User;
use App\Support\Deployment;

/** Administration : dossiers, tableaux, utilisateurs, maintenance. */
final class AdminController extends BaseController
{
    public function index(): never
    {
        $user = App::requireAdmin();
        $this->listFolders($user);
    }

    public function boards(): never
    {
        $user = App::requireAdmin();
        $this->listBoards($user);
    }

    public function users(): never
    {
        $user = App::requireAdmin();
        $this->listUsers($user);
    }

    public function deploy(string $sub = '', string $file = ''): never
    {
        App::requireAdmin();

        if ($sub === 'refresh') {
            if (Request::method() !== 'POST') {
                throw new \App\Core\HttpException(405, 'Méthode non autorisée.');
            }
            $this->verifyCsrf();
            try {
                Deployment::bump();
                $this->flash('success', 'Cache de déploiement renouvelé. Les nouvelles ressources seront téléchargées à la prochaine visite.');
            } catch (\Throwable $exception) {
                \App\Core\ErrorHandler::log($exception);
                $this->flash('error', 'Impossible de forcer la mise à jour : ' . $exception->getMessage());
            }
            $this->redirect('/admin/deploy');
        }
        if ($sub === 'pull') {
            if (Request::method() !== 'POST') {
                throw new \App\Core\HttpException(405, 'Méthode non autorisée.');
            }
            $this->verifyCsrf();
            $result = Deployment::pull();
            if ($result['success']) {
                try {
                    Deployment::bump();
                } catch (\Throwable $exception) {
                    \App\Core\ErrorHandler::log($exception);
                    $result['success'] = false;
                    $result['output'] .= "\nLe code est à jour, mais le cache n’a pas pu être invalidé : "
                        . $exception->getMessage();
                }
            }
            \App\Core\Session::set('deploy_pull_result', $result);
            $this->flash(
                $result['success'] ? 'success' : 'error',
                $result['success'] ? 'Git pull terminé avec succès.' : 'Git pull impossible. Consultez le résultat ci-dessous.'
            );
            $this->redirect('/admin/deploy');
        }
        if ($sub === 'download') {
            if (!preg_match('/^kanban-(?:15m-[0-9-]+|day-[0-9-]+|week-[0-9W-]+|month-[0-9-]+|[0-9-]+|auto-[0-9-]+)\.sql(?:\.gz)?$/D', $file)) {
                throw new \App\Core\HttpException(404, 'Sauvegarde introuvable.');
            }
            $backup = STORAGE_PATH . '/backups/' . $file;
            if (!is_file($backup) || !is_readable($backup)) {
                throw new \App\Core\HttpException(404, 'Sauvegarde introuvable.');
            }
            $content = (string) file_get_contents($backup);
            \App\Core\Response::download($content, $file, str_ends_with($file, '.gz') ? 'application/gzip' : 'application/sql');
        }

        $readmeFile = BASE_PATH . '/README.md';
        $deployLogFile = BASE_PATH . '/kanban-deploy.log';
        $pullResult = \App\Core\Session::get('deploy_pull_result');
        \App\Core\Session::forget('deploy_pull_result');
        $this->render('admin/deploy', [
            'pageTitle' => 'Déploiement',
            'activeNav' => 'admin',
            'tab' => 'deploy',
            'readme' => is_file($readmeFile) ? (string) file_get_contents($readmeFile) : '',
            'deployLog' => self::readLogTail($deployLogFile),
            'deployLogUpdatedAt' => is_file($deployLogFile) ? date('Y-m-d H:i:s', (int) filemtime($deployLogFile)) : null,
            'backups' => self::listBackups(),
            'pullResult' => is_array($pullResult) ? $pullResult : null,
        ]);
    }

    private static function listBackups(): array
    {
        $files = glob(STORAGE_PATH . '/backups/kanban-*.sql*') ?: [];
        rsort($files);
        return array_slice(array_map(static fn(string $file): array => [
            'name' => basename($file),
            'size' => (int) filesize($file),
            'modified' => date('Y-m-d H:i:s', (int) filemtime($file)),
            'tier' => str_starts_with(basename($file), 'kanban-15m-') ? '15 minutes'
                : (str_starts_with(basename($file), 'kanban-day-') ? 'Jour'
                    : (str_starts_with(basename($file), 'kanban-week-') ? 'Semaine'
                        : (str_starts_with(basename($file), 'kanban-month-') ? 'Mois' : 'Ancienne'))),
        ], $files), 0, 200);
    }

    private static function readLogTail(string $file, int $maxBytes = 500 * 1024): string
    {
        if (!is_file($file) || !is_readable($file)) {
            return '';
        }
        $size = filesize($file);
        if ($size === false) {
            return '';
        }
        $handle = fopen($file, 'rb');
        if ($handle === false) {
            return '';
        }
        try {
            if ($size > $maxBytes) {
                fseek($handle, -$maxBytes, SEEK_END);
                fgets($handle);
            }
            return (string) stream_get_contents($handle);
        } finally {
            fclose($handle);
        }
    }

    public function maintenance(string $sub = ''): never
    {
        $user = App::requireUser();
        if (!in_array($user['role'], [User::ROLE_ADMIN, User::ROLE_CONTRIBUTOR], true)) {
            throw new \App\Core\HttpException(403, 'Cette page est réservée aux contributeurs.');
        }

        if ($sub === 'backup') {
            $this->verifyBackupPermission();
            $this->backup();
        }
        if ($sub === 'restore') {
            $this->restore();
        }
        if ($sub === 'migrate') {
            App::requireAdmin();
            $this->migrate();
        }

        $this->render('admin/maintenance', [
            'pageTitle' => 'Maintenance',
            'activeNav' => 'admin',
            'tab'       => 'maintenance',
            'backupDir' => Config::get('app.upload_dir'),
            'migrationStatus' => Migrations::status(),
            'canMigrate' => $user['role'] === User::ROLE_ADMIN,
        ]);
    }

    private function verifyBackupPermission(): void
    {
        $user = App::requireUser();
        if (!in_array($user['role'], [User::ROLE_ADMIN, User::ROLE_CONTRIBUTOR], true)) {
            throw new \App\Core\HttpException(403, 'Action réservée aux contributeurs.');
        }
    }

    // -----------------------------------------------------------------
    // Onglet Dossiers
    // -----------------------------------------------------------------
    private function listFolders(array $user): never
    {
        $folders = Folder::listFor($user);
        foreach ($folders as &$folder) {
            $folder['board_count'] = Folder::boardsCount((int) $folder['id']);
        }
        unset($folder);

        $this->render('admin/folders', [
            'pageTitle'  => 'Administration',
            'activeNav'  => 'admin',
            'pageScripts'=> ['admin.js'],
            'tab'        => 'folders',
            'folders'    => $folders,
        ]);
    }

    // -----------------------------------------------------------------
    // Onglet Tableaux
    // -----------------------------------------------------------------
    private function listBoards(array $user): never
    {
        $boards = Board::listFor($user, true);

        $this->render('admin/boards', [
            'pageTitle' => 'Tableaux',
            'activeNav' => 'admin',
            'pageScripts' => ['admin.js'],
            'tab'       => 'boards',
            'boards'    => $boards,
        ]);
    }

    // -----------------------------------------------------------------
    // Onglet Utilisateurs
    // -----------------------------------------------------------------
    private function listUsers(array $user): never
    {
        // Tableau confié à chaque contributeur.
        $assignments = [];
        $rows = Database::fetchAll(
            'SELECT bm.board_id, bm.user_id, u.role
             FROM `' . \App\Models\BoardMember::tableName() . '` bm
             INNER JOIN `' . User::tableName() . '` u ON u.id = bm.user_id
             WHERE u.role IN (:contributor, :junior)',
            ['contributor' => User::ROLE_CONTRIBUTOR, 'junior' => User::ROLE_JUNIOR]
        );
        foreach ($rows as $row) {
            $assignments[(int) $row['user_id']] = (int) $row['board_id'];
        }

        $this->render('admin/users', [
            'pageTitle' => 'Utilisateurs',
            'activeNav' => 'admin',
            'pageScripts' => ['admin.js'],
            'tab'       => 'users',
            'users'     => User::listAll(),
            'boards'    => Board::listFor($user, false),
            'assignments' => $assignments,
        ]);
    }

    // -----------------------------------------------------------------
    // Maintenance : sauvegarde et restauration SQL
    // -----------------------------------------------------------------

    private function migrate(): never
    {
        if (Request::method() !== 'POST') {
            throw new \App\Core\HttpException(405, 'Méthode non autorisée.');
        }
        $this->verifyCsrf();
        if (!Request::bool('backup_confirmed')) {
            $this->flash('error', 'Confirmez avoir effectué une sauvegarde avant la migration.');
            $this->redirect('/admin/maintenance');
        }
        try {
            $count = Migrations::runPending();
            $this->flash('success', $count === 0 ? 'La base est déjà à jour.' : "$count migration(s) appliquée(s).");
        } catch (\Throwable $exception) {
            \App\Core\ErrorHandler::log($exception);
            $this->flash('error', 'Migration interrompue : ' . $exception->getMessage());
        }
        $this->redirect('/admin/maintenance');
    }

    /** Télécharge un dump complet (structure + données). */
    public function backup(): never
    {
        $this->verifyBackupPermission();

        $sql = self::dump();

        // Copie de sécurité dans storage/backups si le dossier est accessible.
        $dir = STORAGE_PATH . '/backups';
        if (is_dir($dir) || @mkdir($dir, 0775, true)) {
            @file_put_contents($dir . '/' . \App\Support\Str::exportName('sauvegarde', 'sql'), $sql);
        }

        \App\Core\Response::download($sql, \App\Support\Str::exportName('kanban-sauvegarde', 'sql'), 'application/sql');
    }

    /** Restaure une sauvegarde .sql déposée par l'administrateur. */
    public function restore(): never
    {
        $this->verifyBackupPermission();
        $this->verifyCsrf();
        if (Request::str('restore_confirmation') !== 'RESTAURER') {
            $this->flash('error', 'Saisissez exactement RESTAURER pour confirmer cette opération destructive.');
            $this->redirect('/admin/maintenance');
        }
        if (!Request::bool('restore_confirmed')) {
            $this->flash('error', 'Confirmez que les contributeurs sont prévenus et qu’une sauvegarde récente existe.');
            $this->redirect('/admin/maintenance');
        }

        $file = $_FILES['backup'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->flash('error', 'Aucun fichier de sauvegarde reçu.');
            $this->redirect('/admin/maintenance');
        }

        $maxSize = (int) Config::get('app.max_upload', 10 * 1024 * 1024);
        if ((int) $file['size'] > $maxSize * 20) {
            $this->flash('error', 'Fichier trop volumineux pour une restauration en ligne.');
            $this->redirect('/admin/maintenance');
        }

        $temporary = (string) $file['tmp_name'];
        if (!is_uploaded_file($temporary)) {
            $this->flash('error', 'Téléversement invalide.');
            $this->redirect('/admin/maintenance');
        }

        try {
            $restoreFile = $temporary;
            $decoded = null;
            if (str_ends_with(strtolower((string) ($file['name'] ?? '')), '.gz')) {
                $gzip = @file_get_contents($temporary);
                $decoded = $gzip === false ? false : @gzdecode($gzip);
                if ($decoded === false) {
                    throw new \RuntimeException('Archive de sauvegarde illisible.');
                }
                $restoreFile = tempnam(sys_get_temp_dir(), 'kanban-restore-');
                if ($restoreFile === false || file_put_contents($restoreFile, $decoded) === false) {
                    throw new \RuntimeException('Impossible de préparer la sauvegarde compressée.');
                }
            }
            try {
                $statements = Database::runSqlFile($restoreFile);
            } finally {
                if ($restoreFile !== $temporary && is_file($restoreFile)) {
                    @unlink($restoreFile);
                }
            }
            $this->flash('success', "Restauration terminée ($statements instructions exécutées).");
        } catch (\Throwable $e) {
            $this->flash('error', 'Échec de la restauration : ' . $e->getMessage());
        }

        $this->redirect('/admin/maintenance');
    }

    /** Génère le dump SQL complet, sans dépendre de mysqldump. */
    public static function dump(): string
    {
        $pdo = Database::pdo();
        $prefix = (string) Config::get('db.prefix', '');

        $tables = array_map(
            static fn(array $row): string => (string) reset($row),
            $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_NUM)
        );

        $out = "-- Sauvegarde Kanban — " . now() . "\n";
        $out .= "-- Base : " . Config::get('db.database', '') . "\n";
        $out .= "-- Généré par l'application (aucune dépendance externe)\n\n";
        $out .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

        foreach ($tables as $table) {
            $create = Database::fetch("SHOW CREATE TABLE `$table`");
            $ddl = $create['Create Table'] ?? ($create['Create View'] ?? '');
            $out .= "DROP TABLE IF EXISTS `$table`;\n" . $ddl . ";\n\n";

            $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(\PDO::FETCH_ASSOC);
            if ($rows === []) {
                continue;
            }
            $columns = array_keys($rows[0]);
            $columnList = '`' . implode('`, `', $columns) . '`';

            // Insertion par lots de 100 lignes pour rester lisible.
            foreach (array_chunk($rows, 100) as $chunk) {
                $values = [];
                foreach ($chunk as $row) {
                    $encoded = array_map(
                        static fn(mixed $value): string => $value === null
                            ? 'NULL'
                            : $pdo->quote((string) $value),
                        $row
                    );
                    $values[] = '(' . implode(', ', $encoded) . ')';
                }
                $out .= "INSERT INTO `$table` ($columnList) VALUES\n" . implode(",\n", $values) . ";\n";
            }
            $out .= "\n";
        }

        $out .= "SET FOREIGN_KEY_CHECKS = 1;\n";
        return $out;
    }
}
