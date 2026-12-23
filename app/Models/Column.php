<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Colonne d'un tableau Kanban. */
final class Column extends Model
{
    protected static string $table = 'columns';
    protected static array $fillable = ['board_id', 'title', 'color', 'position', 'wip_limit', 'created_at', 'updated_at'];

    public static function listForBoard(int $boardId): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM `' . self::tableName() . '` WHERE board_id = :b ORDER BY position ASC, id ASC',
            ['b' => $boardId]
        );
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['board_id'] = (int) $row['board_id'];
            $row['position'] = (int) $row['position'];
            $row['wip_limit'] = $row['wip_limit'] !== null ? (int) $row['wip_limit'] : null;
        }
        return $rows;
    }

    public static function nextPosition(int $boardId): int
    {
        return (int) Database::fetchColumn(
            'SELECT COALESCE(MAX(position), -1) + 1 FROM `' . self::tableName() . '` WHERE board_id = :b',
            ['b' => $boardId]
        );
    }

    public static function reorder(int $boardId, array $orderedIds): void
    {
        Database::transaction(function () use ($boardId, $orderedIds): void {
            $position = 0;
            foreach ($orderedIds as $id) {
                Database::update(
                    self::tableName(),
                    ['position' => $position++, 'updated_at' => now()],
                    'id = :id AND board_id = :b',
                    ['id' => (int) $id, 'b' => $boardId]
                );
            }
        });
    }

    public static function belongsTo(int $columnId, int $boardId): bool
    {
        return (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM `' . self::tableName() . '` WHERE id = :id AND board_id = :b',
            ['id' => $columnId, 'b' => $boardId]
        ) > 0;
    }

    public static function boardIdOf(int $columnId): ?int
    {
        $value = Database::fetchColumn(
            'SELECT board_id FROM `' . self::tableName() . '` WHERE id = :id',
            ['id' => $columnId]
        );
        return is_numeric($value) ? (int) $value : null;
    }

    public static function titlesOf(int $boardId): array
    {
        $rows = Database::fetchAll(
            'SELECT title FROM `' . self::tableName() . '` WHERE board_id = :b ORDER BY position ASC',
            ['b' => $boardId]
        );
        return array_map(static fn(array $row): string => (string) $row['title'], $rows);
    }

    public static function cardCount(int $columnId): int
    {
        return (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM `' . Card::tableName() . '` WHERE column_id = :c AND archived_at IS NULL',
            ['c' => $columnId]
        );
    }

    public static function allCardCount(int $columnId): int
    {
        return (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM `' . Card::tableName() . '` WHERE column_id = :c',
            ['c' => $columnId]
        );
    }
}
