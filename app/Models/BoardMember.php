<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\HttpException;

/** Lien utilisateur <-> tableau, avec rôle (admin ou contributor). */
final class BoardMember extends Model
{
    protected static string $table = 'board_members';
    protected static array $fillable = ['board_id', 'user_id', 'role', 'created_at'];

    public static function add(int $boardId, int $userId, string $role = 'contributor'): int
    {
        $add = static function () use ($boardId, $userId, $role): int {
            Database::fetch('SELECT id FROM `' . Board::tableName() . '` WHERE id = :id FOR UPDATE', ['id' => $boardId]);
            $user = Database::fetch('SELECT id, role FROM `' . User::tableName() . '` WHERE id = :id FOR UPDATE', ['id' => $userId]);
            if ($user === null) {
                throw HttpException::notFound('Utilisateur introuvable.');
            }

            $existing = Database::fetch(
                'SELECT id FROM `' . self::tableName() . '` WHERE board_id = :b AND user_id = :u LIMIT 1',
                ['b' => $boardId, 'u' => $userId]
            );
            if ($existing !== null) {
                self::modify((int) $existing['id'], ['role' => $role]);
                if ($user['role'] === User::ROLE_CONTRIBUTOR) {
                    Member::syncContributor($boardId, $userId);
                }
                return (int) $existing['id'];
            }

            if (User::isBoundToBoard((string) $user['role'])) {
                $otherBoards = Database::fetch(
                    'SELECT id FROM `' . self::tableName() . '` WHERE user_id = :u LIMIT 1 FOR UPDATE',
                    ['u' => $userId]
                );
                if ($otherBoards !== null) {
                    throw new HttpException(409, 'Cet utilisateur appartient déjà à un autre tableau.');
                }
            }
            $membershipId = self::create([
                'board_id'   => $boardId,
                'user_id'    => $userId,
                'role'       => $role,
                'created_at' => now(),
            ]);
            if ($user['role'] === User::ROLE_CONTRIBUTOR) {
                Member::syncContributor($boardId, $userId);
            }
            return $membershipId;
        };

        return Database::pdo()->inTransaction() ? $add() : Database::transaction($add);
    }

    public static function isMember(int $boardId, int $userId): bool
    {
        return (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM `' . self::tableName() . '` WHERE board_id = :b AND user_id = :u',
            ['b' => $boardId, 'u' => $userId]
        ) > 0;
    }

    public static function roleOf(int $boardId, int $userId): ?string
    {
        $role = Database::fetchColumn(
            'SELECT role FROM `' . self::tableName() . '` WHERE board_id = :b AND user_id = :u',
            ['b' => $boardId, 'u' => $userId]
        );
        return is_string($role) ? $role : null;
    }

    public static function listForBoard(int $boardId): array
    {
        $rows = Database::fetchAll(
            'SELECT bm.id, bm.role, bm.user_id, bm.created_at, u.name, u.email,
                    u.avatar_initials, u.avatar_color, u.avatar_path
             FROM `' . self::tableName() . '` bm
             INNER JOIN `' . User::tableName() . '` u ON u.id = bm.user_id
             WHERE bm.board_id = :b
             ORDER BY FIELD(bm.role, \'admin\', \'contributor\'), u.name ASC',
            ['b' => $boardId]
        );
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['user_id'] = (int) $row['user_id'];
            $row['initials'] = (string) ($row['avatar_initials'] ?: \App\Support\Avatar::initials((string) $row['name']));
            $row['color'] = (string) ($row['avatar_color'] ?: \App\Support\Avatar::color((string) $row['name']));
            $row['avatar_url'] = \App\Support\AvatarImage::url($row['avatar_path'] ?? null);
            unset($row['avatar_path']);
        }
        return $rows;
    }

    public static function removeMember(int $boardId, int $userId): int
    {
        return Database::transaction(static function () use ($boardId, $userId): int {
            $removed = Database::delete(
                self::tableName(),
                'board_id = :b AND user_id = :u',
                ['b' => $boardId, 'u' => $userId]
            );
            Member::removeContributor($boardId, $userId);
            return $removed;
        });
    }

    public static function boardsOf(int $userId): array
    {
        return Database::fetchAll(
            'SELECT b.* FROM `' . Board::tableName() . '` b
             INNER JOIN `' . self::tableName() . '` bm ON bm.board_id = b.id
             WHERE bm.user_id = :u AND b.is_archived = 0
             ORDER BY b.title ASC',
            ['u' => $userId]
        );
    }
}
