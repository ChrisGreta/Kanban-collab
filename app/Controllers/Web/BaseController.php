<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Response;
use App\Core\View;

/** Base des contrôleurs web : validation CSRF et rendu de vues. */
abstract class BaseController
{
    protected function verifyCsrf(): void
    {
        \App\Core\App::verifyCsrf();
    }

    protected function flash(string $type, string $message): void
    {
        \App\Core\Session::flash($type, $message);
    }

    /** Rend une vue et termine la requête. */
    protected function render(string $template, array $params = [], int $status = 200): never
    {
        Response::view($template, $params, $status);
    }

    /** Redirige et termine la requête. */
    protected function redirect(string $path): never
    {
        Response::redirect($path);
    }

    /** Recharge l'utilisateur connecté après une modification de profil. */
    protected function refreshUser(): void
    {
        \App\Models\User::resetCurrent();
    }
}
