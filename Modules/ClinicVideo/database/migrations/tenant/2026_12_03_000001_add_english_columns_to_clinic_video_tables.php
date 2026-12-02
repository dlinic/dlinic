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
        'video_categories' => [
            'name_en' => 'string',
        ],
        'clinic_videos' => [
            'title_en' => 'string',
            'description_en' => 'text',
            'hashtags_en' => 'json',
        ],
        'stories' => [
            'title_en' => 'string',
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
