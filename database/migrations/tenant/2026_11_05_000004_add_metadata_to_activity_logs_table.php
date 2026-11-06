<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('activity_logs') && ! Schema::hasColumn('activity_logs', 'metadata')) {
            Schema::table('activity_logs', fn (Blueprint $table) => $table->json('metadata')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('activity_logs') && Schema::hasColumn('activity_logs', 'metadata')) {
            Schema::table('activity_logs', fn (Blueprint $table) => $table->dropColumn('metadata'));
        }
    }
};
