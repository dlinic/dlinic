<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('clinic_apps')) return;
        Schema::table('clinic_apps', function (Blueprint $table): void {
            if (! Schema::hasColumn('clinic_apps', 'build_queued_at')) $table->timestamp('build_queued_at')->nullable();
            if (! Schema::hasColumn('clinic_apps', 'build_started_at')) $table->timestamp('build_started_at')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('clinic_apps')) return;
        $columns = array_values(array_filter(['build_queued_at', 'build_started_at'], fn (string $column): bool => Schema::hasColumn('clinic_apps', $column)));
        if ($columns !== []) Schema::table('clinic_apps', fn (Blueprint $table) => $table->dropColumn($columns));
    }
};
