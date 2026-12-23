<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Étiquette personnalisable (nom + couleur), propre à un tableau. */
final class Label extends Model
{
    protected static string $table = 'labels';
    protected static array $fillable = ['board_id', 'name', 'color', 'created_at'];

    public static function listForBoard(int $boardId): array
    {
        $rows = Database::fetchAll(
            'SELECT l.*, (SELECT COUNT(*) FROM `' . Database::table('card_labels') . '` cl WHERE cl.label_id = l.id) AS usage_count
             FROM `' . self::tableName() . '` l
             WHERE l.board_id = :b
             ORDER BY l.name ASC',
            ['b' => $boardId]
        );
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['board_id'] = (int) $row['board_id'];
            $row['usage_count'] = (int) $row['usage_count'];
        }
        return $rows;
    }

    public static function nameExists(int $boardId, string $name, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM `' . self::tableName() . '` WHERE board_id = :b AND name = :name';
        $params = ['b' => $boardId, 'name' => $name];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exceptId;
        }
        return (int) Database::fetchColumn($sql, $params) > 0;
    }

    public static function belongsTo(int $labelId, int $boardId): bool
    {
        return (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM `' . self::tableName() . '` WHERE id = :id AND board_id = :b',
            ['id' => $labelId, 'b' => $boardId]
        ) > 0;
    }

    public static function boardIdOf(int $labelId): ?int
    {
        $value = Database::fetchColumn('SELECT board_id FROM `' . self::tableName() . '` WHERE id = :id', ['id' => $labelId]);
        return is_numeric($value) ? (int) $value : null;
    }
}
