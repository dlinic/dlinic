<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('appointments')) {
            Schema::table('appointments', function (Blueprint $table) {
                if (!Schema::hasColumn('appointments', 'queue_number')) {
                    $table->unsignedSmallInteger('queue_number')->nullable()->after('status');
                }
                if (!Schema::hasColumn('appointments', 'queue_status')) {
                    $table->string('queue_status', 30)->default('waiting')->after('queue_number');
                }
                if (!Schema::hasColumn('appointments', 'checked_in_at')) {
                    $table->timestamp('checked_in_at')->nullable()->after('queue_status');
                }
                if (!Schema::hasColumn('appointments', 'called_in_at')) {
                    $table->timestamp('called_in_at')->nullable()->after('checked_in_at');
                }
                if (!Schema::hasColumn('appointments', 'served_at')) {
                    $table->timestamp('served_at')->nullable()->after('called_in_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('appointments')) {
            Schema::table('appointments', function (Blueprint $table) {
                if (Schema::hasColumn('appointments', 'served_at')) {
                    $table->dropColumn('served_at');
                }
                if (Schema::hasColumn('appointments', 'called_in_at')) {
                    $table->dropColumn('called_in_at');
                }
                if (Schema::hasColumn('appointments', 'checked_in_at')) {
                    $table->dropColumn('checked_in_at');
                }
                if (Schema::hasColumn('appointments', 'queue_status')) {
                    $table->dropColumn('queue_status');
                }
                if (Schema::hasColumn('appointments', 'queue_number')) {
                    $table->dropColumn('queue_number');
                }
            });
        }
    }
};
