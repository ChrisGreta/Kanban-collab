<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class MemberNotification extends Model
{
    protected static string $table = 'member_notifications';
    protected static array $fillable = ['member_id', 'card_id', 'type', 'body', 'is_read', 'created_at'];

    public static function cardChanges(int $cardId, array $before, array $after, array $oldMembers, array $newMembers): void
    {
        self::notify($cardId, array_diff($newMembers, $oldMembers), 'assigned', 'Vous avez été affecté à cette carte.');
        if (!empty($after['due_date']) && ($before['due_date'] ?? null) !== $after['due_date']) {
            self::notify($cardId, $newMembers, 'due_date', 'Échéance fixée au ' . format_date($after['due_date'], 'd/m/Y') . '.');
        }
        $priority = $after['priority'] ?? null;
        if ($priority !== null && $priority !== ($before['priority'] ?? null)) {
            $labels = ['low' => 'basse', 'medium' => 'moyenne', 'high' => 'urgente'];
            self::notify(
                $cardId,
                $newMembers,
                'priority',
                'Une priorité ' . ($labels[$priority] ?? '') . ' a été indiquée.'
            );
        }
    }

    public static function cardMoved(int $cardId, int $fromColumnId, int $toColumnId): void
    {
        if ($fromColumnId === $toColumnId) {
            return;
        }
        $from = Column::find($fromColumnId);
        $to = Column::find($toColumnId);
        if ($from === null || $to === null) {
            throw new \RuntimeException('Impossible de créer une notification pour une colonne introuvable.');
        }

        self::notify(
            $cardId,
            array_column(Card::assigneesOf($cardId), 'id'),
            'moved',
            'La carte a changé de colonne : « ' . $from['title'] . ' » → « ' . $to['title'] . ' ».'
        );
    }

    public static function commentAdded(int $cardId): void
    {
        self::notify($cardId, array_column(Card::assigneesOf($cardId), 'id'), 'comment', 'Un commentaire a été ajouté.');
    }

    private static function notify(int $cardId, array $memberIds, string $type, string $body): void
    {
        foreach (array_unique($memberIds) as $memberId) {
            self::create([
                'member_id' => (int) $memberId, 'card_id' => $cardId, 'type' => $type,
                'body' => $body, 'is_read' => 0, 'created_at' => now(),
            ]);
        }
    }

    /** Seules les cartes encore affectées et les tableaux actifs restent visibles. */
    public static function listForMember(int $memberId, bool $includeComments = true): array
    {
        return Database::fetchAll(
            'SELECT n.*, c.title AS card_title, b.title AS board_title, b.slug AS board_slug
             FROM `' . self::tableName() . '` n
             INNER JOIN `' . Card::tableName() . '` c ON c.id = n.card_id AND c.archived_at IS NULL
             INNER JOIN `' . Board::tableName() . '` b ON b.id = c.board_id AND b.is_archived = 0
             INNER JOIN `' . Database::table('card_members') . '` cm ON cm.card_id = c.id AND cm.member_id = n.member_id
             WHERE n.member_id = :member' . ($includeComments ? '' : " AND n.type <> 'comment'") . '
             ORDER BY n.id DESC LIMIT 100',
            ['member' => $memberId]
        );
    }

    public static function unreadCountForMember(int $memberId, bool $includeComments = true): int
    {
        return (int) Database::fetchColumn(
            'SELECT COUNT(*)
             FROM `' . self::tableName() . '` n
             INNER JOIN `' . Card::tableName() . '` c ON c.id = n.card_id AND c.archived_at IS NULL
             INNER JOIN `' . Board::tableName() . '` b ON b.id = c.board_id AND b.is_archived = 0
             INNER JOIN `' . Database::table('card_members') . '` cm ON cm.card_id = c.id AND cm.member_id = n.member_id
             WHERE n.member_id = :member AND n.is_read = 0' . ($includeComments ? '' : " AND n.type <> 'comment'"),
            ['member' => $memberId]
        );
    }

    /** Un nom ambigu ne lie aucun membre au compte. */
    public static function membersForUser(array $user): array
    {
        $linkedMembers = Database::fetchAll(
                'SELECT m.id, m.board_id FROM `' . Member::tableName() . '` m
                 INNER JOIN `' . BoardMember::tableName() . '` bm ON bm.board_id = m.board_id AND bm.user_id = m.user_id
                 INNER JOIN `' . Board::tableName() . '` b ON b.id = m.board_id AND b.is_archived = 0
                 WHERE m.user_id = :user',
                ['user' => (int) $user['id']]
        );
        $linkedIds = array_map(static fn(array $row): int => (int) $row['id'], $linkedMembers);
        $linkedBoardIds = array_map(static fn(array $row): int => (int) $row['board_id'], $linkedMembers);
        $sql = 'SELECT m.board_id, MIN(m.id) AS id FROM `' . Member::tableName() . '` m
                INNER JOIN `' . Board::tableName() . '` b ON b.id = m.board_id AND b.is_archived = 0
                WHERE m.name = :name AND m.user_id IS NULL';
        $params = ['name' => $user['name']];
        if ($user['role'] !== User::ROLE_ADMIN) {
            $sql .= ' AND EXISTS (SELECT 1 FROM `' . BoardMember::tableName() . '` bm WHERE bm.board_id = m.board_id AND bm.user_id = :user)';
            $params['user'] = (int) $user['id'];
        }
        $sql .= ' GROUP BY m.board_id HAVING COUNT(*) = 1';
        $legacyRows = Database::fetchAll($sql, $params);
        $legacyIds = [];
        foreach ($legacyRows as $row) {
            if (!in_array((int) $row['board_id'], $linkedBoardIds, true)) {
                $legacyIds[] = (int) $row['id'];
            }
        }
        return array_values(array_unique(array_merge($linkedIds, $legacyIds)));
    }

    public static function markRead(int $memberId, int $notificationId, bool $includeComments = true): void
    {
        foreach (self::listForMember($memberId, $includeComments) as $notification) {
            if ((int) $notification['id'] === $notificationId) {
                self::modify($notificationId, ['is_read' => 1]);
                return;
            }
        }
        throw \App\Core\HttpException::notFound('Notification introuvable.');
    }
}
