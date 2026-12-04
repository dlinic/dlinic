<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/** Removes one known duplicate only when an equivalent unique index exists. */
abstract class RemoveDuplicateIndexMigration extends Migration
{
    protected const STATE_TABLE = 'performance_removed_indexes';

    abstract protected function tableName(): string;
    abstract protected function duplicateName(): string;
    /** @return list<string> */
    abstract protected function columns(): array;

    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());
        $connection = $schema->getConnection();
        $table = $this->tableName();
        $name = $this->duplicateName();
        if (! $schema->hasTable($table)) {
            return;
        }

        $indexes = $schema->getIndexes($table);
        $duplicate = collect($indexes)->first(fn (array $index) => $index['name'] === $name);
        if (! $duplicate || $duplicate['unique'] || $duplicate['columns'] !== $this->columns()) {
            return;
        }

        $driver = $connection->getDriverName();
        if (! in_array($driver, ['mysql', 'sqlite'], true)) {
            return;
        }
        $equivalent = collect($indexes)->first(fn (array $index) => $index['unique']
            && $index['columns'] === $this->columns()
            && $this->sameIndexDefinition($driver, $table, $name, $index['name']));
        if (! $equivalent) {
            return;
        }

        if (! $schema->hasTable(self::STATE_TABLE)) {
            $schema->create(self::STATE_TABLE, function (Blueprint $blueprint): void {
                $blueprint->string('index_name')->primary();
                $blueprint->string('table_name');
            });
        }
        $state = $connection->table(self::STATE_TABLE)->where('index_name', $name)->first();
        if ($state && $state->table_name !== $table) {
            throw new RuntimeException("Conflicting index-removal state for {$name}.");
        }
        if (! $state) {
            // Record first: a retry or rollback remains safe if DDL is interrupted.
            $connection->table(self::STATE_TABLE)->insert(['index_name' => $name, 'table_name' => $table]);
        }
        $schema->table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());
        $connection = $schema->getConnection();
        $table = $this->tableName();
        $name = $this->duplicateName();
        if (! $schema->hasTable(self::STATE_TABLE)
            || ! $connection->table(self::STATE_TABLE)->where('index_name', $name)->where('table_name', $table)->exists()) {
            return;
        }
        if (! $schema->hasTable($table)) {
            throw new RuntimeException("Cannot restore {$name}: table {$table} is missing.");
        }
        $existing = collect($schema->getIndexes($table))->first(fn (array $index) => $index['name'] === $name);
        if ($existing && ($existing['unique'] || $existing['columns'] !== $this->columns())) {
            throw new RuntimeException("Cannot restore {$name}: its name is already used by a different index.");
        }
        if (! $existing) {
            $schema->table($table, fn (Blueprint $blueprint) => $blueprint->index($this->columns(), $name));
        }
        $connection->table(self::STATE_TABLE)->where('index_name', $name)->where('table_name', $table)->delete();
    }

    private function sameIndexDefinition(string $driver, string $table, string $left, string $right): bool
    {
        $connection = Schema::connection($this->getConnection())->getConnection();
        if ($driver === 'mysql') {
            $metadataColumns = array_map(
                fn ($row): string => strtoupper($row->COLUMN_NAME),
                $connection->select("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'information_schema' AND TABLE_NAME = 'STATISTICS' AND COLUMN_NAME IN ('IS_VISIBLE', 'IGNORED')")
            );
            $visibility = (in_array('IS_VISIBLE', $metadataColumns, true) ? ', IS_VISIBLE' : '')
                .(in_array('IGNORED', $metadataColumns, true) ? ', IGNORED' : '');
            $parts = fn (string $name) => $connection->select(
                'SELECT COLUMN_NAME, SUB_PART, COLLATION, INDEX_TYPE, COMMENT, INDEX_COMMENT'.$visibility.' FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ? ORDER BY SEQ_IN_INDEX',
                [$connection->getDatabaseName(), $table, $name]
            );
            $leftParts = $parts($left);
            return count($leftParts) === count($this->columns()) && $leftParts == $parts($right) && collect($leftParts)->every(
                fn ($part): bool => $part->SUB_PART === null && $part->COLLATION === 'A' && strtoupper($part->INDEX_TYPE) === 'BTREE'
                    && ($part->COMMENT ?? '') === '' && ($part->INDEX_COMMENT ?? '') === ''
                    && (! property_exists($part, 'IS_VISIBLE') || strtoupper((string) $part->IS_VISIBLE) === 'YES')
                    && (! property_exists($part, 'IGNORED') || strtoupper((string) $part->IGNORED) === 'NO')
            );
        }

        $list = $connection->select('PRAGMA index_list('.$connection->getQueryGrammar()->wrap($table).')');
        $byName = collect($list)->keyBy('name');
        $leftInfo = $byName->get($left);
        $rightInfo = $byName->get($right);
        if (! $leftInfo || ! $rightInfo || $leftInfo->partial || $rightInfo->partial) {
            return false;
        }
        $parts = fn (string $name) => array_values(array_filter(
            $connection->select('PRAGMA index_xinfo('.$connection->getQueryGrammar()->wrap($name).')'),
            fn ($part) => (int) $part->key === 1
        ));
        $leftParts = $parts($left);
        $tableSql = $connection->selectOne('SELECT sql FROM sqlite_master WHERE type = ? AND name = ?', ['table', $table])->sql ?? null;
        return count($leftParts) === count($this->columns()) && $leftParts == $parts($right)
            && is_string($tableSql) && $tableSql !== ''
            && stripos($tableSql, 'collate') === false
            && collect($leftParts)->every(fn ($part): bool => (int) $part->desc === 0 && strtoupper((string) $part->coll) === 'BINARY');
    }
}
