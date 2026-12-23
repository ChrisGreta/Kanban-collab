<?php
declare(strict_types=1);

namespace App\Core;

use App\Controllers\Web\AdminController;
use App\Controllers\Web\AuthController;
use App\Controllers\Web\BoardController;
use App\Controllers\Web\DashboardController;
use App\Controllers\Web\InstallController;
use App\Controllers\Web\ReadOnlyBoardController;
use App\Controllers\Web\SettingsController;
use App\Models\User;

/** Routeur des pages HTML. */
final class WebRouter
{
    public static function dispatch(string $path, array $config): void
    {
        App::boot($config);

        $segments = $path === '/' ? [] : explode('/', trim($path, '/'));

        // PremiÃ¨re installation : tout mÃ¨ne Ã  /install tant qu'aucun compte n'existe.
        $isInstallRoute = ($segments[0] ?? '') === 'install';
        if (!App::isInstalled() && !$isInstallRoute) {
            Response::redirect('/install');
        }
        if (App::isInstalled() && $isInstallRoute) {
            Response::redirect('/');
        }

        // Toute soumission de formulaire porte un jeton CSRF.
        if (Request::isWrite()) {
            if (!Session::verifyCsrf(Request::csrfToken())) {
                Session::flash('error', 'Votre session a expirÃ©, merci de rÃ©essayer.');
                Response::redirect($_SERVER['REQUEST_URI'] ?? '/');
            }
        }

        $first = $segments[0] ?? '';
        $params = [];

        // Le contributeur junior n'a accès qu'à son tableau et à son compte.
        if (in_array($first, ['calendar', 'search'], true)
            && (User::current()['role'] ?? '') === User::ROLE_JUNIOR) {
            throw HttpException::forbidden('Cette page n\'est pas disponible pour un contributeur junior.');
        }
        switch ($first) {
            case '':
            case 'dashboard':
                $controller = DashboardController::class;
                $action = 'index';
                break;
            case 'calendar':
                $controller = DashboardController::class;
                $action = 'calendar';
                break;
            case 'search':
                $controller = DashboardController::class;
                $action = 'search';
                break;
            case 'login':
                $controller = AuthController::class;
                $action = 'login';
                break;
            case 'logout':
                $controller = AuthController::class;
                $action = 'logout';
                break;
            case 'register':
                $controller = AuthController::class;
                $action = 'register';
                break;
            case 'password':
                $controller = AuthController::class;
                $action = 'password';
                break;
            case 'settings':
                $controller = SettingsController::class;
                $action = $segments[1] ?? 'index';
                break;
            case 'admin':
                $controller = AdminController::class;
                $action = $segments[1] ?? 'index';
                $params = array_slice($segments, 2);
                break;
            case 'boards':
                $controller = BoardController::class;
                if (isset($segments[1]) && $segments[1] !== '') {
                    $action = 'show';
                    $params = [$segments[1]];
                } else {
                    $action = 'index';
                }
                break;
            case 'view':
                if (count($segments) > 3) {
                    throw HttpException::notFound('Page introuvable.');
                }
                $controller = ReadOnlyBoardController::class;
                $action = 'show';
                $params = [$segments[1] ?? '', $segments[2] ?? ''];
                break;
            case 'install':
                $controller = InstallController::class;
                $action = 'index';
                break;
            default:
                throw HttpException::notFound('Page introuvable.');
        }

        $instance = new $controller();
        $instance->$action(...array_values($params));
    }
}
