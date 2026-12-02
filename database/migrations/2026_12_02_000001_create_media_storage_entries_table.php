<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the central media storage ledger table for tracking R2/local quota usage.
     */
    public function up(): void
    {
        $connections = [config('tenancy.central_connection', 'central')];

        foreach ($connections as $connection) {
            try {
                if (! Schema::connection($connection)->hasTable('media_storage_entries')) {
                    Schema::connection($connection)->create('media_storage_entries', function (Blueprint $table) {
                        $table->id();
                        $table->unsignedBigInteger('clinic_id')->nullable()->index();
                        $table->string('category', 40)->index();
                        $table->string('disk', 40)->index();
                        $table->string('path', 512);
                        $table->char('path_hash', 64)->unique();
                        $table->unsignedBigInteger('original_size_bytes')->default(0);
                        $table->unsignedBigInteger('stored_size_bytes')->default(0);
                        $table->string('mime_type', 100)->nullable();
                        $table->string('entity_type', 80)->nullable();
                        $table->unsignedBigInteger('entity_id')->nullable();
                        $table->timestamp('purged_at')->nullable()->index();
                        $table->timestamps();

                        $table->index(['category', 'purged_at']);
                        $table->index(['disk', 'purged_at']);
                    });
                }
            } catch (\Throwable) {
                // Ignore if central connection is unavailable in an isolated context.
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
                Schema::connection($connection)->dropIfExists('media_storage_entries');
            } catch (\Throwable) {
                // Ignore
            }
        }
    }
};
