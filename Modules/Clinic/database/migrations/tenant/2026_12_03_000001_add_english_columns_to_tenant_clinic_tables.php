<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<string, array<string, array{type: string, length?: int}>>
     */
    private array $columns = [
        'clinic_apps' => [
            'app_name_en' => ['type' => 'string'],
            'store_description_en' => ['type' => 'text'],
            'store_keywords_en' => ['type' => 'text'],
        ],
        'branches' => [
            'name_en' => ['type' => 'string'],
            'address_en' => ['type' => 'text'],
        ],
        'roles' => [
            'name_en' => ['type' => 'string'],
        ],
        'permissions' => [
            'name_en' => ['type' => 'string'],
            'description_en' => ['type' => 'text'],
        ],
        'clinic_staff' => [
            'name_en' => ['type' => 'string'],
            'title_en' => ['type' => 'string'],
            'specialty_en' => ['type' => 'string'],
            'featured_certificate_en' => ['type' => 'string'],
            'memberships_en' => ['type' => 'text'],
            'bio_en' => ['type' => 'text'],
        ],
        'doctor_certificates' => [
            'name_en' => ['type' => 'string'],
            'institution_en' => ['type' => 'string'],
        ],
        'doctor_awards' => [
            'title_en' => ['type' => 'string'],
            'organization_en' => ['type' => 'string'],
        ],
        'clinic_policies' => [
            'title_en' => ['type' => 'string'],
            'content_en' => ['type' => 'longText'],
        ],
        'clinic_store_products' => [
            'name_en' => ['type' => 'string', 'length' => 160],
            'category_en' => ['type' => 'string', 'length' => 100],
            'description_en' => ['type' => 'text'],
            'features_en' => ['type' => 'json'],
        ],
        'clinic_store_order_items' => [
            'product_name_en' => ['type' => 'string', 'length' => 160],
        ],
    ];

    public function up(): void
    {
        foreach ($this->columns as $tableName => $tableColumns) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $missing = [];
            foreach ($tableColumns as $column => $definition) {
                if (! Schema::hasColumn($tableName, $column)) {
                    $missing[$column] = $definition;
                }
            }

            if ($missing === []) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($missing): void {
                foreach ($missing as $column => $definition) {
                    $blueprint = match ($definition['type']) {
                        'text' => $table->text($column),
                        'longText' => $table->longText($column),
                        'json' => $table->json($column),
                        default => $table->string($column, $definition['length'] ?? 255),
                    };

                    $blueprint->nullable();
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
