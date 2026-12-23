<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Carte Kanban : titre, description riche, affectation, échéance, étiquettes, checklist. */
final class Card extends Model
{
    protected static string $table = 'cards';
    protected static array $fillable = [
        'board_id', 'column_id', 'title', 'description', 'emoji', 'due_date', 'priority', 'completed_at',
        'position', 'assigned_member_id', 'created_by', 'archived_at', 'created_at', 'updated_at', 'revision',
    ];

    /** Seuil d'alerte « échéance proche », en jours. */
    public const SOON_DAYS = 3;
    public const PRIORITIES = ['low' => 'Basse', 'medium' => 'Moyenne', 'high' => 'Urgente'];

    public static function modify(int $id, array $data, ?int $expectedRevision = null): int
    {
        $updates = [];
        $params = ['id' => $id];
        foreach (self::filter($data) as $column => $value) {
            if (!preg_match('/^[a-z_]+$/D', (string) $column)) {
                throw new \InvalidArgumentException('Colonne de carte invalide.');
            }
            $updates[] = "`$column` = :v_$column";
            $params["v_$column"] = $value;
        }
        $updates[] = '`revision` = `revision` + 1';
        $where = '`id` = :id';
        if ($expectedRevision !== null) {
            $where .= ' AND `revision` = :revision';
            $params['revision'] = $expectedRevision;
        }
        $changed = Database::run(
            'UPDATE `' . self::tableName() . '` SET ' . implode(', ', $updates) . " WHERE $where",
            $params
        )->rowCount();
        if ($expectedRevision !== null && $changed === 0 && self::find($id) !== null) {
            throw \App\Core\HttpException(409, 'Cette carte a été modifiée par une autre personne. Rechargez-la avant d’enregistrer.');
        }
        return $changed;
    }

    public static function listForBoard(int $boardId): array
    {
        $rows = Database::fetchAll(
            'SELECT c.*
             FROM `' . self::tableName() . '` c
             WHERE c.board_id = :b AND c.archived_at IS NULL
             ORDER BY c.column_id ASC, c.position ASC, c.id ASC',
            ['b' => $boardId]
        );
        return array_map(static fn(array $row): array => self::hydrate($row), $rows);
    }

    public static function listArchived(int $boardId): array
    {
        $rows = Database::fetchAll(
            'SELECT c.*
             FROM `' . self::tableName() . '` c
             WHERE c.board_id = :b AND c.archived_at IS NOT NULL
             ORDER BY c.archived_at DESC',
            ['b' => $boardId]
        );
        return array_map(static fn(array $row): array => self::hydrate($row, false), $rows);
    }

    public static function listForColumn(int $columnId): array
    {
        $rows = Database::fetchAll(
            'SELECT c.*
             FROM `' . self::tableName() . '` c
             WHERE c.column_id = :col AND c.archived_at IS NULL
             ORDER BY c.position ASC, c.id ASC',
            ['col' => $columnId]
        );
        return array_map(static fn(array $row): array => self::hydrate($row), $rows);
    }

    public static function detail(int $cardId): ?array
    {
        $row = Database::fetch(
            'SELECT c.*
             FROM `' . self::tableName() . '` c
             WHERE c.id = :id LIMIT 1',
            ['id' => $cardId]
        );
        if ($row === null) {
            return null;
        }
        $card = self::hydrate($row);
        $card['comments'] = Comment::listForCard($cardId);
        $card['attachments'] = Attachment::listForCard($cardId);
        $card['description_plain'] = \App\Support\Sanitizer::plain((string) $row['description']);
        return $card;
    }

    /** Complète une ligne brute : étiquettes, checklist, état d'échéance. */
    public static function hydrate(array $row, bool $withDetails = true): array
    {
        $row['id'] = (int) $row['id'];
        $row['board_id'] = (int) $row['board_id'];
        $row['column_id'] = (int) $row['column_id'];
        $row['position'] = (int) $row['position'];
        $row['assignees'] = self::assigneesOf($row['id']);
        $first = $row['assignees'][0] ?? null;
        $row['assigned_member_id'] = $first['id'] ?? null;
        $row['assignee_name'] = $first['name'] ?? null;
        $row['assignee_initials'] = $first['initials'] ?? null;
        $row['assignee_color'] = $first['color'] ?? null;

        $row['labels'] = $withDetails ? self::labelsOf((int) $row['id']) : [];
        $row['checklist'] = $withDetails ? ChecklistItem::listForCard((int) $row['id']) : [];

        $row['checklist_total'] = count($row['checklist']);
        $row['checklist_done'] = count(array_filter(
            $row['checklist'],
            static fn(array $item): bool => (int) $item['is_done'] === 1
        ));
        $row['comment_count'] = $withDetails ? Comment::countForCard((int) $row['id']) : 0;

        return array_merge($row, self::dueStatus($row['due_date'] ?? null, $row['completed_at'] ?? null));
    }

    /**
     * État d'échéance : ok (vert), soon (orange, ≤ 3 jours), late (rouge).
     * @return array{due_status:string, due_label:string, due_days:int|null}
     */
    public static function dueStatus(?string $dueDate, ?string $completedAt = null): array
    {
        if ($dueDate === null || $dueDate === '') {
            return ['due_status' => 'none', 'due_label' => '', 'due_days' => null];
        }
        if ($completedAt !== null && $completedAt !== '') {
            return ['due_status' => 'done', 'due_label' => 'Terminée', 'due_days' => null];
        }

        $timezone = new \DateTimeZone(date_default_timezone_get());
        $today = new \DateTimeImmutable('today', $timezone);
        $due = \DateTimeImmutable::createFromFormat('Y-m-d', substr($dueDate, 0, 10), $timezone);
        if (!$due) {
            return ['due_status' => 'none', 'due_label' => '', 'due_days' => null];
        }
        $days = (int) $today->diff($due)->format('%r%a');

        if ($days < 0) {
            $late = abs($days);
            return [
                'due_status' => 'late',
                'due_label'  => $late === 1 ? '⚠ 1 jour de retard' : "⚠ $late jours de retard",
                'due_days'   => $days,
            ];
        }
        if ($days === 0) {
            return ['due_status' => 'soon', 'due_label' => "Aujourd'hui", 'due_days' => 0];
        }
        if ($days <= self::SOON_DAYS) {
            return ['due_status' => 'soon', 'due_label' => 'Dans ' . $days . ' jour' . ($days > 1 ? 's' : ''), 'due_days' => $days];
        }
        return ['due_status' => 'ok', 'due_label' => 'Dans ' . $days . ' jours', 'due_days' => $days];
    }

    public static function nextPosition(int $columnId): int
    {
        return (int) Database::fetchColumn(
            'SELECT COALESCE(MAX(position), -1) + 1 FROM `' . self::tableName() . '` WHERE column_id = :c',
            ['c' => $columnId]
        );
    }

    public static function duplicate(int $cardId, int $userId): int
    {
        return Database::transaction(static function () use ($cardId, $userId): int {
            $source = self::find($cardId);
            if ($source === null) {
                throw \App\Core\HttpException::notFound('Carte introuvable.');
            }

            $title = 'Copie de ' . (string) $source['title'];
            $newCardId = self::create([
                'board_id'     => (int) $source['board_id'],
                'column_id'    => (int) $source['column_id'],
                'title'        => mb_substr($title, 0, 180),
                'description'  => $source['description'],
                'emoji'        => $source['emoji'],
                'due_date'     => $source['due_date'],
                'priority'     => $source['priority'],
                'completed_at' => $source['completed_at'],
                'position'     => self::nextPosition((int) $source['column_id']),
                'created_by'   => $userId,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            $assignees = self::assigneesOf($cardId);
            self::setAssignees($newCardId, array_column($assignees, 'id'));
            self::modify($newCardId, [
                'assigned_member_id' => $source['assigned_member_id'],
                'updated_at' => now(),
            ]);
            self::setLabels($newCardId, array_column(self::labelsOf($cardId), 'id'));

            foreach (ChecklistItem::listForCard($cardId) as $item) {
                ChecklistItem::create([
                    'card_id'    => $newCardId,
                    'content'    => $item['content'],
                    'is_done'    => (int) $item['is_done'],
                    'position'   => (int) $item['position'],
                    'created_at' => now(),
                ]);
            }

            return $newCardId;
        });
    }

    public static function boardIdOf(int $cardId): ?int
    {
        $value = Database::fetchColumn('SELECT board_id FROM `' . self::tableName() . '` WHERE id = :id', ['id' => $cardId]);
        return is_numeric($value) ? (int) $value : null;
    }

    public static function assigneesOf(int $cardId): array
    {
        $rows = Database::fetchAll(
            'SELECT m.id, m.name, m.initials, m.color, COALESCE(u.avatar_path, m.avatar_path) AS avatar_path,
                    (m.user_id IS NOT NULL) AS is_contributor
             FROM `' . Member::tableName() . '` m
             INNER JOIN `' . Database::table('card_members') . '` cm ON cm.member_id = m.id
             LEFT JOIN `' . User::tableName() . '` u ON u.id = m.user_id
             WHERE cm.card_id = :card ORDER BY m.name, m.id',
            ['card' => $cardId]
        );
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['initials'] = $row['initials'] ?: \App\Support\Avatar::initials((string) $row['name']);
            $row['color'] = $row['color'] ?: \App\Support\Avatar::color((string) $row['name']);
            $row['is_contributor'] = (bool) $row['is_contributor'];
            $row['avatar_url'] = \App\Support\AvatarImage::url($row['avatar_path'] ?? null);
            unset($row['avatar_path']);
        }
        return $rows;
    }

    /** @return array<int,int> */
    public static function validateAssignees(mixed $ids, int $boardId): array
    {
        if (!is_array($ids)) {
            throw \App\Core\HttpException::unprocessable('Liste de membres invalide.');
        }
        $result = [];
        foreach ($ids as $id) {
            if ((!is_int($id) && !is_string($id)) || !ctype_digit((string) $id) || (int) $id <= 0
                || !Member::belongsTo((int) $id, $boardId)) {
                throw \App\Core\HttpException::unprocessable('Un membre sélectionné n’appartient pas au tableau.');
            }
            $result[(int) $id] = (int) $id;
        }
        return array_values($result);
    }

    /** À appeler dans la transaction qui verrouille et modifie la carte. */
    public static function setAssignees(int $cardId, array $memberIds): void
    {
        Database::run('DELETE FROM `' . Database::table('card_members') . '` WHERE card_id = :card', ['card' => $cardId]);
        foreach ($memberIds as $memberId) {
            Database::run(
                'INSERT INTO `' . Database::table('card_members') . '` (card_id, member_id) VALUES (:card, :member)',
                ['card' => $cardId, 'member' => $memberId]
            );
        }
        self::modify($cardId, ['assigned_member_id' => $memberIds[0] ?? null]);
    }

    public static function reorderColumn(int $columnId, array $orderedIds): void
    {
        Database::transaction(function () use ($columnId, $orderedIds): void {
            $position = 0;
            foreach ($orderedIds as $id) {
                Database::update(
                    self::tableName(),
                    ['position' => $position++, 'updated_at' => now()],
                    'id = :id AND column_id = :c',
                    ['id' => (int) $id, 'c' => $columnId]
                );
            }
        });
    }

    /** Déplace une carte : nouvelle colonne + nouvelle position, réindexation des deux. */
    public static function moveTo(int $cardId, int $targetColumnId, int $targetPosition): array
    {
        $card = self::find($cardId);
        if ($card === null) {
            throw \App\Core\HttpException::notFound('Carte introuvable.');
        }
        $sourceColumnId = (int) $card['column_id'];

        Database::transaction(function () use ($cardId, $sourceColumnId, $targetColumnId, $targetPosition): void {
            Database::run(
                'UPDATE `' . self::tableName() . '` SET column_id = :column, updated_at = :updated, revision = revision + 1 WHERE id = :id',
                ['column' => $targetColumnId, 'updated' => now(), 'id' => $cardId]
            );

            if ($sourceColumnId !== $targetColumnId) {
                self::reorderColumn($sourceColumnId, self::orderedIds($sourceColumnId));
            }

            $ids = array_values(array_filter(
                self::orderedIds($targetColumnId),
                static fn(int $id): bool => $id !== $cardId
            ));
            $index = max(0, min($targetPosition, count($ids)));
            array_splice($ids, $index, 0, [$cardId]);
            self::reorderColumn($targetColumnId, $ids);
        });

        return self::detail($cardId) ?? [];
    }

    /** @return array<int,int> */
    private static function orderedIds(int $columnId): array
    {
        return array_map(
            static fn(array $row): int => (int) $row['id'],
            Database::fetchAll(
                'SELECT id FROM `' . self::tableName() . '` WHERE column_id = :c AND archived_at IS NULL ORDER BY position ASC, id ASC',
                ['c' => $columnId]
            )
        );
    }

    // -----------------------------------------------------------------
    // Étiquettes
    // -----------------------------------------------------------------

    public static function labelsOf(int $cardId): array
    {
        $rows = Database::fetchAll(
            'SELECT l.id, l.name, l.color FROM `' . Label::tableName() . '` l
             INNER JOIN `' . Database::table('card_labels') . '` cl ON cl.label_id = l.id
             WHERE cl.card_id = :id
             ORDER BY l.name ASC',
            ['id' => $cardId]
        );
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
        }
        return $rows;
    }

    public static function attachLabel(int $cardId, int $labelId): void
    {
        Database::run(
            'INSERT IGNORE INTO `' . Database::table('card_labels') . '` (card_id, label_id, created_at) VALUES (:c, :l, :now)',
            ['c' => $cardId, 'l' => $labelId, 'now' => now()]
        );
    }

    public static function detachLabel(int $cardId, int $labelId): void
    {
        Database::run(
            'DELETE FROM `' . Database::table('card_labels') . '` WHERE card_id = :c AND label_id = :l',
            ['c' => $cardId, 'l' => $labelId]
        );
    }

    public static function setLabels(int $cardId, array $labelIds, ?int $expectedRevision = null): void
    {
        Database::transaction(static function () use ($cardId, $labelIds, $expectedRevision): void {
            self::modify($cardId, ['updated_at' => now()], $expectedRevision);
            Database::run('DELETE FROM `' . Database::table('card_labels') . '` WHERE card_id = :c', ['c' => $cardId]);
            foreach (array_unique(array_map('intval', $labelIds)) as $labelId) {
                if ($labelId > 0) {
                    self::attachLabel($cardId, $labelId);
                }
            }
        });
    }

    // -----------------------------------------------------------------
    // Recherche, filtres, statistiques
    // -----------------------------------------------------------------

    public static function search(array $user, array $filters = []): array
    {
        $sql = 'SELECT DISTINCT c.*,
                       b.title AS board_title, b.slug AS board_slug, col.title AS column_title
                FROM `' . self::tableName() . '` c
                INNER JOIN `' . Board::tableName() . '` b ON b.id = c.board_id
                INNER JOIN `' . Column::tableName() . '` col ON col.id = c.column_id
                WHERE c.archived_at IS NULL AND b.is_archived = 0';
        $params = [];

        if ($user['role'] !== User::ROLE_ADMIN) {
            $sql .= ' AND b.id IN (SELECT board_id FROM `' . BoardMember::tableName() . '` WHERE user_id = :uid)';
            $params['uid'] = (int) $user['id'];
        }
        if (!empty($filters['board_id'])) {
            $sql .= ' AND c.board_id = :board_id';
            $params['board_id'] = (int) $filters['board_id'];
        }
        if (!empty($filters['q'])) {
            $sql .= ' AND (c.title LIKE :q_title OR c.description LIKE :q_description
                       OR EXISTS (SELECT 1 FROM `' . Database::table('card_members') . '` cmq
                                  INNER JOIN `' . Member::tableName() . '` mq ON mq.id = cmq.member_id
                                  WHERE cmq.card_id = c.id AND mq.name LIKE :q_member)
                       OR EXISTS (SELECT 1 FROM `' . Database::table('card_labels') . '` cl
                                  INNER JOIN `' . Label::tableName() . '` l ON l.id = cl.label_id
                                  WHERE cl.card_id = c.id AND l.name LIKE :q_label))';
            foreach (['q_title', 'q_description', 'q_member', 'q_label'] as $key) {
                $params[$key] = '%' . $filters['q'] . '%';
            }
        }
        if (!empty($filters['member_id'])) {
            $sql .= ' AND EXISTS (SELECT 1 FROM `' . Database::table('card_members') . '` cm WHERE cm.card_id = c.id AND cm.member_id = :member_id)';
            $params['member_id'] = (int) $filters['member_id'];
        }
        if (!empty($filters['label_id'])) {
            $sql .= ' AND EXISTS (SELECT 1 FROM `' . Database::table('card_labels') . '` cl2
                                  WHERE cl2.card_id = c.id AND cl2.label_id = :label_id)';
            $params['label_id'] = (int) $filters['label_id'];
        }

        $soon = self::SOON_DAYS;
        switch ((string) ($filters['status'] ?? '')) {
            case 'open':
                $sql .= ' AND c.completed_at IS NULL';
                break;
            case 'done':
                $sql .= ' AND c.completed_at IS NOT NULL';
                break;
            case 'late':
                $sql .= ' AND c.completed_at IS NULL AND c.due_date IS NOT NULL AND c.due_date < CURDATE()';
                break;
            case 'soon':
                $sql .= " AND c.completed_at IS NULL AND c.due_date IS NOT NULL
                          AND c.due_date >= CURDATE() AND c.due_date <= DATE_ADD(CURDATE(), INTERVAL $soon DAY)";
                break;
            case 'unassigned':
                $sql .= ' AND NOT EXISTS (SELECT 1 FROM `' . Database::table('card_members') . '` cm WHERE cm.card_id = c.id)';
                break;
        }

        switch ((string) ($filters['due'] ?? '')) {
            case 'week':
                $sql .= ' AND c.due_date IS NOT NULL AND c.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)';
                break;
            case 'month':
                $sql .= ' AND c.due_date IS NOT NULL AND c.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)';
                break;
            case 'overdue':
                $sql .= ' AND c.due_date IS NOT NULL AND c.due_date < CURDATE()';
                break;
            case 'nodate':
                $sql .= ' AND c.due_date IS NULL';
                break;
        }

        $sql .= ' ORDER BY (c.due_date IS NULL), c.due_date ASC, c.position ASC LIMIT 300';
        $rows = Database::fetchAll($sql, $params);
        return array_map(static fn(array $row): array => self::hydrate($row, false), $rows);
    }

    /** Cartes regroupées par jour, pour la vue calendrier. */
    public static function forCalendar(array $user, string $from, string $to, ?int $boardId = null): array
    {
        $sql = 'SELECT c.*,
                       b.title AS board_title, b.slug AS board_slug, col.title AS column_title
                FROM `' . self::tableName() . '` c
                INNER JOIN `' . Board::tableName() . '` b ON b.id = c.board_id
                INNER JOIN `' . Column::tableName() . '` col ON col.id = c.column_id
                WHERE c.archived_at IS NULL AND b.is_archived = 0
                  AND c.due_date IS NOT NULL AND c.due_date BETWEEN :from AND :to';
        $params = ['from' => $from, 'to' => $to];
        if ($user['role'] !== User::ROLE_ADMIN) {
            $sql .= ' AND b.id IN (SELECT board_id FROM `' . BoardMember::tableName() . '` WHERE user_id = :uid)';
            $params['uid'] = (int) $user['id'];
        }
        if ($boardId !== null) {
            $sql .= ' AND b.id = :board';
            $params['board'] = $boardId;
        }
        $sql .= ' ORDER BY c.due_date ASC, c.id ASC';

        $days = [];
        foreach (Database::fetchAll($sql, $params) as $row) {
            $days[substr((string) $row['due_date'], 0, 10)][] = self::hydrate($row, false);
        }
        return $days;
    }

    /** Répartition des cartes par colonne (graphique du tableau de bord). */
    public static function countsByColumn(array $user): array
    {
        $params = [];
        $sql = 'SELECT col.title AS label, COUNT(c.id) AS total
                FROM `' . Column::tableName() . '` col
                INNER JOIN `' . Board::tableName() . '` b ON b.id = col.board_id AND b.is_archived = 0
                LEFT JOIN `' . self::tableName() . '` c ON c.column_id = col.id AND c.archived_at IS NULL
                WHERE 1';
        if ($user['role'] !== User::ROLE_ADMIN) {
            $sql .= ' AND b.id IN (SELECT board_id FROM `' . BoardMember::tableName() . '` WHERE user_id = :uid)';
            $params['uid'] = (int) $user['id'];
        }
        $sql .= ' GROUP BY col.title ORDER BY total DESC LIMIT 12';
        return Database::fetchAll($sql, $params);
    }

    /** Cartes par membre (graphique du tableau de bord). */
    public static function countsByMember(array $user): array
    {
        $params = [];
        $sql = 'SELECT m.name AS label, COUNT(c.id) AS total,
                       COALESCE(SUM(c.completed_at IS NOT NULL), 0) AS done,
                       COALESCE(SUM(c.completed_at IS NULL AND c.due_date IS NOT NULL AND c.due_date < CURDATE()), 0) AS late
                FROM `' . Member::tableName() . '` m
                INNER JOIN `' . Board::tableName() . '` b ON b.id = m.board_id AND b.is_archived = 0
                LEFT JOIN `' . Database::table('card_members') . '` cm ON cm.member_id = m.id
                LEFT JOIN `' . self::tableName() . '` c ON c.id = cm.card_id AND c.archived_at IS NULL
                WHERE 1';
        if ($user['role'] !== User::ROLE_ADMIN) {
            $sql .= ' AND b.id IN (SELECT board_id FROM `' . BoardMember::tableName() . '` WHERE user_id = :uid)';
            $params['uid'] = (int) $user['id'];
        }
        $sql .= ' GROUP BY m.id, m.name HAVING total > 0 ORDER BY total DESC LIMIT 15';

        $rows = Database::fetchAll($sql, $params);
        foreach ($rows as &$row) {
            $row['total'] = (int) $row['total'];
            $row['done'] = (int) $row['done'];
            $row['late'] = (int) $row['late'];
        }
        return $rows;
    }

    public static function setCompleted(int $cardId, bool $completed): void
    {
        self::modify($cardId, [
            'completed_at' => $completed ? now() : null,
            'updated_at'   => now(),
        ]);
    }

    /** Toutes les cartes d'un tableau, cartes archivées comprises (sauvegarde/export). */
    public static function allForBoard(int $boardId): array
    {
        return Database::fetchAll(
            'SELECT * FROM `' . self::tableName() . '` WHERE board_id = :b ORDER BY column_id, position',
            ['b' => $boardId]
        );
    }
}
