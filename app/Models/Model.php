<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Modèle de base : couche active minimale au-dessus de PDO.
 * Volontairement simple (pas d'ORM) pour rester lisible et rapide sur un
 * hébergement mutualisé.
 */
abstract class Model
{
    /** Nom logique de la table (sans préfixe). */
    protected static string $table = '';

    /** Colonnes modifiables en masse (liste blanche anti mass-assignment). */
    protected static array $fillable = [];

    protected static string $primaryKey = 'id';

    public static function tableName(): string
    {
        return Database::table(static::$table);
    }

    public static function find(int $id): ?array
    {
        return Database::fetch(
            sprintf('SELECT * FROM `%s` WHERE `%s` = :id LIMIT 1', static::tableName(), static::$primaryKey),
            ['id' => $id]
        );
    }

    public static function findBy(string $column, mixed $value): ?array
    {
        return Database::fetch(
            sprintf('SELECT * FROM `%s` WHERE `%s` = :value LIMIT 1', static::tableName(), $column),
            ['value' => $value]
        );
    }

    public static function all(string $orderBy = 'id ASC', int $limit = 500): array
    {
        return Database::fetchAll(
            sprintf('SELECT * FROM `%s` ORDER BY %s LIMIT %d', static::tableName(), $orderBy, $limit)
        );
    }

    public static function create(array $data): int
    {
        return Database::insert(static::tableName(), static::filter($data));
    }

    public static function modify(int $id, array $data): int
    {
        return Database::update(
            static::tableName(),
            static::filter($data),
            '`' . static::$primaryKey . '` = :id',
            ['id' => $id]
        );
    }

    public static function remove(int $id): int
    {
        return Database::delete(
            static::tableName(),
            '`' . static::$primaryKey . '` = :id',
            ['id' => $id]
        );
    }

    public static function count(string $where = '1', array $params = []): int
    {
        return (int) Database::fetchColumn(
            sprintf('SELECT COUNT(*) FROM `%s` WHERE %s', static::tableName(), $where),
            $params
        );
    }

    protected static function filter(array $data): array
    {
        return static::$fillable === [] ? $data : array_intersect_key($data, array_flip(static::$fillable));
    }
}
