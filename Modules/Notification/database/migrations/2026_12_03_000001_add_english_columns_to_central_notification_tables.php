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
        'in_app_banners' => [
            'title_en' => 'string',
            'subtitle_en' => 'string',
            'badge_text_en' => 'string',
        ],
        'push_notification_templates' => [
            'name_en' => 'string',
            'title_template_en' => 'string',
            'body_template_en' => 'text',
        ],
        'platform_broadcasts' => [
            'title_en' => 'string',
            'message_en' => 'text',
        ],
        'mobile_patient_notifications' => [
            'title_en' => 'string',
            'message_en' => 'text',
            'action_label_en' => 'string',
        ],
    ];

    public function up(): void
    {
        foreach ($this->columns as $tableName => $tableColumns) {
            $connection = $this->resolveConnection($tableName);
            if ($connection === null) {
                continue;
            }

            $schema = Schema::connection($connection);
            $missing = [];
            foreach ($tableColumns as $column => $type) {
                if (! $schema->hasColumn($tableName, $column)) {
                    $missing[$column] = $type;
                }
            }

            if ($missing === []) {
                continue;
            }

            $schema->table($tableName, function (Blueprint $table) use ($missing): void {
                foreach ($missing as $column => $type) {
                    $definition = $type === 'text'
                        ? $table->text($column)
                        : $table->string($column, 255);

                    $definition->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (array_keys($this->columns) as $tableName) {
            $connection = $this->resolveConnection($tableName);
            if ($connection === null) {
                continue;
            }

            $schema = Schema::connection($connection);
            $existing = [];
            foreach (array_keys($this->columns[$tableName]) as $column) {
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

    private function resolveConnection(string $tableName): ?string
    {
        $candidates = array_values(array_unique([
            config('tenancy.central_connection', 'central'),
            config('database.default', 'sqlite'),
        ]));

        foreach ($candidates as $connection) {
            try {
                if (Schema::connection($connection)->hasTable($tableName)) {
                    return $connection;
                }
            } catch (\Throwable) {
                // Ignore unavailable connections and try the next candidate.
            }
        }

        return null;
    }
};
