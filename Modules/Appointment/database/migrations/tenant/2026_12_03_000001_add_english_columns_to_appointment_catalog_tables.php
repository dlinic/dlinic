<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<string, array<string, string>>
     */
    private array $columns = [
        'categories' => [
            'name_en' => 'string',
        ],
        'services' => [
            'title_en' => 'string',
            'estimated_duration_en' => 'string',
            'description_en' => 'text',
            'instructions_en' => 'text',
        ],
        'clinic_appointment_settings' => [
            'vacation_message_en' => 'text',
            'preparation_instructions_en' => 'json',
        ],
        'schedule_exceptions' => [
            'reason_en' => 'string',
        ],
    ];

    public function up(): void
    {
        foreach ($this->columns as $tableName => $tableColumns) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $missing = [];
            foreach ($tableColumns as $column => $type) {
                if (! Schema::hasColumn($tableName, $column)) {
                    $missing[$column] = $type;
                }
            }

            if ($missing === []) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($missing): void {
                foreach ($missing as $column => $type) {
                    $definition = match ($type) {
                        'text' => $table->text($column),
                        'json' => $table->json($column),
                        default => $table->string($column, 255),
                    };

                    $definition->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->columns as $tableName => $tableColumns) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $existing = [];
            foreach (array_keys($tableColumns) as $column) {
                if (Schema::hasColumn($tableName, $column)) {
                    $existing[] = $column;
                }
            }

            if ($existing === []) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($existing): void {
                $table->dropColumn($existing);
            });
        }
    }
};
