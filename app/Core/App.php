<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\Card;
use App\Models\User;

/** Amorçage applicatif : fuseau, variables de vue partagées, filtre d'accès. */
final class App
{
    private static bool $booted = false;
    private static ?bool $installed = null;

    public static function boot(array $config): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        date_default_timezone_set((string) ($config['app']['timezone'] ?? 'Europe/Paris'));
        @setlocale(LC_TIME, (string) ($config['app']['locale'] ?? 'fr_FR') . '.UTF-8');

        $currentUser = User::current();

        View::share('appName', (string) ($config['app']['name'] ?? 'Kanban Collaboratif'));
        View::share('baseUrl', url('/'));
        View::share('csrfToken', Session::csrfToken());
        View::share('currentUser', $currentUser);
        View::share('isAdmin', ($currentUser['role'] ?? '') === 'admin');
        View::share('isJunior', ($currentUser['role'] ?? '') === User::ROLE_JUNIOR);
        View::share('flashes', Session::takeFlashes());
        View::share('features', $config['features'] ?? []);
        View::share('dueSoonDays', Card::SOON_DAYS);
        View::share('appVersion', \App\Support\Deployment::version());
        View::share('deploymentToken', \App\Support\Deployment::token());
    }

    /** L'application est installée si la table users existe et contient un compte. */
    public static function isInstalled(): bool
    {
        if (self::$installed !== null) {
            return self::$installed;
        }
        try {
            $table = Database::table('users');
            $stmt = Database::pdo()->query("SHOW TABLES LIKE " . Database::pdo()->quote($table));
            if ($stmt === false || $stmt->fetchColumn() === false) {
                return self::$installed = false;
            }
            return self::$installed = (int) Database::fetchColumn("SELECT COUNT(*) FROM `$table`") > 0;
        } catch (\Throwable) {
            return self::$installed = false;
        }
    }

    public static function resetInstalled(): void
    {
        self::$installed = null;
    }

    /** Exige une session ouverte (pages web), avec redirection sinon. */
    public static function requireUser(): array
    {
        $user = User::current();
        if ($user === null) {
            $target = (string) ($_SERVER['REQUEST_URI'] ?? '/');
            // url() ajoute déjà le préfixe de base_url : on le retire pour éviter /kanban/kanban/...
            $basePath = rtrim((string) (parse_url((string) Config::get('app.base_url', ''), PHP_URL_PATH) ?: ''), '/');
            if ($basePath !== '' && str_starts_with($target, $basePath)) {
                $target = substr($target, strlen($basePath)) ?: '/';
            }
            Response::redirect('/login?redirect=' . urlencode($target));
        }
        return $user;
    }

    /** Exige un administrateur (pages web). */
    public static function requireAdmin(): array
    {
        $user = self::requireUser();
        if ($user['role'] !== 'admin') {
            throw HttpException::forbidden('Cette page est réservée aux administrateurs.');
        }
        return $user;
    }

    /** Vérifie le jeton CSRF et lève une 419 en cas d'échec. */
    public static function verifyCsrf(): void
    {
        if (!Session::verifyCsrf(Request::csrfToken())) {
            throw new HttpException(419, 'Jeton CSRF invalide ou expiré. Rechargez la page.');
        }
    }
}
