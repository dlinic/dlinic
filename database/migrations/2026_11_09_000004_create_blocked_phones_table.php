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
                if (!Schema::connection($connection)->hasTable('blocked_phones')) {
                    Schema::connection($connection)->create('blocked_phones', function (Blueprint $table) {
                        $table->id();
                        $table->string('phone')->unique();
                        $table->string('reason')->default('OTP abuse / suspicious activity');
                        $table->unsignedBigInteger('blocked_by')->nullable();
                        $table->timestamp('expires_at')->nullable();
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
                Schema::connection($connection)->dropIfExists('blocked_phones');
            } catch (\Throwable $e) {
                // Ignore
            }
        }
    }
};
