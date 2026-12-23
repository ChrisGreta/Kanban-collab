<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Support\Avatar;

/** Commentaire attaché à une carte. */
final class Comment extends Model
{
    protected static string $table = 'comments';
    protected static array $fillable = ['card_id', 'user_id', 'member_author_id', 'member_author_name', 'content', 'created_at', 'updated_at'];

    public static function listForCard(int $cardId): array
    {
        $rows = Database::fetchAll(
            'SELECT c.*, COALESCE(u.name, c.member_author_name) AS author_name,
                    COALESCE(u.avatar_initials, m.initials) AS avatar_initials,
                    COALESCE(u.avatar_color, m.color) AS avatar_color,
                    COALESCE(u.avatar_path, m.avatar_path) AS avatar_path
             FROM `' . self::tableName() . '` c
             LEFT JOIN `' . User::tableName() . '` u ON u.id = c.user_id
             LEFT JOIN `' . Member::tableName() . '` m ON m.id = c.member_author_id
             WHERE c.card_id = :id
             ORDER BY c.created_at ASC',
            ['id' => $cardId]
        );
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['card_id'] = (int) $row['card_id'];
            $row['user_id'] = $row['user_id'] !== null ? (int) $row['user_id'] : null;
            $row['author_name'] = (string) ($row['author_name'] ?? 'Utilisateur supprimé');
            $row['initials'] = (string) ($row['avatar_initials'] ?: Avatar::initials($row['author_name']));
            $row['color'] = (string) ($row['avatar_color'] ?: Avatar::color($row['author_name']));
            $row['avatar_url'] = \App\Support\AvatarImage::url($row['avatar_path'] ?? null);
            unset($row['avatar_path']);
        }
        return $rows;
    }

    public static function countForCard(int $cardId): int
    {
        return (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM `' . self::tableName() . '` WHERE card_id = :id',
            ['id' => $cardId]
        );
    }

    public static function add(int $cardId, int $userId, string $content): array
    {
        $id = self::create([
            'card_id'    => $cardId,
            'user_id'    => $userId,
            'content'    => $content,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $list = self::listForCard($cardId);
        foreach ($list as $comment) {
            if ($comment['id'] === $id) {
                return $comment;
            }
        }
        return $list[count($list) - 1] ?? [];
    }

    /** Vérifie que l'auteur du commentaire (ou un admin) peut le supprimer. */
    public static function canDelete(array $comment, array $user): bool
    {
        return $user['role'] === User::ROLE_ADMIN || (int) $comment['user_id'] === (int) $user['id'];
    }
}
