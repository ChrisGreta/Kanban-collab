<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Journal d'activité : chaque action significative y laisse une trace. */
final class Activity extends Model
{
    protected static string $table = 'activities';
    protected static array $fillable = ['board_id', 'card_id', 'user_id', 'action', 'description', 'meta', 'created_at'];

    /** Libellés lisibles, utilisés si aucune description n'est fournie. */
    private const LABELS = [
        'board.created'   => 'a créé le tableau',
        'board.updated'   => 'a modifié le tableau',
        'board.archived'  => 'a archivé le tableau',
        'board.restored'  => 'a restauré le tableau',
        'board.duplicated'=> 'a dupliqué le tableau',
        'column.created'  => 'a créé la colonne',
        'column.updated'  => 'a modifié la colonne',
        'column.deleted'  => 'a supprimé la colonne',
        'card.created'    => 'a créé la carte',
        'card.updated'    => 'a modifié la carte',
        'card.moved'      => 'a déplacé la carte',
        'card.duplicated' => 'a dupliqué la carte',
        'card.archived'   => 'a archivé la carte',
        'card.restored'   => 'a restauré la carte',
        'card.deleted'    => 'a supprimé la carte',
        'card.completed'  => 'a terminé la carte',
        'card.reopened'   => 'a réouvert la carte',
        'card.assigned'   => 'a affecté la carte',
        'label.created'   => 'a créé l\'étiquette',
        'label.deleted'   => 'a supprimé l\'étiquette',
        'label.attached'  => 'a ajouté l\'étiquette',
        'comment.created' => 'a commenté la carte',
        'comment.deleted' => 'a supprimé un commentaire',
        'checklist.added' => 'a ajouté une sous-tâche',
        'checklist.done'  => 'a terminé une sous-tâche',
        'member.created'  => 'a ajouté le membre',
        'member.deleted'  => 'a supprimé le membre',
        'member.joined'   => 'a rejoint le tableau via une invitation',
        'invitation.created' => 'a créé un code d\'invitation',
        'invitation.revoked' => 'a révoqué un code d\'invitation',
    ];

    public static function log(?int $boardId, ?int $userId, string $action, ?int $cardId = null, string $description = '', array $meta = []): void
    {
        Database::insert(self::tableName(), [
            'board_id'    => $boardId,
            'card_id'     => $cardId,
            'user_id'     => $userId,
            'action'      => mb_substr($action, 0, 40),
            'description' => mb_substr($description !== '' ? $description : (self::LABELS[$action] ?? $action), 0, 255),
            'meta'        => $meta === [] ? null : json_encode($meta, JSON_UNESCAPED_UNICODE),
            'created_at'  => now(),
        ]);
    }

    public static function labelFor(string $action): string
    {
        return self::LABELS[$action] ?? $action;
    }

    /** Activité d'un tableau, du plus récent au plus ancien. */
    public static function listForBoard(int $boardId, int $limit = 50): array
    {
        return array_map([self::class, 'present'], Database::fetchAll(
            'SELECT a.*, u.name AS user_name, u.avatar_initials, u.avatar_color, u.avatar_path, b.title AS board_title, b.slug AS board_slug
             FROM `' . self::tableName() . '` a
             LEFT JOIN `' . User::tableName() . '` u ON u.id = a.user_id
             LEFT JOIN `' . Board::tableName() . '` b ON b.id = a.board_id
             WHERE a.board_id = :b
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT ' . max(1, min($limit, 200)),
            ['b' => $boardId]
        ));
    }

    /** Activité d'une carte (panneau « Activité » de la modale). */
    public static function listForCard(int $cardId, int $limit = 30): array
    {
        return array_map([self::class, 'present'], Database::fetchAll(
            'SELECT a.*, u.name AS user_name, u.avatar_initials, u.avatar_color, u.avatar_path
             FROM `' . self::tableName() . '` a
             LEFT JOIN `' . User::tableName() . '` u ON u.id = a.user_id
             WHERE a.card_id = :c
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT ' . max(1, min($limit, 100)),
            ['c' => $cardId]
        ));
    }

    /** Activité récente de tous les tableaux accessibles (tableau de bord). */
    public static function recentFor(array $user, int $limit = 20): array
    {
        $params = [];
        $sql = 'SELECT a.*, u.name AS user_name, u.avatar_initials, u.avatar_color, u.avatar_path, b.title AS board_title, b.slug AS board_slug
                FROM `' . self::tableName() . '` a
                LEFT JOIN `' . User::tableName() . '` u ON u.id = a.user_id
                LEFT JOIN `' . Board::tableName() . '` b ON b.id = a.board_id
                WHERE 1';
        if ($user['role'] !== User::ROLE_ADMIN) {
            $sql .= ' AND (a.board_id IS NULL OR a.board_id IN (
                        SELECT board_id FROM `' . BoardMember::tableName() . '` WHERE user_id = :uid))';
            $params['uid'] = (int) $user['id'];
        }
        $sql .= ' ORDER BY a.created_at DESC, a.id DESC LIMIT ' . max(1, min($limit, 100));

        return array_map([self::class, 'present'], Database::fetchAll($sql, $params));
    }

    public static function present(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['board_id'] = $row['board_id'] !== null ? (int) $row['board_id'] : null;
        $row['card_id'] = $row['card_id'] !== null ? (int) $row['card_id'] : null;
        $row['user_id'] = $row['user_id'] !== null ? (int) $row['user_id'] : null;
        $row['user_name'] = (string) ($row['user_name'] ?? 'Système');
        $row['initials'] = (string) ($row['avatar_initials'] ?: \App\Support\Avatar::initials($row['user_name']));
        $row['color'] = (string) ($row['avatar_color'] ?: \App\Support\Avatar::color($row['user_name']));
        $row['avatar_url'] = \App\Support\AvatarImage::url($row['avatar_path'] ?? null);
        unset($row['avatar_path']);
        $row['meta'] = isset($row['meta']) && $row['meta'] !== null ? json_decode((string) $row['meta'], true) : null;
        return $row;
    }
}
