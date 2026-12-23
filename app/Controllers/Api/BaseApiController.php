<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiResult;
use App\Core\Request;
use App\Models\User;

/**
 * Base des contrôleurs API : authentification, garde-fous de rôle,
 * validation et retour normalisé. Toute réponse passe par ApiResult.
 */
abstract class BaseApiController
{
    protected array $user;

    public function __construct()
    {
        $this->user = User::requireLogin();
    }

    /** Administrateur uniquement. */
    protected function requireAdmin(): void
    {
        if ($this->user['role'] !== User::ROLE_ADMIN) {
            throw \App\Core\HttpException::forbidden('Cette action est réservée aux administrateurs.');
        }
    }

    /**
     * Vérifie l'appartenance au tableau : un admin passe toujours,
     * un contributeur doit être membre.
     */
    protected function requireBoardAccess(int|string $boardId): array
    {
        return \App\Models\Board::requireAccess($boardId, $this->user);
    }

    /** Accès au tableau parent d'une colonne. */
    protected function requireColumnAccess(int $columnId): array
    {
        $boardId = \App\Models\Column::boardIdOf($columnId);
        if ($boardId === null) {
            throw \App\Core\HttpException::notFound('Colonne introuvable.');
        }
        return $this->requireBoardAccess($boardId);
    }

    /** Accès au tableau parent d'une carte. */
    protected function requireCardAccess(int $cardId): array
    {
        $boardId = \App\Models\Card::boardIdOf($cardId);
        if ($boardId === null) {
            throw \App\Core\HttpException::notFound('Carte introuvable.');
        }
        return $this->requireBoardAccess($boardId);
    }

    /** Accès au tableau parent d'une étiquette. */
    protected function requireLabelAccess(int $labelId): array
    {
        $boardId = \App\Models\Label::boardIdOf($labelId);
        if ($boardId === null) {
            throw \App\Core\HttpException::notFound('Étiquette introuvable.');
        }
        return $this->requireBoardAccess($boardId);
    }

    /** Accès au tableau parent d'un élément de checklist. */
    protected function requireChecklistAccess(int $itemId): array
    {
        $cardId = \App\Models\ChecklistItem::cardIdOf($itemId);
        if ($cardId === null) {
            throw \App\Core\HttpException::notFound('Sous-tâche introuvable.');
        }
        return $this->requireCardAccess($cardId);
    }

    /**
     * Identifiant numérique issu de l'URL.
     *
     * Certaines ressources (cartes, colonnes, étiquettes) ne sont adressées
     * que par identifiant : un segment non numérique est une erreur.
     * Les tableaux font exception et passent par boardId() ci-dessous.
     */
    protected function id(string $value, string $label = 'Identifiant'): int
    {
        if (!ctype_digit($value) || (int) $value <= 0) {
            throw \App\Core\HttpException::notFound($label . ' invalide.');
        }
        return (int) $value;
    }

    /**
     * Identifiant de tableau : accepte un entier ou un slug.
     *
     * Le front navigue avec des slugs dans les URL web et l'API est adressée
     * par identifiant ; accepter les deux évite qu'un slug présenté à une route
     * d'API soit interprété comme un identifiant inexistant.
     * Retourne l'identifiant numérique du tableau vérifié.
     */
    protected function boardId(string $value): int
    {
        $board = \App\Models\Board::resolve($value);
        if ($board === null) {
            throw \App\Core\HttpException::notFound('Tableau introuvable.');
        }
        return (int) $board['id'];
    }

    /** Journalise une action dans le journal d'activité. */
    protected function log(?int $boardId, string $action, ?int $cardId = null, string $description = ''): void
    {
        \App\Models\Activity::log($boardId, (int) $this->user['id'], $action, $cardId, $description);
    }

    protected function input(): array
    {
        return Request::all();
    }
}
