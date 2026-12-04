<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * In-process memoized wrapper around Schema::hasTable() and Schema::hasColumn()
 * keyed by connection name and active physical database name to eliminate
 * redundant INFORMATION_SCHEMA queries on hot request paths.
 */
final class SchemaCache
{
    /** @var array<string, bool> */
    private static array $tables = [];

    /** @var array<string, bool> */
    private static array $columns = [];

    public static function hasTable(string $table, ?string $connection = null): bool
    {
        $key = self::buildKey($connection, $table);

        if (array_key_exists($key, self::$tables)) {
            return self::$tables[$key];
        }

        $exists = Schema::connection($connection)->hasTable($table);
        if ($exists || ! app()->runningUnitTests()) {
            self::$tables[$key] = $exists;
        }

        return $exists;
    }

    public static function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        $key = self::buildKey($connection, "{$table}.{$column}");

        if (array_key_exists($key, self::$columns)) {
            return self::$columns[$key];
        }

        $exists = Schema::connection($connection)->hasColumn($table, $column);
        if ($exists || ! app()->runningUnitTests()) {
            self::$columns[$key] = $exists;
        }

        return $exists;
    }

    public static function reset(): void
    {
        self::$tables = [];
        self::$columns = [];
    }

    private static function buildKey(?string $connection, string $target): string
    {
        $connName = $connection ?: (string) config('database.default', 'default');
        $dbName = (string) config("database.connections.{$connName}.database", $connName);

        return "{$connName}:{$dbName}:{$target}";
    }
}
