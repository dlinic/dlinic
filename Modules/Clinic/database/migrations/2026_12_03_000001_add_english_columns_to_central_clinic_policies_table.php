<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('clinic_policies')) {
            return;
        }

        $missing = [];
        if (! Schema::hasColumn('clinic_policies', 'title_en')) {
            $missing['title_en'] = 'string';
        }
        if (! Schema::hasColumn('clinic_policies', 'content_en')) {
            $missing['content_en'] = 'longText';
        }

        if ($missing === []) {
            return;
        }

        Schema::table('clinic_policies', function (Blueprint $table) use ($missing): void {
            foreach ($missing as $column => $type) {
                $definition = $type === 'longText'
                    ? $table->longText($column)
                    : $table->string($column, 255);

                $definition->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('clinic_policies')) {
            return;
        }

        $existing = [];
        foreach (['title_en', 'content_en'] as $column) {
            if (Schema::hasColumn('clinic_policies', $column)) {
                $existing[] = $column;
            }
        }

        if ($existing === []) {
            return;
        }

        Schema::table('clinic_policies', function (Blueprint $table) use ($existing): void {
            $table->dropColumn($existing);
        });
    }
};
