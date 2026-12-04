<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/** Adds named, non-unique indexes without duplicating an existing left prefix. */
abstract class PerformanceIndexMigration extends Migration
{
    /** @return array<string, array<string, list<string>>> table => index name => columns */
    abstract protected function indexes(): array;

    protected function schema(): Builder
    {
        return Schema::connection($this->getConnection());
    }

    public function up(): void
    {
        $schema = $this->schema();
        // A pre-existing index with one of our reserved names cannot safely be
        // attributed to this migration when rolling back. Abort before any DDL.
        foreach ($this->indexes() as $table => $definitions) {
            if (! $schema->hasTable($table)) {
                continue;
            }
            $existingNames = array_column($schema->getIndexes($table), 'name');
            foreach ($definitions as $name => $columns) {
                if (! $schema->hasColumns($table, $columns)) {
                    throw new RuntimeException("Cannot add {$name}: required columns are missing from {$table}.");
                }
                if (in_array($name, $existingNames, true)) {
                    throw new RuntimeException("Index name {$name} already exists on {$table}; ownership cannot be verified.");
                }
            }
        }
        foreach ($this->indexes() as $table => $definitions) {
            if (! $schema->hasTable($table)) {
                continue;
            }
            foreach ($definitions as $name => $columns) {
                if (! $schema->hasColumns($table, $columns)) {
                    throw new RuntimeException("Cannot add {$name}: required columns are missing from {$table}.");
                }
                $covered = false;
                $before = $schema->getIndexes($table);
                foreach ($before as $existing) {
                    if ($existing['name'] === $name && $existing['columns'] !== $columns) {
                        throw new RuntimeException("Index name {$name} is already used for different columns.");
                    }
                    if (array_slice($existing['columns'], 0, count($columns)) === $columns
                        && $this->isUsablePrefix($schema, $table, $existing['name'], count($columns))) {
                        $covered = true;
                    }
                }
                if (! $covered) {
                    $schema->table($table, fn (Blueprint $blueprint) => $blueprint->index($columns, $name));
                    // MariaDB can silently discard an automatically created FK
                    // index once a new composite index covers the same columns.
                    // Recreate it so a rollback never removes the FK's support.
                    $afterNames = array_column($schema->getIndexes($table), 'name');
                    $foreignKeys = $schema->getForeignKeys($table);
                    foreach ($before as $old) {
                        if (in_array($old['name'], $afterNames, true)) {
                            continue;
                        }
                        $supportsForeignKey = str_ends_with($old['name'], '_foreign');
                        foreach ($foreignKeys as $foreignKey) {
                            $supportsForeignKey = $supportsForeignKey || $foreignKey['columns'] === $old['columns'];
                        }
                        if ($old['unique'] || $old['type'] !== 'btree' || ! $supportsForeignKey) {
                            throw new RuntimeException("Adding {$name} unexpectedly removed index {$old['name']} on {$table}.");
                        }
                        $schema->table($table, fn (Blueprint $blueprint) => $blueprint->index($old['columns'], $old['name']));
                    }
                }
            }
        }
    }

    private function isUsablePrefix(Builder $schema, string $table, string $index, int $count): bool
    {
        $connection = $schema->getConnection();
        $driver = $connection->getDriverName();
        if ($driver === 'mysql') {
            $parts = $connection->select(
                'SELECT SUB_PART, COLLATION, INDEX_TYPE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ? ORDER BY SEQ_IN_INDEX',
                [$connection->getDatabaseName(), $connection->getTablePrefix().$table, $index]
            );
            return count($parts) >= $count && collect(array_slice($parts, 0, $count))
                ->every(fn ($part): bool => $part->SUB_PART === null && $part->COLLATION === 'A' && strtoupper($part->INDEX_TYPE) === 'BTREE');
        }

        if ($driver === 'sqlite') {
            $wrap = fn (string $name): string => $connection->getQueryGrammar()->wrap($name);
            $indexes = collect($connection->select('PRAGMA index_list('.$wrap($table).')'))->keyBy('name');
            $details = $indexes->get($index);
            if (! $details || (int) $details->partial !== 0) {
                return false;
            }
            $parts = array_values(array_filter(
                $connection->select('PRAGMA index_xinfo('.$wrap($index).')'),
                fn ($part): bool => (int) $part->key === 1
            ));
            return count($parts) >= $count && collect(array_slice($parts, 0, $count))
                ->every(fn ($part): bool => (int) $part->desc === 0 && strtoupper((string) $part->coll) === 'BINARY');
        }

        return true;
    }

    public function down(): void
    {
        $schema = $this->schema();
        foreach ($this->indexes() as $table => $definitions) {
            if (! $schema->hasTable($table)) {
                continue;
            }
            foreach ($definitions as $name => $columns) {
                foreach ($schema->getIndexes($table) as $existing) {
                    if ($existing['name'] === $name && $existing['columns'] === $columns && ! $existing['unique']) {
                        $schema->table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
                        break;
                    }
                }
            }
        }
    }
}
