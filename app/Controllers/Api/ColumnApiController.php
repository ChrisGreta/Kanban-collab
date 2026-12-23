<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiResult;
use App\Core\HttpException;
use App\Core\Request;
use App\Models\Card;
use App\Models\Column;
use App\Support\Validator;

/** Colonnes d'un tableau (CRUD + réordonnancement). */
final class ColumnApiController extends BaseApiController
{
    public function index(string $boardId): ApiResult
    {
        $id = $this->boardId($boardId);
        $this->requireBoardAccess($id);
        return ApiResult::ok(Column::listForBoard($id));
    }

    public function store(string $boardId): ApiResult
    {
        $id = $this->boardId($boardId);
        $this->requireBoardAccess($id);

        $data = Validator::make($this->input())
            ->requireString('title', 'Le nom de la colonne', 1, 80)
            ->color('color', 'La couleur', '#64748b')
            ->integer('wip_limit', 'La limite', 0, 999)
            ->validateOrFail();

        $columnId = Column::create([
            'board_id'   => $id,
            'title'      => $data['title'],
            'color'      => $data['color'],
            'position'   => Column::nextPosition($id),
            'wip_limit'  => !empty($data['wip_limit']) ? (int) $data['wip_limit'] : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->log($id, 'column.created', null, 'a créé la colonne « ' . $data['title'] . ' »');
        $column = Column::find($columnId) ?? [];
        $column['cards'] = [];

        return ApiResult::created($column);
    }

    public function update(string $id): ApiResult
    {
        $columnId = $this->id($id, 'Colonne');
        $board = $this->requireColumnAccess($columnId);

        $data = Validator::make($this->input())
            ->requireString('title', 'Le nom de la colonne', 1, 80)
            ->color('color', 'La couleur', '#64748b')
            ->integer('wip_limit', 'La limite', 0, 999)
            ->validateOrFail();

        Column::modify($columnId, [
            'title'      => $data['title'],
            'color'      => $data['color'],
            'wip_limit'  => !empty($data['wip_limit']) ? (int) $data['wip_limit'] : null,
            'updated_at' => now(),
        ]);
        $this->log((int) $board['id'], 'column.updated', null, 'a renommé la colonne « ' . $data['title'] . ' »');

        return ApiResult::ok(Column::find($columnId));
    }

    public function destroy(string $id): ApiResult
    {
        $columnId = $this->id($id, 'Colonne');
        $board = $this->requireColumnAccess($columnId);

        $remaining = count(Column::listForBoard((int) $board['id']));
        if ($remaining <= 1) {
            throw HttpException::unprocessable('Un tableau doit conserver au moins une colonne.');
        }

        $column = Column::find($columnId);
        $cardIds = array_map(static fn(array $card): int => (int) $card['id'], Card::listForColumn($columnId));
        // Les cartes de la colonne partent avec elle (ON DELETE CASCADE).
        Column::remove($columnId);
        foreach ($cardIds as $cardId) {
            \App\Models\Attachment::purgeCard((string) $board['slug'], $cardId);
        }
        $this->log((int) $board['id'], 'column.deleted', null, 'a supprimé la colonne « ' . ($column['title'] ?? '') . ' »');

        return ApiResult::noContent();
    }

    /** Réordonnancement par glisser-déposer : { order: [12, 9, 15] }. */
    public function reorder(string $boardId): ApiResult
    {
        $id = $this->boardId($boardId);
        $this->requireBoardAccess($id);

        $data = Validator::make($this->input())->idList('order', 'L\'ordre des colonnes')->validateOrFail();
        $order = $data['order'];

        // On ne garde que les colonnes réellement rattachées à ce tableau.
        $existing = array_map(static fn(array $c): int => (int) $c['id'], Column::listForBoard($id));
        $order = array_values(array_filter($order, static fn(int $columnId): bool => in_array($columnId, $existing, true)));

        // Les colonnes absentes de la liste sont ajoutées à la fin (ordre stable).
        foreach ($existing as $columnId) {
            if (!in_array($columnId, $order, true)) {
                $order[] = $columnId;
            }
        }

        Column::reorder($id, $order);
        return ApiResult::ok(Column::listForBoard($id));
    }

    /** Déplacement d'une colonne à une position donnée. */
    public function move(string $id): ApiResult
    {
        $columnId = $this->id($id, 'Colonne');
        $board = $this->requireColumnAccess($columnId);

        $position = Request::int('position', 0);
        $ids = array_map(static fn(array $c): int => (int) $c['id'], Column::listForBoard((int) $board['id']));
        $ids = array_values(array_filter($ids, static fn(int $cid): bool => $cid !== $columnId));
        array_splice($ids, max(0, min($position, count($ids))), 0, [$columnId]);

        Column::reorder((int) $board['id'], $ids);
        return ApiResult::ok(Column::listForBoard((int) $board['id']));
    }
}
