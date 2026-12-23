<?php
declare(strict_types=1);

namespace App\Core;

use App\Controllers\Api\ActivityApiController;
use App\Controllers\Api\AttachmentApiController;
use App\Controllers\Api\AuthApiController;
use App\Controllers\Api\BoardApiController;
use App\Controllers\Api\CardApiController;
use App\Controllers\Api\ColumnApiController;
use App\Controllers\Api\CommentApiController;
use App\Controllers\Api\DashboardApiController;
use App\Controllers\Api\ExportApiController;
use App\Controllers\Api\LabelApiController;
use App\Controllers\Api\MemberApiController;
use App\Controllers\Api\SearchApiController;
use App\Models\User;

/**
 * Routeur de l'API REST JSON.
 *
 * Convention : /api/<ressource>/<id>/<sous-ressource>â€¦
 * RÃ©ponse : { success: true, data: â€¦ } ou { success: false, error: {â€¦} }
 */
final class ApiRouter
{
    /** Seules routes accessibles à un contributeur junior (liste blanche). */
    private const JUNIOR_ROUTES = [
        'GET /auth/me',
        'POST /auth/logout',
        'GET /boards/{id}',
        'GET /boards/{boardId}/columns',
        'GET /boards/{boardId}/members',
        'GET /boards/{boardId}/labels',
        'POST /boards/{boardId}/members',
        'GET /columns/{columnId}/cards',
        'POST /columns/{columnId}/cards',
        'GET /cards/{id}',
        'PUT /cards/{id}',
        'POST /cards/{id}/move',
        'POST /cards/{id}/assign',
        'POST /cards/{id}/checklist',
        'POST /cards/{id}/checklist/reorder',
        'PUT /checklist/{id}',
        'DELETE /checklist/{id}',
        'GET /me/notifications/count',
    ];

    /** @var array<int, array{method:string, pattern:string, handler:array{0:class-string,1:string}}> */
    private static array $routes = [];

    public static function dispatch(string $path, array $config): void
    {
        App::boot($config);

        // Toute Ã©criture exige un jeton CSRF valide.
        if (Request::isWrite()) {
            App::verifyCsrf();
        }

        self::register();

        $relative = '/' . trim(substr($path, 4), '/');
        $segments = $relative === '/' ? [] : explode('/', trim($relative, '/'));
        $method = Request::method();
        $allowed = [];

        foreach (self::$routes as $route) {
            $params = self::match($route['pattern'], $segments);
            if ($params === null) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }
            [$class, $action] = $route['handler'];
            if ((User::current()['role'] ?? '') === User::ROLE_JUNIOR
                && !in_array($method . ' ' . $route['pattern'], self::JUNIOR_ROUTES, true)) {
                Response::error('Cette action n\'est pas disponible pour un contributeur junior.', 403);
            }
            $controller = new $class();
            $result = $controller->$action(...array_values($params));
            self::emit($result);
        }

        if ($allowed !== []) {
            header('Allow: ' . implode(', ', array_unique($allowed)));
            Response::error('MÃ©thode HTTP non autorisÃ©e pour cette ressource.', 405);
        }
        Response::error('Point d\'entrÃ©e API introuvable : ' . $relative, 404);
    }

    /** @param array<int,string> $segments @return array<string,string>|null */
    private static function match(string $pattern, array $segments): ?array
    {
        $parts = $pattern === '/' ? [] : explode('/', trim($pattern, '/'));
        if (count($parts) !== count($segments)) {
            return null;
        }
        $params = [];
        foreach ($parts as $index => $part) {
            if (str_starts_with($part, '{')) {
                if ($segments[$index] === '') {
                    return null;
                }
                $params[trim($part, '{}')] = $segments[$index];
                continue;
            }
            if ($part !== $segments[$index]) {
                return null;
            }
        }
        return $params;
    }

    private static function emit(mixed $result): void
    {
        if ($result instanceof ApiResult) {
            if ($result->status === 204) {
                Response::noContent();
            }
            Response::json($result->data, $result->status, $result->meta);
        }
        Response::json($result);
    }

    public static function get(string $pattern, string $class, string $action): void
    {
        self::$routes[] = ['method' => 'GET', 'pattern' => $pattern, 'handler' => [$class, $action]];
    }

    public static function post(string $pattern, string $class, string $action): void
    {
        self::$routes[] = ['method' => 'POST', 'pattern' => $pattern, 'handler' => [$class, $action]];
    }

    public static function put(string $pattern, string $class, string $action): void
    {
        self::$routes[] = ['method' => 'PUT', 'pattern' => $pattern, 'handler' => [$class, $action]];
    }

    public static function patch(string $pattern, string $class, string $action): void
    {
        self::$routes[] = ['method' => 'PATCH', 'pattern' => $pattern, 'handler' => [$class, $action]];
    }

    public static function delete(string $pattern, string $class, string $action): void
    {
        self::$routes[] = ['method' => 'DELETE', 'pattern' => $pattern, 'handler' => [$class, $action]];
    }

    private static function register(): void
    {
        self::$routes = [];

        // Authentification
        self::post('/auth/login', AuthApiController::class, 'login');
        self::post('/auth/logout', AuthApiController::class, 'logout');
        self::post('/auth/register', AuthApiController::class, 'register');
        self::get('/auth/me', AuthApiController::class, 'me');
        self::patch('/auth/me', AuthApiController::class, 'updateMe');
        self::post('/auth/password', AuthApiController::class, 'changePassword');

        // Tableau de bord
        self::get('/dashboard/stats', DashboardApiController::class, 'stats');
        self::get('/notifications', ActivityApiController::class, 'recent');
        self::get('/me/notifications', \App\Controllers\Api\MemberNotificationApiController::class, 'index');
        self::get('/me/notifications/count', \App\Controllers\Api\MemberNotificationApiController::class, 'unreadCount');
        self::post('/me/notifications/{id}/read', \App\Controllers\Api\MemberNotificationApiController::class, 'markRead');

        // Dossiers
        self::get('/folders', BoardApiController::class, 'folders');
        self::post('/folders', BoardApiController::class, 'storeFolder');
        self::put('/folders/{id}', BoardApiController::class, 'updateFolder');
        self::delete('/folders/{id}', BoardApiController::class, 'destroyFolder');

        // Tableaux
        self::get('/boards', BoardApiController::class, 'index');
        self::post('/boards', BoardApiController::class, 'store');
        self::get('/boards/{id}', BoardApiController::class, 'show');
        self::put('/boards/{id}', BoardApiController::class, 'update');
        self::delete('/boards/{id}', BoardApiController::class, 'destroy');
        self::post('/boards/{id}/archive', BoardApiController::class, 'archive');
        self::post('/boards/{id}/restore', BoardApiController::class, 'restore');
        self::post('/boards/{id}/move', BoardApiController::class, 'move');
        self::post('/boards/{id}/duplicate', BoardApiController::class, 'duplicate');
        self::get('/boards/{id}/export', ExportApiController::class, 'boardCsv');
        self::get('/boards/{id}/activities', ActivityApiController::class, 'index');
        self::get('/boards/{id}/search', SearchApiController::class, 'search');
        self::post('/boards/{id}/columns/reorder', ColumnApiController::class, 'reorder');

        // Colonnes
        self::get('/boards/{boardId}/columns', ColumnApiController::class, 'index');
        self::post('/boards/{boardId}/columns', ColumnApiController::class, 'store');
        self::put('/columns/{id}', ColumnApiController::class, 'update');
        self::delete('/columns/{id}', ColumnApiController::class, 'destroy');
        self::post('/columns/{id}/move', ColumnApiController::class, 'move');

        // Cartes
        self::get('/columns/{columnId}/cards', CardApiController::class, 'index');
        self::post('/columns/{columnId}/cards', CardApiController::class, 'store');
        self::get('/cards/{id}', CardApiController::class, 'show');
        self::put('/cards/{id}', CardApiController::class, 'update');
        self::delete('/cards/{id}', CardApiController::class, 'destroy');
        self::get('/cards/{cardId}/attachments', AttachmentApiController::class, 'index');
        self::post('/cards/{cardId}/attachments', AttachmentApiController::class, 'store');
        self::delete('/attachments/{id}', AttachmentApiController::class, 'destroy');
        self::post('/cards/{id}/move', CardApiController::class, 'move');
        self::post('/cards/{id}/archive', CardApiController::class, 'archive');
        self::post('/cards/{id}/restore', CardApiController::class, 'restore');
        self::post('/cards/{id}/duplicate', CardApiController::class, 'duplicate');
        self::post('/cards/{id}/assign', CardApiController::class, 'assign');
        self::post('/cards/{id}/labels', CardApiController::class, 'syncLabels');
        self::get('/cards/{id}/activities', ActivityApiController::class, 'indexForCard');

        // Checklist
        self::post('/cards/{id}/checklist', CardApiController::class, 'storeChecklistItem');
        self::post('/cards/{id}/checklist/reorder', CardApiController::class, 'reorderChecklist');
        self::put('/checklist/{id}', CardApiController::class, 'updateChecklistItem');
        self::delete('/checklist/{id}', CardApiController::class, 'destroyChecklistItem');

        // Commentaires
        self::get('/cards/{id}/comments', CommentApiController::class, 'index');
        self::post('/cards/{id}/comments', CommentApiController::class, 'store');
        self::delete('/comments/{id}', CommentApiController::class, 'destroy');

        // Membres d'Ã©quipe
        self::get('/boards/{boardId}/members', MemberApiController::class, 'index');
        self::post('/boards/{boardId}/members', MemberApiController::class, 'store');
        self::put('/members/{id}', MemberApiController::class, 'update');
        self::delete('/members/{id}', MemberApiController::class, 'destroy');
        self::post('/members/{id}/view-link', MemberApiController::class, 'issueViewLink');
        self::get('/members/{id}/view-link', MemberApiController::class, 'showViewLink');
        self::post('/members/{id}/view-link/email', MemberApiController::class, 'emailViewLink');
        self::delete('/members/{id}/view-link', MemberApiController::class, 'revokeViewLink');

        // Ã‰tiquettes
        self::get('/boards/{boardId}/labels', LabelApiController::class, 'index');
        self::post('/boards/{boardId}/labels', LabelApiController::class, 'store');
        self::put('/labels/{id}', LabelApiController::class, 'update');
        self::delete('/labels/{id}', LabelApiController::class, 'destroy');

        // Utilisateurs (administration)
        self::get('/users', AuthApiController::class, 'users');
        self::put('/users/{id}', AuthApiController::class, 'updateUser');
        self::put('/users/{id}/board', AuthApiController::class, 'assignBoard');
        self::delete('/users/{id}', AuthApiController::class, 'deleteUser');
    }
}
