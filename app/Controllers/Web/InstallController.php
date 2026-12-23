<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\App;
use App\Core\Config;
use App\Core\Database;
use App\Core\ErrorHandler;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\User;
use App\Support\Validator;

/**
 * Installation guidée.
 *
 * Accessible uniquement tant qu'aucun compte n'existe : dès que la base
 * contient un utilisateur, la route redirige vers l'accueil.
 *
 *   1. vérification de l'environnement (PHP, extensions, dossiers)
 *   2. connexion MySQL et création des tables (database/schema.sql)
 *   3. création du compte administrateur
 */
final class InstallController extends BaseController
{
    public function index(): never
    {
        if (App::isInstalled()) {
            Response::redirect('/');
        }

        $step = max(1, min(3, (int) Request::query('step', '1')));
        $checked = self::checkEnvironment();

        // Aucune étape ne peut être franchie sans environnement valide.
        if (!$checked['ok'] && $step > 1) {
            $step = 1;
        }

        if (Request::isWrite()) {
            $this->verifyCsrf();
            $action = Request::str('action');

            if ($action === 'database') {
                $this->installDatabase($checked);
            }
            if ($action === 'admin') {
                if (!$checked['ok']) {
                    $this->flash('error', 'Corrigez les points signalés à l’étape 1 avant de créer le compte.');
                    $this->redirect('/install?step=1');
                }
                $this->createAdmin();
            }
        }

        $this->renderInstall($step, $checked);
    }

    // -----------------------------------------------------------------
    // Étape 1 : environnement
    // -----------------------------------------------------------------
    /** @return array{ok:bool, rows:array<int, array{label:string, value:string, ok:bool}>, errors:array<int,string>} */
    public static function checkEnvironment(): array
    {
        $rows = [];
        $errors = [];

        $rows[] = [
            'label' => 'Version de PHP',
            'value' => PHP_VERSION . ' (8.2 minimum)',
            'ok'    => PHP_VERSION_ID >= 80200,
        ];
        $extensions = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'dom', 'libxml', 'openssl', 'iconv'];
        foreach ($extensions as $extension) {
            $rows[] = [
                'label' => 'Extension ' . $extension,
                'value' => extension_loaded($extension) ? 'activée' : 'absente',
                'ok'    => extension_loaded($extension),
            ];
        }

        foreach (['app', 'config', 'storage', 'storage/logs', 'storage/uploads', 'storage/backups'] as $directory) {
            $path = BASE_PATH . '/' . $directory;
            $exists = is_dir($path);
            $writable = $exists && is_writable($path);
            $rows[] = [
                'label' => 'Dossier ' . $directory . '/',
                'value' => !$exists ? 'absent' : ($writable ? 'accessible en écriture' : 'lecture seule'),
                'ok'    => $exists && $writable,
            ];
        }

        $configFile = CONFIG_PATH . '/config.php';
        $rows[] = [
            'label' => 'Fichier config/config.php',
            'value' => is_file($configFile)
                ? 'présent'
                : 'à créer depuis config.example.php',
            'ok'    => is_file($configFile),
        ];
        if (!is_file($configFile)) {
            $errors[] = 'Copiez config/config.example.php vers config/config.php, puis renseignez vos identifiants MySQL o2switch.';
        }

        $prefixOk = (string) Config::get('db.prefix', '') === '';
        $rows[] = [
            'label' => 'Préfixe des tables',
            'value' => $prefixOk ? 'aucun' : 'non pris en charge par l’installateur',
            'ok' => $prefixOk,
        ];
        if (!$prefixOk) {
            $errors[] = 'Laissez db.prefix vide pour installer le schéma fourni.';
        }

        $appKey = (string) Config::get('security.app_key', '');
        $keyOk = strlen($appKey) >= 32 && !str_contains($appKey, 'CHANGEZ') && !str_contains($appKey, 'dev-only');
        $rows[] = [
            'label' => 'Clé applicative (app_key)',
            'value' => $keyOk ? 'personnalisée' : 'valeur par défaut à remplacer',
            'ok'    => $keyOk,
        ];
        if (!$keyOk) {
            $errors[] = 'Générez une clé : php -r "echo bin2hex(random_bytes(32));" puis renseignez security.app_key.';
        }

        $ok = true;
        foreach ($rows as $row) {
            if (!$row['ok']) {
                $ok = false;
            }
        }

        return ['ok' => $ok, 'rows' => $rows, 'errors' => $errors];
    }

    // -----------------------------------------------------------------
    // Étape 2 : base de données
    // -----------------------------------------------------------------
    private function installDatabase(array $checked): never
    {
        if (!$checked['ok']) {
            $this->flash('error', 'Corrigez les points signalés à l\'étape 1 avant de créer la base.');
            $this->redirect('/install?step=1');
        }

        try {
            Database::pdo();
        } catch (\Throwable $e) {
            $this->flash('error', 'Connexion MySQL impossible : ' . $e->getMessage());
            $this->redirect('/install?step=2');
        }

        $schema = BASE_PATH . '/database/schema.sql';
        try {
            $count = Database::runSqlFile($schema);
            App::resetInstalled();
            Session::flash('success', "Schéma créé : $count instructions exécutées.");
            Response::redirect('/install?step=3');
        } catch (\Throwable $e) {
            $this->flash('error', 'Création du schéma impossible : ' . $e->getMessage());
            $this->redirect('/install?step=2');
        }
    }

    // -----------------------------------------------------------------
    // Étape 3 : compte administrateur
    // -----------------------------------------------------------------
    private function createAdmin(): never
    {
        if (User::countAll() > 0) {
            Response::redirect('/');
        }

        $validator = Validator::make(Request::all())
            ->requireString('name', 'Le nom', 2, 120)
            ->email('email', 'L\'adresse email')
            ->password('password');

        if ($validator->fails()) {
            foreach ($validator->errors() as $message) {
                $this->flash('error', $message);
            }
            Response::redirect('/install?step=3');
        }
        if ($validator->value('email') === null) {
            $this->flash('error', 'L’adresse email est obligatoire.');
            Response::redirect('/install?step=3');
        }

        $withDemo = Request::bool('with_demo');
        try {
            $id = Database::transaction(static function () use ($validator, $withDemo): int {
                if ($withDemo) {
                    foreach (['folders', 'boards', 'board_members', 'columns', 'team_members',
                        'member_view_links', 'labels', 'cards', 'card_members', 'member_notifications', 'card_labels',
                        'checklist_items', 'comments', 'attachments', 'activities', 'notifications',
                        'invitation_codes', 'login_attempts'] as $table) {
                        if ((int) Database::fetchColumn('SELECT COUNT(*) FROM `' . Database::table($table) . '`') !== 0) {
                            throw HttpException::unprocessable('Les données de démonstration nécessitent une base Kanban vide.');
                        }
                    }
                }
                $id = User::createUser(
                    (string) $validator->value('name'),
                    (string) $validator->value('email'),
                    (string) $validator->value('password'),
                    User::ROLE_ADMIN
                );
                if ($withDemo) {
                    Database::runSqlFile(BASE_PATH . '/database/demo-data.sql');
                }
                return $id;
            });
        } catch (HttpException $e) {
            $this->flash('error', $e->getMessage());
            Response::redirect('/install?step=3');
        } catch (\Throwable $e) {
            ErrorHandler::log($e);
            $this->flash('error', 'Installation impossible. Aucune donnée n’a été ajoutée ; consultez le journal du serveur.');
            Response::redirect('/install?step=3');
        }

        Session::regenerate();
        Session::set('user_id', $id);
        Session::rotateCsrf();
        User::resetCurrent();
        App::resetInstalled();

        Session::flash('success', 'Compte administrateur créé.');
        if ($withDemo) {
            Session::flash('success', 'Données de démonstration installées.');
        }
        Response::redirect('/');
    }

    // -----------------------------------------------------------------
    // Rendu
    // -----------------------------------------------------------------
    private function renderInstall(int $step, array $checked): never
    {
        Response::view('install/index', [
            'pageTitle' => 'Installation',
            'layout'    => null,
            'step'      => $step,
            'checked'   => $checked,
            'baseUrl'   => url('/'),
        ]);
    }
}
