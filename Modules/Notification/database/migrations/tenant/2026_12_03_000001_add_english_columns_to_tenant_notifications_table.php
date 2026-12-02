<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mobile_patient_notifications')) {
            return;
        }

        $missing = [];
        if (! Schema::hasColumn('mobile_patient_notifications', 'title_en')) {
            $missing['title_en'] = ['type' => 'string', 'length' => 180];
        }
        if (! Schema::hasColumn('mobile_patient_notifications', 'message_en')) {
            $missing['message_en'] = ['type' => 'text'];
        }
        if (! Schema::hasColumn('mobile_patient_notifications', 'action_label_en')) {
            $missing['action_label_en'] = ['type' => 'string', 'length' => 80];
        }

        if ($missing === []) {
            return;
        }

        Schema::table('mobile_patient_notifications', function (Blueprint $table) use ($missing): void {
            foreach ($missing as $column => $definition) {
                $blueprint = $definition['type'] === 'text'
                    ? $table->text($column)
                    : $table->string($column, $definition['length']);

                $blueprint->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('mobile_patient_notifications')) {
            return;
        }

        $existing = [];
        foreach (['title_en', 'message_en', 'action_label_en'] as $column) {
            if (Schema::hasColumn('mobile_patient_notifications', $column)) {
                $existing[] = $column;
            }
        }

        if ($existing === []) {
            return;
        }

        Schema::table('mobile_patient_notifications', function (Blueprint $table) use ($existing): void {
            $table->dropColumn($existing);
        });
    }
};
