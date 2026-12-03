<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Central catalog tables that receive nullable English sibling columns.
     *
     * @var array<string, array<string, array{type: string, after?: string}>>
     */
    private array $columns = [
        'clinics' => [
            'name_en' => ['type' => 'string', 'after' => 'name'],
            'doctor_name_en' => ['type' => 'string', 'after' => 'doctor_name'],
            'description_en' => ['type' => 'text', 'after' => 'description'],
        ],
        'specialties' => [
            'name_en' => ['type' => 'string'],
            'description_en' => ['type' => 'text'],
        ],
        'features' => [
            'name_en' => ['type' => 'string'],
            'description_en' => ['type' => 'text'],
        ],
        'packages' => [
            'name_en' => ['type' => 'string'],
            'description_en' => ['type' => 'text'],
        ],
        'permissions' => [
            'name_en' => ['type' => 'string'],
            'description_en' => ['type' => 'text'],
        ],
        'app_versions' => [
            'update_title_en' => ['type' => 'string'],
            'update_message_en' => ['type' => 'text'],
        ],
    ];

    public function up(): void
    {
        $connection = config('tenancy.central_connection', 'central');
        $schema = Schema::connection($connection);

        foreach ($this->columns as $tableName => $tableColumns) {
            if (! $schema->hasTable($tableName)) {
                continue;
            }

            $missing = [];
            foreach ($tableColumns as $column => $definition) {
                if (! $schema->hasColumn($tableName, $column)) {
                    $missing[$column] = $definition;
                }
            }

            if ($missing === []) {
                continue;
            }

            $schema->table($tableName, function (Blueprint $table) use ($missing): void {
                foreach ($missing as $column => $definition) {
                    $blueprint = $definition['type'] === 'text'
                        ? $table->text($column)
                        : $table->string($column, 255);

                    $blueprint->nullable();

                    if (! empty($definition['after'])) {
                        $blueprint->after($definition['after']);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        $connection = config('tenancy.central_connection', 'central');
        $schema = Schema::connection($connection);

        foreach ($this->columns as $tableName => $tableColumns) {
            if (! $schema->hasTable($tableName)) {
                continue;
            }

            $existing = [];
            foreach (array_keys($tableColumns) as $column) {
                if ($schema->hasColumn($tableName, $column)) {
                    $existing[] = $column;
                }
            }

            if ($existing === []) {
                continue;
            }

            $schema->table($tableName, function (Blueprint $table) use ($existing): void {
                $table->dropColumn($existing);
            });
        }
    }
};
