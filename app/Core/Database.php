<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

/**
 * Connexion PDO unique et helpers de requêtes préparées.
 *
 * Toutes les requêtes passent par run() : la concaténation de valeurs dans le
 * SQL est exclue par construction, ce qui élimine l'injection SQL.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connect(array $cfg): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'] ?? 'localhost',
            (int) ($cfg['port'] ?? 3306),
            $cfg['database'] ?? '',
            $cfg['charset'] ?? 'utf8mb4'
        );
        try {
            self::$pdo = new PDO($dsn, (string) ($cfg['username'] ?? ''), (string) ($cfg['password'] ?? ''), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ]);
            self::$pdo->exec("SET NAMES " . ($cfg['charset'] ?? 'utf8mb4'));
            self::$pdo->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
        } catch (PDOException $e) {
            throw new \RuntimeException('Connexion MySQL impossible : ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
        return self::$pdo;
    }

    public static function pdo(): PDO
    {
        if (!self::$pdo instanceof PDO) {
            self::$pdo = self::connect((array) Config::get('db', []));
        }
        return self::$pdo;
    }

    /** Utilisé par l'installateur pour tester d'autres identifiants. */
    public static function reset(?PDO $pdo = null): void
    {
        self::$pdo = $pdo;
    }

    public static function run(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function fetch(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function fetchColumn(string $sql, array $params = []): mixed
    {
        $value = self::run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    public static function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $marks = array_map(static fn(string $c): string => ':' . $c, $columns);
        $sql = sprintf(
            'INSERT INTO `%s` (`%s`) VALUES (%s)',
            self::table($table),
            implode('`, `', $columns),
            implode(', ', $marks)
        );
        self::run($sql, $data);
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $params = []): int
    {
        $sets = [];
        $bind = [];
        foreach ($data as $column => $value) {
            $sets[] = "`$column` = :set_$column";
            $bind['set_' . $column] = $value;
        }
        foreach ($params as $key => $value) {
            $bind[$key] = $value;
        }
        return self::run(
            sprintf('UPDATE `%s` SET %s WHERE %s', self::table($table), implode(', ', $sets), $where),
            $bind
        )->rowCount();
    }

    public static function delete(string $table, string $where, array $params = []): int
    {
        return self::run(sprintf('DELETE FROM `%s` WHERE %s', self::table($table), $where), $params)->rowCount();
    }

    /** Applique le préfixe de tables éventuel. */
    public static function table(string $name): string
    {
        $prefix = (string) Config::get('db.prefix', '');
        return $prefix === '' || str_starts_with($name, $prefix) ? $name : $prefix . $name;
    }

    public static function begin(): void
    {
        if (!self::pdo()->inTransaction()) {
            self::pdo()->beginTransaction();
        }
    }

    public static function commit(): void
    {
        if (self::pdo()->inTransaction()) {
            self::pdo()->commit();
        }
    }

    public static function rollback(): void
    {
        if (self::pdo()->inTransaction()) {
            self::pdo()->rollBack();
        }
    }

    /** Exécute une closure dans une transaction, avec rollback automatique. */
    public static function transaction(callable $fn): mixed
    {
        if (self::pdo()->inTransaction()) {
            return $fn();
        }
        self::begin();
        try {
            $result = $fn();
            self::commit();
            return $result;
        } catch (\Throwable $e) {
            self::rollback();
            throw $e;
        }
    }

    /** Exécute un fichier .sql découpé sur les points-virgules. */
    public static function runSqlFile(string $file): int
    {
        if (!is_file($file)) {
            throw new \RuntimeException("Fichier SQL introuvable : $file");
        }
        $sql = (string) file_get_contents($file);
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
        $statements = array_filter(
            array_map('trim', explode(";\n", $sql . "\n")),
            static fn(string $s): bool => $s !== '' && $s !== ';'
        );
        $count = 0;
        foreach ($statements as $statement) {
            self::pdo()->exec(rtrim($statement, ';'));
            $count++;
        }
        return $count;
    }
}
