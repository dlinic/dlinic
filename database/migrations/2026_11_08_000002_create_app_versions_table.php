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
                if (!Schema::connection($connection)->hasTable('app_versions')) {
                    Schema::connection($connection)->create('app_versions', function (Blueprint $table) {
                        $table->id();
                        $table->string('platform')->default('all'); // android, ios, all
                        $table->string('app_type')->default('unified'); // patient, doctor, unified
                        $table->string('min_supported_version')->default('1.0.0');
                        $table->string('latest_version')->default('1.0.0');
                        $table->boolean('is_force_update')->default(false);
                        $table->string('google_play_url')->nullable();
                        $table->string('app_store_url')->nullable();
                        $table->string('update_title')->nullable();
                        $table->text('update_message')->nullable();
                        $table->boolean('is_active')->default(true);
                        $table->timestamps();
                    });
                }
            } catch (\Throwable $e) {
                // Ignore connection errors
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
                Schema::connection($connection)->dropIfExists('app_versions');
            } catch (\Throwable $e) {
                // Ignore
            }
        }
    }
};
