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
                // Create clinic_app_crash_logs table
                if (!Schema::connection($connection)->hasTable('clinic_app_crash_logs')) {
                    Schema::connection($connection)->create('clinic_app_crash_logs', function (Blueprint $table) {
                        $table->id();
                        $table->unsignedBigInteger('clinic_app_id')->nullable()->index();
                        $table->unsignedBigInteger('clinic_id')->nullable()->index();
                        $table->string('app_version')->nullable();
                        $table->string('build_id')->nullable();
                        $table->string('platform', 50)->default('android');
                        $table->text('error_message');
                        $table->longText('stack_trace')->nullable();
                        $table->json('device_info')->nullable();
                        $table->string('status', 30)->default('open');
                        $table->timestamps();
                    });
                }
            } catch (\Throwable $e) {
                // Ignore connection errors if schema already up to date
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
                if (Schema::connection($connection)->hasTable('clinic_app_crash_logs')) {
                    Schema::connection($connection)->dropIfExists('clinic_app_crash_logs');
                }

            } catch (\Throwable $e) {
                // Ignore
            }
        }
    }
};
