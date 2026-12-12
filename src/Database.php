<?php

declare(strict_types=1);

namespace SmartSetter;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Thin PDO wrapper. All queries in the app are prepared statements and are
 * written to run unchanged on SQLite and PostgreSQL.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function driver(): string
    {
        $driver = strtolower(Env::get('DB_DRIVER', 'sqlite') ?? 'sqlite');
        if ($driver === 'postgres' || $driver === 'postgresql') {
            $driver = 'pgsql';
        }
        if (!in_array($driver, ['sqlite', 'pgsql'], true)) {
            throw new RuntimeException("Unsupported DB_DRIVER '{$driver}'. Use 'sqlite' or 'pgsql'.");
        }
        return $driver;
    }

    public static function pdo(): PDO
    {
        return self::$pdo ??= self::connect();
    }

    public static function reset(): void
    {
        self::$pdo = null;
    }

    private static function connect(): PDO
    {
        $driver = self::driver();
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];

        try {
            if ($driver === 'sqlite') {
                $path = Env::get('SQLITE_PATH', 'storage/smart_setter.sqlite') ?? 'storage/smart_setter.sqlite';
                if (!self::isAbsolute($path)) {
                    $path = ROOT_PATH . '/' . $path;
                }
                $dir = dirname($path);
                if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                    throw new RuntimeException("Cannot create directory {$dir}");
                }
                $pdo = new PDO('sqlite:' . $path, null, null, $options);
                $pdo->exec('PRAGMA foreign_keys = ON');
                return $pdo;
            }

            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
                Env::get('DB_HOST', '127.0.0.1'),
                Env::get('DB_PORT', '5432'),
                Env::get('DB_NAME', 'smart_setter'),
                Env::get('DB_SSLMODE', 'prefer')
            );
            return new PDO($dsn, Env::get('DB_USER', 'postgres'), Env::get('DB_PASSWORD', ''), $options);
        } catch (PDOException $e) {
            throw new RuntimeException(
                "Could not connect to the {$driver} database: " . $e->getMessage()
                . ' (check your .env settings)',
                0,
                $e
            );
        }
    }

    private static function isAbsolute(string $path): bool
    {
        return str_starts_with($path, '/') || (bool) preg_match('/^[A-Za-z]:[\\\\\/]/', $path);
    }

    /** @param array<int|string,mixed> $params */
    private static function statement(string $sql, array $params): \PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $i = 1;
        foreach ($params as $key => $value) {
            $name = is_int($key) ? $i++ : $key;
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_INT,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $stmt->bindValue($name, is_bool($value) ? (int) $value : $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    /** @return list<array<string,mixed>> */
    public static function all(string $sql, array $params = []): array
    {
        return self::statement($sql, $params)->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::statement($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $value = self::statement($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /** Runs INSERT/UPDATE/DELETE and returns the affected row count. */
    public static function run(string $sql, array $params = []): int
    {
        return self::statement($sql, $params)->rowCount();
    }

    /** INSERT into a table with an integer "id" primary key; returns the new id. */
    public static function insert(string $sql, array $params = []): int
    {
        if (self::driver() === 'pgsql') {
            return (int) self::value($sql . ' RETURNING id', $params);
        }
        self::statement($sql, $params);
        return (int) self::pdo()->lastInsertId();
    }

    /**
     * @template T
     * @param callable():T $fn
     * @return T
     */
    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) {
            return $fn(); // already inside a transaction: join it
        }
        $pdo->beginTransaction();
        try {
            $result = $fn();
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
