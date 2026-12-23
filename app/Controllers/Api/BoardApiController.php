<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiResult;
use App\Core\HttpException;
use App\Core\Request;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Folder;
use App\Models\User;
use App\Support\Sanitizer;
use App\Support\Str;
use App\Support\Validator;

/** Tableaux et dossiers. */
final class BoardApiController extends BaseApiController
{
    // -----------------------------------------------------------------
    // Dossiers
    // -----------------------------------------------------------------

    public function folders(): ApiResult
    {
        return ApiResult::ok(Folder::listFor($this->user));
    }

    public function storeFolder(): ApiResult
    {
        $this->requireAdmin();

        $data = Validator::make($this->input())
            ->requireString('name', 'Le nom du dossier', 2, 120)
            ->color('color', 'La couleur', '#2563eb')
            ->validateOrFail();

        $id = Folder::create([
            'name'       => $data['name'],
            'slug'       => Folder::generateSlug((string) $data['name']),
            'color'      => $data['color'],
            'position'   => Folder::nextPosition(),
            'owner_id'   => (int) $this->user['id'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->log(null, 'board.created', null, 'a créé le dossier « ' . $data['name'] . ' »');
        return ApiResult::created(Folder::find($id));
    }

    public function updateFolder(string $id): ApiResult
    {
        $this->requireAdmin();
        $folderId = $this->id($id, 'Dossier');
        $folder = Folder::find($folderId);
        if ($folder === null) {
            throw HttpException::notFound('Dossier introuvable.');
        }

        $data = Validator::make($this->input())
            ->requireString('name', 'Le nom du dossier', 2, 120)
            ->color('color', 'La couleur', (string) $folder['color'])
            ->validateOrFail();

        Folder::modify($folderId, [
            'name'       => $data['name'],
            'slug'       => Folder::generateSlug((string) $data['name'], $folderId),
            'color'      => $data['color'],
            'updated_at' => now(),
        ]);

        return ApiResult::ok(Folder::find($folderId));
    }

    public function destroyFolder(string $id): ApiResult
    {
        $this->requireAdmin();
        $folderId = $this->id($id, 'Dossier');
        if (Folder::find($folderId) === null) {
            throw HttpException::notFound('Dossier introuvable.');
        }
        // Les tableaux sont conservés : la clé étrangère est ON DELETE SET NULL.
        Folder::remove($folderId);
        return ApiResult::noContent();
    }

    // -----------------------------------------------------------------
    // Tableaux
    // -----------------------------------------------------------------

    public function index(): ApiResult
    {
        $includeArchived = Request::bool('archived', false);
        $folder = Request::query('folder', '');
        $boards = Board::listFor($this->user, $includeArchived, $folder !== '' ? $folder : null);

        // Regroupement par dossier, pour l'affichage du front.
        $grouped = [];
        foreach ($boards as $board) {
            $key = $board['folder_id'] === null ? 'none' : (string) $board['folder_id'];
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'id'     => $board['folder_id'],
                    'name'   => $board['folder_name'] ?? 'Sans dossier',
                    'color'  => $board['folder_color'] ?? '#64748b',
                    'boards' => [],
                ];
            }
            $grouped[$key]['boards'][] = $board;
        }

        return ApiResult::ok($boards, ['grouped' => array_values($grouped)]);
    }

    public function store(): ApiResult
    {
        $this->requireAdmin();

        $data = Validator::make($this->input())
            ->requireString('title', 'Le titre du tableau', 2, 150)
            ->optionalString('description', 'La description', 5000)
            ->color('color', 'La couleur', '#2563eb')
            ->integer('folder_id', 'Le dossier', 1)
            ->validateOrFail();

        $folderId = $data['folder_id'] !== null ? (int) $data['folder_id'] : null;
        if ($folderId !== null && Folder::find($folderId) === null) {
            throw HttpException::unprocessable('Données invalides.', ['folder_id' => 'Ce dossier n\'existe pas.']);
        }

        $boardId = Board::createWithDefaults([
            'folder_id'   => $folderId,
            'title'       => $data['title'],
            'description' => $data['description'] !== null ? Sanitizer::plain((string) $data['description']) : null,
            'color'       => $data['color'],
            'owner_id'    => (int) $this->user['id'],
            'position'    => Board::nextPosition($folderId),
        ]);

        BoardMember::add($boardId, (int) $this->user['id'], 'admin');
        $this->log($boardId, 'board.created', null, 'a créé le tableau « ' . $data['title'] . ' »');

        $board = Board::find($boardId);
        return ApiResult::created($board);
    }

    public function show(string $id): ApiResult
    {
        $boardId = $this->boardId($id);
        return ApiResult::ok(Board::fullView($boardId, $this->user));
    }

    public function update(string $id): ApiResult
    {
        $boardId = $this->boardId($id);
        $board = $this->requireBoardAccess($boardId);
        $input = $this->input();

        $data = Validator::make($input)
            ->requireString('title', 'Le titre du tableau', 2, 150)
            ->optionalString('description', 'La description', 5000)
            ->color('color', 'La couleur', '#2563eb')
            ->integer('folder_id', 'Le dossier', 1)
            ->validateOrFail();

        $folderId = array_key_exists('folder_id', $input)
            ? ($data['folder_id'] !== null ? (int) $data['folder_id'] : null)
            : ($board['folder_id'] !== null ? (int) $board['folder_id'] : null);
        $currentFolderId = $board['folder_id'] !== null ? (int) $board['folder_id'] : null;
        if ($folderId !== $currentFolderId) {
            $this->requireAdmin();
        }
        if ($folderId !== null && Folder::find($folderId) === null) {
            throw HttpException::unprocessable('Données invalides.', ['folder_id' => 'Ce dossier n\'existe pas.']);
        }

        Board::modify($boardId, [
            'title'       => $data['title'],
            'description' => $data['description'],
            'color'       => $data['color'],
            'folder_id'   => $folderId,
            'updated_at'  => now(),
        ]);
        $this->log($boardId, 'board.updated', null, 'a modifié le tableau');

        return ApiResult::ok(Board::find($boardId));
    }

    public function destroy(string $id): ApiResult
    {
        $this->requireAdmin();
        $boardId = $this->boardId($id);
        if (Board::find($boardId) === null) {
            throw HttpException::notFound('Tableau introuvable.');
        }
        $slug = (string) Board::find($boardId)['slug'];
        // Suppression en cascade : colonnes, cartes, étiquettes, activités.
        Board::remove($boardId);
        \App\Models\Attachment::purgeBoard($slug);
        return ApiResult::noContent();
    }

    public function archive(string $id): ApiResult
    {
        $boardId = $this->boardId($id);
        Board::setArchived($boardId, true, $this->user);
        return ApiResult::ok(Board::find($boardId));
    }

    public function restore(string $id): ApiResult
    {
        $boardId = $this->boardId($id);
        Board::setArchived($boardId, false, $this->user);
        return ApiResult::ok(Board::find($boardId));
    }

    public function move(string $id): ApiResult
    {
        $this->requireAdmin();
        $boardId = $this->boardId($id);
        $data = Validator::make($this->input())
            ->integer('folder_id', 'Le dossier', 1)
            ->integer('position', 'La position', 0, 9999, 0)
            ->validateOrFail();

        if ($data['folder_id'] !== null && Folder::find((int) $data['folder_id']) === null) {
            throw HttpException::unprocessable('Données invalides.', ['folder_id' => 'Ce dossier n\'existe pas.']);
        }

        Board::move(
            $boardId,
            $data['folder_id'] !== null ? (int) $data['folder_id'] : null,
            (int) $data['position'],
            $this->user
        );
        return ApiResult::ok(Board::find($boardId));
    }

    public function duplicate(string $id): ApiResult
    {
        $this->requireAdmin();
        $boardId = $this->boardId($id);
        $newId = Board::duplicate($boardId, $this->user);
        return ApiResult::created(Board::find($newId));
    }
}
