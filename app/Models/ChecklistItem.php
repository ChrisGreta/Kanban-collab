<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Élément de checklist (sous-tâche) d'une carte. */
final class ChecklistItem extends Model
{
    protected static string $table = 'checklist_items';
    protected static array $fillable = ['card_id', 'content', 'is_done', 'position', 'created_at'];

    public static function listForCard(int $cardId): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM `' . self::tableName() . '` WHERE card_id = :id ORDER BY position ASC, id ASC',
            ['id' => $cardId]
        );
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['card_id'] = (int) $row['card_id'];
            $row['is_done'] = (int) $row['is_done'];
            $row['position'] = (int) $row['position'];
        }
        return $rows;
    }

    public static function cardIdOf(int $itemId): ?int
    {
        $value = Database::fetchColumn('SELECT card_id FROM `' . self::tableName() . '` WHERE id = :id', ['id' => $itemId]);
        return is_numeric($value) ? (int) $value : null;
    }

    public static function add(int $cardId, string $content): array
    {
        $position = (int) Database::fetchColumn(
            'SELECT COALESCE(MAX(position), -1) + 1 FROM `' . self::tableName() . '` WHERE card_id = :id',
            ['id' => $cardId]
        );
        $id = self::create([
            'card_id'    => $cardId,
            'content'    => $content,
            'is_done'    => 0,
            'position'   => $position,
            'created_at' => now(),
        ]);
        return self::find($id) ?? [];
    }

    /** Réordonne tous les éléments d'une carte sans en omettre ni en répéter. */
    public static function reorderForCard(int $cardId, array $orderedIds): void
    {
        $currentIds = array_map(
            static fn(array $row): int => (int) $row['id'],
            Database::fetchAll(
                'SELECT id FROM `' . self::tableName() . '` WHERE card_id = :id ORDER BY position ASC, id ASC',
                ['id' => $cardId]
            )
        );
        $providedIds = array_map('intval', $orderedIds);
        $expected = $currentIds;
        $provided = $providedIds;
        sort($expected);
        sort($provided);

        if (count($providedIds) !== count(array_unique($providedIds)) || $provided !== $expected) {
            throw \App\Core\HttpException::unprocessable('L’ordre doit contenir exactement les sous-tâches de cette carte.');
        }

        Database::transaction(static function () use ($cardId, $orderedIds): void {
            foreach (array_values($orderedIds) as $position => $itemId) {
                Database::update(
                    self::tableName(),
                    ['position' => $position],
                    'id = :id AND card_id = :card',
                    ['id' => (int) $itemId, 'card' => $cardId]
                );
            }
        });
    }

    /** Progression de la checklist d'une carte : [fait, total]. */
    public static function progress(int $cardId): array
    {
        $row = Database::fetch(
            'SELECT COUNT(*) AS total, COALESCE(SUM(is_done), 0) AS done FROM `' . self::tableName() . '` WHERE card_id = :id',
            ['id' => $cardId]
        );
        return [(int) ($row['done'] ?? 0), (int) ($row['total'] ?? 0)];
    }
}
