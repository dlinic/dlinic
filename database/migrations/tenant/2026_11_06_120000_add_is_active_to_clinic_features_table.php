<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $connections = array_unique(array_filter([
            config('database.default'),
            config('tenancy.central_connection'),
            config('tenancy.tenant_connection'),
        ]));

        foreach ($connections as $connection) {
            try {
                if (Schema::connection($connection)->hasTable('clinic_features') && !Schema::connection($connection)->hasColumn('clinic_features', 'is_active')) {
                    Schema::connection($connection)->table('clinic_features', function (Blueprint $table) {
                        $table->boolean('is_active')->default(true)->after('is_enabled');
                    });
                }
            } catch (\Throwable $e) {
                // Ignore connection exceptions during tenant discovery
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $connections = array_unique(array_filter([
            config('database.default'),
            config('tenancy.central_connection'),
            config('tenancy.tenant_connection'),
        ]));

        foreach ($connections as $connection) {
            try {
                if (Schema::connection($connection)->hasTable('clinic_features') && Schema::connection($connection)->hasColumn('clinic_features', 'is_active')) {
                    Schema::connection($connection)->table('clinic_features', function (Blueprint $table) {
                        $table->dropColumn('is_active');
                    });
                }
            } catch (\Throwable $e) {
                // Ignore connection exceptions during tenant discovery
            }
        }
    }
};
