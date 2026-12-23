<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiResult;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Models\Card;
use App\Models\ChecklistItem;
use App\Models\Column;
use App\Models\Label;
use App\Models\Member;
use App\Models\MemberNotification;
use App\Models\User;
use App\Support\Sanitizer;
use App\Support\Validator;

/** Cartes, étiquettes associées et checklist. */
final class CardApiController extends BaseApiController
{
    public function index(string $columnId): ApiResult
    {
        $id = $this->id($columnId, 'Colonne');
        $this->requireColumnAccess($id);

        $cards = array_map(function (array $card): array {
            if (!$this->isJunior()) {
                $card['comments'] = \App\Models\Comment::listForCard((int) $card['id']);
            }
            return $card;
        }, Card::listForColumn($id));

        return ApiResult::ok($cards);
    }

    private function isJunior(): bool
    {
        return $this->user['role'] === User::ROLE_JUNIOR;
    }

    /** Un junior ne reçoit ni commentaires, ni pièces jointes, ni journal. */
    private function forUser(array $card): array
    {
        if ($this->isJunior()) {
            $card['comments'] = [];
            $card['attachments'] = [];
            $card['activities'] = [];
        }
        return $card;
    }

    public function store(string $columnId): ApiResult
    {
        $id = $this->id($columnId, 'Colonne');
        $board = $this->requireColumnAccess($id);

        $input = $this->input();
        if ($this->isJunior()) {
            unset($input['due_date']);
        }
        $data = Validator::make($input)
            ->requireString('title', 'Le titre de la carte', 1, 180)
            ->optionalString('description', 'La description', 20000)
            ->date('due_date', 'La date d\'achèvement')
            ->in('priority', 'La priorité', [null, 'low', 'medium', 'high'])
            ->validateOrFail();

        $memberIds = $this->assigneesFromInput($input, (int) $board['id']) ?? [];

        $cardId = Database::transaction(function () use ($board, $id, $data, $memberIds, $input): int {
            $cardId = Card::create([
                'board_id'    => (int) $board['id'],
                'column_id'   => $id,
                'title'       => $data['title'],
                'description' => $data['description'] !== null ? Sanitizer::rich((string) $data['description']) : null,
                'emoji'       => \App\Support\Emoji::normalize($input['emoji'] ?? null),
                'due_date'    => $data['due_date'],
                'priority'    => $data['priority'],
                'position'    => Card::nextPosition($id),
                'created_by'  => (int) $this->user['id'],
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
            Card::setAssignees($cardId, $memberIds);
            MemberNotification::cardChanges($cardId, [], $data, [], $memberIds);
            return $cardId;
        });

        $this->log((int) $board['id'], 'card.created', $cardId, 'a créé la carte « ' . $data['title'] . ' »');

        $card = Card::detail($cardId) ?? [];
        return ApiResult::created($this->forUser($card));
    }

    public function show(string $id): ApiResult
    {
        $cardId = $this->id($id, 'Carte');
        $this->requireCardAccess($cardId);

        $card = Card::detail($cardId);
        if ($card === null) {
            throw HttpException::notFound('Carte introuvable.');
        }
        $card['activities'] = \App\Models\Activity::listForCard($cardId, 20);

        return ApiResult::ok($this->forUser($card));
    }

    public function update(string $id): ApiResult
    {
        $cardId = $this->id($id, 'Carte');
        $board = $this->requireCardAccess($cardId);
        $before = Card::find($cardId);
        if ($before === null) {
            throw HttpException::notFound('Carte introuvable.');
        }

        $input = $this->input();
        if (!array_key_exists('priority', $input)) {
            $input['priority'] = $before['priority'];
        }
        if ($this->isJunior()) {
            // Un junior ne modifie ni l'échéance ni l'état « terminée ».
            $input['due_date'] = $before['due_date'];
            $input['completed'] = $before['completed_at'] !== null;
        }
        $data = Validator::make($input)
            ->requireString('title', 'Le titre de la carte', 1, 180)
            ->optionalString('description', 'La description', 20000)
            ->date('due_date', 'La date d\'achèvement')
            ->in('priority', 'La priorité', [null, 'low', 'medium', 'high'])
            ->integer('column_id', 'La colonne', 1)
            ->boolean('completed', false)
            ->validateOrFail();

        $memberIds = $this->assigneesFromInput($input, (int) $board['id']);
        $emoji = array_key_exists('emoji', $input) ? \App\Support\Emoji::normalize($input['emoji']) : $before['emoji'];
        $expectedRevision = isset($input['revision']) && is_numeric($input['revision'])
            ? (int) $input['revision']
            : null;

        $columnId = (int) $before['column_id'];
        $position = (int) $before['position'];
        if (!empty($data['column_id']) && (int) $data['column_id'] !== $columnId) {
            $target = (int) $data['column_id'];
            if (!Column::belongsTo($target, (int) $board['id'])) {
                throw HttpException::unprocessable('Données invalides.', ['column_id' => 'Cette colonne n\'appartient pas au tableau.']);
            }
            $columnId = $target;
            $position = Card::nextPosition($target);
        }

        $wasCompleted = $before['completed_at'] !== null;
        $isCompleted = (bool) $data['completed'];

        Database::transaction(static function () use ($cardId, $data, $columnId, $position, $isCompleted, $before, $memberIds, $emoji, $expectedRevision): void {
            $locked = Database::fetch('SELECT * FROM `' . Card::tableName() . '` WHERE id = :id FOR UPDATE', ['id' => $cardId]);
            if ($locked === null) {
                throw HttpException::notFound('Carte introuvable.');
            }
            $oldMembers = array_column(Card::assigneesOf($cardId), 'id');
            Card::modify($cardId, [
                'title'        => $data['title'],
                'emoji'        => $emoji,
                'description'  => $data['description'] !== null ? Sanitizer::rich((string) $data['description']) : null,
                'due_date'     => $data['due_date'],
                'priority'     => $data['priority'],
                'column_id'    => $columnId,
                'position'     => $position,
                'completed_at' => $isCompleted ? ($before['completed_at'] ?: now()) : null,
                'updated_at'   => now(),
            ], $expectedRevision);
            if ($memberIds !== null) {
                Card::setAssignees($cardId, $memberIds);
            }
            MemberNotification::cardChanges($cardId, $locked, $data, $oldMembers, $memberIds ?? $oldMembers);
            if ($columnId !== (int) $before['column_id']) {
                MemberNotification::cardMoved($cardId, (int) $before['column_id'], $columnId);
            }
        });

        if (!$wasCompleted && $isCompleted) {
            $this->log((int) $board['id'], 'card.completed', $cardId, 'a terminé la carte « ' . $data['title'] . ' »');
        } elseif ($wasCompleted && !$isCompleted) {
            $this->log((int) $board['id'], 'card.reopened', $cardId, 'a réouvert la carte « ' . $data['title'] . ' »');
        } else {
            $this->log((int) $board['id'], 'card.updated', $cardId, 'a modifié la carte « ' . $data['title'] . ' »');
        }

        $card = Card::detail($cardId) ?? [];
        return ApiResult::ok($this->forUser($card));
    }

    public function destroy(string $id): ApiResult
    {
        $cardId = $this->id($id, 'Carte');
        $board = $this->requireCardAccess($cardId);
        $card = Card::find($cardId);
        if ($card === null) {
            throw HttpException::notFound('Carte introuvable.');
        }

        Card::remove($cardId);
        \App\Models\Attachment::purgeCard((string) $board['slug'], $cardId);
        $this->log((int) $board['id'], 'card.deleted', null, 'a supprimé la carte « ' . $card['title'] . ' »');
        return ApiResult::noContent();
    }

    /** Glisser-déposer : { column_id, position }. */
    public function move(string $id): ApiResult
    {
        $cardId = $this->id($id, 'Carte');
        $board = $this->requireCardAccess($cardId);

        $data = Validator::make($this->input())
            ->integer('column_id', 'La colonne', 1)
            ->integer('position', 'La position', 0, 9999, 0)
            ->validateOrFail();

        $targetColumn = (int) ($data['column_id'] ?? 0);
        if ($targetColumn <= 0 || !Column::belongsTo($targetColumn, (int) $board['id'])) {
            throw HttpException::unprocessable('Données invalides.', ['column_id' => 'Colonne cible invalide.']);
        }

        $before = Card::find($cardId);
        if ($before === null) {
            throw HttpException::notFound('Carte introuvable.');
        }
        $updated = Card::moveTo($cardId, $targetColumn, (int) $data['position']);
        MemberNotification::cardMoved($cardId, (int) $before['column_id'], $targetColumn);
        $columnTitle = Column::find($targetColumn)['title'] ?? '';

        $this->log(
            (int) $board['id'],
            'card.moved',
            $cardId,
            'a déplacé la carte « ' . ($updated['title'] ?? '') . ' » vers « ' . $columnTitle . ' »'
        );

        return ApiResult::ok(['card' => $updated]);
    }

    public function archive(string $id): ApiResult
    {
        $cardId = $this->id($id, 'Carte');
        $board = $this->requireCardAccess($cardId);

        $archived = Request::bool('archived', true);
        Card::modify($cardId, [
            'archived_at' => $archived ? now() : null,
            'updated_at'  => now(),
        ]);

        $card = Card::find($cardId);
        $this->log((int) $board['id'], $archived ? 'card.archived' : 'card.restored', $cardId,
            ($archived ? 'a archivé' : 'a restauré') . ' la carte « ' . ($card['title'] ?? '') . ' »');

        return ApiResult::ok(Card::detail($cardId));
    }

    public function restore(string $id): ApiResult
    {
        $cardId = $this->id($id, 'Carte');
        $board = $this->requireCardAccess($cardId);
        Card::modify($cardId, ['archived_at' => null, 'updated_at' => now()]);
        $this->log((int) $board['id'], 'card.restored', $cardId, 'a restauré une carte archivée');
        return ApiResult::ok(Card::detail($cardId));
    }

    public function duplicate(string $id): ApiResult
    {
        $cardId = $this->id($id, 'Carte');
        $board = $this->requireCardAccess($cardId);
        $source = Card::find($cardId);
        if ($source === null) {
            throw HttpException::notFound('Carte introuvable.');
        }

        $newCardId = Card::duplicate($cardId, (int) $this->user['id']);
        $card = Card::detail($newCardId) ?? [];
        MemberNotification::cardChanges(
            $newCardId,
            [],
            $card,
            [],
            array_column($card['assignees'] ?? [], 'id')
        );
        $this->log((int) $board['id'], 'card.duplicated', $newCardId, 'a dupliqué la carte « ' . $source['title'] . ' »');

        return ApiResult::created($this->forUser($card));
    }

    /** Affectation rapide : { member_id } (null pour désaffecter). */
    public function assign(string $id): ApiResult
    {
        $cardId = $this->id($id, 'Carte');
        $board = $this->requireCardAccess($cardId);

        $memberId = Request::int('member_id', 0);
        $memberId = $memberId > 0 ? $memberId : null;

        if ($memberId !== null && !Member::belongsTo($memberId, (int) $board['id'])) {
            throw HttpException::unprocessable('Données invalides.', ['member_id' => 'Ce membre n\'appartient pas au tableau.']);
        }

        Database::transaction(static function () use ($cardId, $memberId): void {
            $card = Database::fetch('SELECT * FROM `' . Card::tableName() . '` WHERE id = :id FOR UPDATE', ['id' => $cardId]);
            if ($card === null) {
                throw HttpException::notFound('Carte introuvable.');
            }
            $oldMembers = array_column(Card::assigneesOf($cardId), 'id');
            $newMembers = $memberId === null ? [] : [$memberId];
            Card::modify($cardId, ['updated_at' => now()]);
            Card::setAssignees($cardId, $newMembers);
            MemberNotification::cardChanges($cardId, $card, $card, $oldMembers, $newMembers);
        });

        if ($memberId !== null) {
            $member = Member::find($memberId);
            $card = Card::find($cardId);
            $this->log((int) $board['id'], 'card.assigned', $cardId,
                'a affecté la carte « ' . ($card['title'] ?? '') . ' » à ' . ($member['name'] ?? ''));
        }

        return ApiResult::ok($this->forUser(Card::detail($cardId) ?? []));
    }

    private function assigneesFromInput(array $input, int $boardId): ?array
    {
        if (array_key_exists('assigned_member_ids', $input)) {
            return Card::validateAssignees($input['assigned_member_ids'], $boardId);
        }
        if (array_key_exists('assigned_member_id', $input)) {
            $id = $input['assigned_member_id'];
            return Card::validateAssignees($id === null || $id === '' ? [] : [$id], $boardId);
        }
        return null;
    }

    /** Remplace l'ensemble des étiquettes : { label_ids: [1, 4] }. */
    public function syncLabels(string $id): ApiResult
    {
        $cardId = $this->id($id, 'Carte');
        $board = $this->requireCardAccess($cardId);

        $input = $this->input();
        $data = Validator::make($input)->idList('label_ids', 'Les étiquettes')->validateOrFail();

        // Seules les étiquettes du tableau courant sont acceptées.
        $valid = array_map(static fn(array $l): int => (int) $l['id'], Label::listForBoard((int) $board['id']));
        $labelIds = array_values(array_filter($data['label_ids'], static fn(int $lid): bool => in_array($lid, $valid, true)));

        $expectedRevision = isset($input['revision']) && is_numeric($input['revision'])
            ? (int) $input['revision']
            : null;
        Card::setLabels($cardId, $labelIds, $expectedRevision);

        $card = Card::find($cardId);
        $this->log((int) $board['id'], 'label.attached', $cardId,
            'a mis à jour les étiquettes de « ' . ($card['title'] ?? '') . ' »');

        return ApiResult::ok(Card::detail($cardId) ?? []);
    }

    // -----------------------------------------------------------------
    // Checklist
    // -----------------------------------------------------------------

    public function storeChecklistItem(string $id): ApiResult
    {
        $cardId = $this->id($id, 'Carte');
        $board = $this->requireCardAccess($cardId);

        $data = Validator::make($this->input())
            ->requireString('content', 'Le libellé', 1, 180)
            ->validateOrFail();

        $item = ChecklistItem::add($cardId, (string) $data['content']);
        $this->log((int) $board['id'], 'checklist.added', $cardId, 'a ajouté une sous-tâche');
        return ApiResult::created($item);
    }

    public function reorderChecklist(string $id): ApiResult
    {
        $cardId = $this->id($id, 'Carte');
        $this->requireCardAccess($cardId);
        $input = $this->input();
        $data = Validator::make($input)
            ->idList('ordered_ids', 'L’ordre des sous-tâches')
            ->validateOrFail();
        if (!isset($input['ordered_ids']) || !is_array($input['ordered_ids'])
            || count($data['ordered_ids']) !== count($input['ordered_ids'])) {
            throw HttpException::unprocessable('L’ordre des sous-tâches est invalide.');
        }

        ChecklistItem::reorderForCard($cardId, $data['ordered_ids']);
        return ApiResult::ok(ChecklistItem::listForCard($cardId));
    }

    public function updateChecklistItem(string $id): ApiResult
    {
        $itemId = $this->id($id, 'Sous-tâche');
        $board = $this->requireChecklistAccess($itemId);

        $validator = Validator::make($this->input())
            ->optionalString('content', 'Le libellé', 180)
            ->boolean('is_done', false);

        $patch = [];
        $data = $validator->validated();
        if (!empty($data['content'])) {
            $patch['content'] = $data['content'];
        }
        if (array_key_exists('is_done', Request::all())) {
            $patch['is_done'] = $data['is_done'] ? 1 : 0;
        }
        if ($patch === []) {
            throw HttpException::unprocessable('Aucune modification fournie.');
        }

        ChecklistItem::modify($itemId, $patch);

        if (($patch['is_done'] ?? 0) === 1) {
            $this->log((int) $board['id'], 'checklist.done', ChecklistItem::cardIdOf($itemId), 'a terminé une sous-tâche');
        }

        return ApiResult::ok(ChecklistItem::find($itemId));
    }

    public function destroyChecklistItem(string $id): ApiResult
    {
        $itemId = $this->id($id, 'Sous-tâche');
        $this->requireChecklistAccess($itemId);
        ChecklistItem::remove($itemId);
        return ApiResult::noContent();
    }
}
