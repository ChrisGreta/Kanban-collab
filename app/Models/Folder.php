<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Dossier / projet regroupant des tableaux (ex. « Projets Clients »). */
final class Folder extends Model
{
    protected static string $table = 'folders';
    protected static array $fillable = ['name', 'slug', 'color', 'position', 'owner_id', 'created_at', 'updated_at'];

    /** Dossiers visibles : tous pour un admin, sinon ceux portant un tableau accessible. */
    public static function listFor(array $user): array
    {
        if ($user['role'] === User::ROLE_ADMIN) {
            $rows = Database::fetchAll(
                'SELECT f.*, (SELECT COUNT(*) FROM `' . Board::tableName() . '` b WHERE b.folder_id = f.id AND b.is_archived = 0) AS board_count
                 FROM `' . self::tableName() . '` f
                 ORDER BY f.position ASC, f.name ASC'
            );
        } else {
            $rows = Database::fetchAll(
                'SELECT DISTINCT f.*, (SELECT COUNT(*) FROM `' . Board::tableName() . '` b2
                        INNER JOIN `' . BoardMember::tableName() . '` bm2 ON bm2.board_id = b2.id
                        WHERE b2.folder_id = f.id AND b2.is_archived = 0 AND bm2.user_id = :uid2) AS board_count
                 FROM `' . self::tableName() . '` f
                 INNER JOIN `' . Board::tableName() . '` b ON b.folder_id = f.id AND b.is_archived = 0
                 INNER JOIN `' . BoardMember::tableName() . '` bm ON bm.board_id = b.id
                 WHERE bm.user_id = :uid
                 ORDER BY f.position ASC, f.name ASC',
                ['uid' => (int) $user['id'], 'uid2' => (int) $user['id']]
            );
        }
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['position'] = (int) $row['position'];
            $row['board_count'] = (int) $row['board_count'];
        }
        return $rows;
    }

    public static function isVisibleTo(int $folderId, array $user): bool
    {
        if ($user['role'] === User::ROLE_ADMIN) {
            return self::find($folderId) !== null;
        }
        return (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM `' . Board::tableName() . '` b
             INNER JOIN `' . BoardMember::tableName() . '` bm ON bm.board_id = b.id
             WHERE b.folder_id = :fid AND bm.user_id = :uid',
            ['fid' => $folderId, 'uid' => (int) $user['id']]
        ) > 0;
    }

    public static function nextPosition(): int
    {
        return (int) Database::fetchColumn('SELECT COALESCE(MAX(position), -1) + 1 FROM `' . self::tableName() . '`');
    }

    public static function generateSlug(string $name, ?int $exceptId = null): string
    {
        $base = \App\Support\Str::limit(slugify($name), 40) ?: 'dossier';
        $candidate = $base;
        $i = 1;
        while (self::slugExists($candidate, $exceptId)) {
            $candidate = $base . '-' . (++$i);
        }
        return $candidate;
    }

    public static function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM `' . self::tableName() . '` WHERE slug = :slug';
        $params = ['slug' => $slug];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exceptId;
        }
        return (int) Database::fetchColumn($sql, $params) > 0;
    }

    public static function boardsCount(int $folderId): int
    {
        return (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM `' . Board::tableName() . '` WHERE folder_id = :fid',
            ['fid' => $folderId]
        );
    }
}
