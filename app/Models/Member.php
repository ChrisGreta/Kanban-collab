<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Support\Avatar;
use App\Support\AvatarImage;

/**
 * Membre d'équipe : entité légère propre à un tableau, avec avatar facultatif.
 */
final class Member extends Model
{
    protected static string $table = 'team_members';
    protected static array $fillable = ['board_id', 'user_id', 'name', 'initials', 'color', 'avatar_path', 'email', 'created_by', 'created_at'];

    public static function listForBoard(int $boardId): array
    {
        $rows = Database::fetchAll(
            'SELECT m.id, m.board_id, m.name, m.initials, m.color, COALESCE(u.avatar_path, m.avatar_path) AS avatar_path,
                    m.email, m.created_by, m.created_at,
                    (m.user_id IS NOT NULL) AS is_contributor,
                    (SELECT COUNT(*) FROM `' . Card::tableName() . '` c
                          INNER JOIN `' . Database::table('card_members') . '` cm ON cm.card_id = c.id
                          WHERE cm.member_id = m.id AND c.archived_at IS NULL) AS card_count,
                    l.member_id IS NOT NULL AS has_view_link,
                    l.token_cipher IS NOT NULL AS view_link_recoverable
             FROM `' . self::tableName() . '` m
             LEFT JOIN `' . User::tableName() . '` u ON u.id = m.user_id
             LEFT JOIN `' . MemberViewLink::tableName() . '` l ON l.member_id = m.id
             WHERE m.board_id = :b
             ORDER BY m.name ASC',
            ['b' => $boardId]
        );
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['board_id'] = (int) $row['board_id'];
            $row['card_count'] = (int) $row['card_count'];
            $row['has_view_link'] = (bool) $row['has_view_link'];
            $row['view_link_recoverable'] = (bool) $row['view_link_recoverable'];
            $row['is_contributor'] = (bool) $row['is_contributor'];
            $row = self::present($row);
        }
        return $rows;
    }

    /** Crée un membre en calculant initiales et couleur depuis le nom. */
    public static function addWithAvatar(int $boardId, string $name, ?string $email, int $createdBy): array
    {
        $name = trim($name);
        $id = self::create([
            'board_id'   => $boardId,
            'name'       => $name,
            'initials'   => Avatar::initials($name),
            'color'      => Avatar::color($name),
            'email'      => $email,
            'created_by' => $createdBy,
            'created_at' => now(),
        ]);
        return self::present(self::find($id) ?? []);
    }

    public static function present(array $member): array
    {
        if ($member === []) {
            return [];
        }
        $member['avatar_url'] = AvatarImage::url($member['avatar_path'] ?? null);
        unset($member['avatar_path']);
        return $member;
    }

    public static function syncContributor(int $boardId, int $userId): void
    {
        $user = Database::fetch(
            'SELECT id, name, email, avatar_initials, avatar_color
             FROM `' . User::tableName() . '` WHERE id = :id AND role = :role',
            ['id' => $userId, 'role' => User::ROLE_CONTRIBUTOR]
        );
        if ($user === null) {
            throw new \RuntimeException('Le compte contributeur est introuvable.');
        }

        $member = Database::fetch(
            'SELECT id FROM `' . self::tableName() . '` WHERE board_id = :board AND user_id = :user',
            ['board' => $boardId, 'user' => $userId]
        );
        $data = [
            'name'     => $user['name'],
            'initials' => $user['avatar_initials'] ?: Avatar::initials((string) $user['name']),
            'color'    => $user['avatar_color'] ?: Avatar::color((string) $user['name']),
            'email'    => $user['email'],
        ];
        if ($member !== null) {
            self::modify((int) $member['id'], $data);
            return;
        }

        $matchingMembers = Database::fetchAll(
            'SELECT id FROM `' . self::tableName() . '`
             WHERE board_id = :board AND user_id IS NULL AND LOWER(name) = LOWER(:name)
             LIMIT 2',
            ['board' => $boardId, 'name' => $user['name']]
        );
        if (count($matchingMembers) === 1) {
            self::modify((int) $matchingMembers[0]['id'], $data + ['user_id' => $userId]);
            return;
        }

        self::create($data + [
            'board_id'   => $boardId,
            'user_id'    => $userId,
            'created_at' => now(),
        ]);
    }

    public static function removeContributor(int $boardId, int $userId): void
    {
        $memberId = Database::fetchColumn(
            'SELECT id FROM `' . self::tableName() . '` WHERE board_id = :board AND user_id = :user',
            ['board' => $boardId, 'user' => $userId]
        );
        if (is_numeric($memberId)) {
            self::modify((int) $memberId, ['user_id' => null]);
        }
    }

    /** Membre du tableau désigné par son nom ; null si absent ou ambigu. */
    public static function findByName(int $boardId, string $name): ?array
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }
        $rows = Database::fetchAll(
            'SELECT * FROM `' . self::tableName() . '`
             WHERE board_id = :b AND LOWER(name) = LOWER(:n)
             LIMIT 2',
            ['b' => $boardId, 'n' => $name]
        );
        return count($rows) === 1 ? $rows[0] : null;
    }

    public static function belongsTo(int $memberId, int $boardId): bool
    {
        return (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM `' . self::tableName() . '` WHERE id = :id AND board_id = :b',
            ['id' => $memberId, 'b' => $boardId]
        ) > 0;
    }

    public static function boardIdOf(int $memberId): ?int
    {
        $value = Database::fetchColumn('SELECT board_id FROM `' . self::tableName() . '` WHERE id = :id', ['id' => $memberId]);
        return is_numeric($value) ? (int) $value : null;
    }

    public static function countForBoard(int $boardId): int
    {
        return self::count('board_id = :b', ['b' => $boardId]);
    }

    public static function remove(int $id): int
    {
        $member = self::find($id);
        $removed = parent::remove($id);
        if ($removed > 0) {
            AvatarImage::delete($member['avatar_path'] ?? null);
        }
        return $removed;
    }
}
