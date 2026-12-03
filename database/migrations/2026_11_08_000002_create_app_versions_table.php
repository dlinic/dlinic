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
        $connections = [config('tenancy.central_connection', 'central')];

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
                        $table->string('update_title_en')->nullable(); // English title
                        $table->text('update_message')->nullable();
                        $table->text('update_message_en')->nullable(); // English message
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
        $connections = [config('tenancy.central_connection', 'central')];

        foreach ($connections as $connection) {
            try {
                Schema::connection($connection)->dropIfExists('app_versions');
            } catch (\Throwable $e) {
                // Ignore
            }
        }
    }
};
