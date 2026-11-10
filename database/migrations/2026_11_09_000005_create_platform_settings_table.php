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
                if (!Schema::connection($connection)->hasTable('platform_settings')) {
                    Schema::connection($connection)->create('platform_settings', function (Blueprint $table) {
                        $table->id();
                        $table->string('key')->unique();
                        $table->longText('value')->nullable();
                        $table->timestamps();
                    });
                }
            } catch (\Throwable $e) {
                // Ignore connection errors if already handled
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
                Schema::connection($connection)->dropIfExists('platform_settings');
            } catch (\Throwable $e) {
                // Ignore
            }
        }
    }
};
