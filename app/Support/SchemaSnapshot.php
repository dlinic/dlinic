<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Connection;

/**
 * A database's columns and foreign keys, read once. On MySQL / MariaDB a per-table
 * hasColumn() / getForeignKeys() is a slow information_schema lookup, and walking every
 * table with them (clinic deletion and purge checks) took hundreds of them. Here it is two
 * queries. Other databases (SQLite in tests) use the schema builder per table, as before.
 */
final class SchemaSnapshot
{
    /** @var array<string, array<string, true>>|null */
    private ?array $columns = null;

    /** @var array<string, list<array{columns: list<string>, foreign_table: string, foreign_columns: list<string>}>>|null */
    private ?array $foreignKeys = null;

    private function __construct(private readonly Connection $db)
    {
        if (! in_array($db->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $prefix = $db->getTablePrefix();
        $strip = static fn (string $name): string => $prefix !== '' && str_starts_with($name, $prefix) ? substr($name, strlen($prefix)) : $name;

        $this->columns = [];
        foreach ($db->select('select table_name as t, column_name as c from information_schema.columns where table_schema = database()') as $row) {
            $this->columns[$strip((string) $row->t)][strtolower((string) $row->c)] = true;
        }

        $keys = [];
        foreach ($db->select('select table_name as t, constraint_name as k, column_name as c, referenced_table_name as rt, referenced_column_name as rc
                from information_schema.key_column_usage
                where table_schema = database() and referenced_table_name is not null
                order by table_name, constraint_name, ordinal_position') as $row) {
            $table = $strip((string) $row->t);
            $keys[$table][(string) $row->k]['columns'][] = (string) $row->c;
            $keys[$table][(string) $row->k]['foreign_table'] = $strip((string) $row->rt);
            $keys[$table][(string) $row->k]['foreign_columns'][] = (string) $row->rc;
        }
        $this->foreignKeys = array_map('array_values', $keys);
    }

    public static function of(Connection $db): self
    {
        return new self($db);
    }

    public function hasColumn(string $table, string $column): bool
    {
        return $this->columns !== null
            ? isset($this->columns[$table][strtolower($column)])
            : $this->db->getSchemaBuilder()->hasColumn($table, $column);
    }

    /** @return list<array{columns: list<string>, foreign_table: string, foreign_columns: list<string>}> */
    public function foreignKeys(string $table): array
    {
        return $this->foreignKeys !== null
            ? ($this->foreignKeys[$table] ?? [])
            : $this->db->getSchemaBuilder()->getForeignKeys($table);
    }
}
