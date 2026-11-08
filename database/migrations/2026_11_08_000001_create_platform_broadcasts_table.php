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
                if (!Schema::connection($connection)->hasTable('platform_broadcasts')) {
                    Schema::connection($connection)->create('platform_broadcasts', function (Blueprint $table) {
                        $table->id();
                        $table->unsignedBigInteger('user_id')->nullable()->index(); // Admin who sent broadcast
                        $table->string('title');
                        $table->text('message');
                        $table->string('target_audience')->default('all'); // all, patients, doctors, clinic
                        $table->unsignedBigInteger('clinic_id')->nullable()->index();
                        $table->string('platform')->default('all'); // all, android, ios
                        $table->unsignedInteger('tokens_count')->default(0);
                        $table->string('status')->default('completed'); // completed, failed
                        $table->json('metadata')->nullable();
                        $table->timestamps();
                    });
                }
            } catch (\Throwable $e) {
                // Ignore connection errors during discovery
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
                Schema::connection($connection)->dropIfExists('platform_broadcasts');
            } catch (\Throwable $e) {
                // Ignore
            }
        }
    }
};
