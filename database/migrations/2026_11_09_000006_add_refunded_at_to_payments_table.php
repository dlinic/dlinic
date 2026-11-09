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
                if (Schema::connection($connection)->hasTable('payments')) {
                    Schema::connection($connection)->table('payments', function (Blueprint $table) use ($connection) {
                        if (!Schema::connection($connection)->hasColumn('payments', 'refunded_at')) {
                            $table->timestamp('refunded_at')->nullable()->after('refund_reason');
                        }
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
                if (Schema::connection($connection)->hasTable('payments')) {
                    Schema::connection($connection)->table('payments', function (Blueprint $table) use ($connection) {
                        if (Schema::connection($connection)->hasColumn('payments', 'refunded_at')) {
                            $table->dropColumn('refunded_at');
                        }
                    });
                }
            } catch (\Throwable $e) {
                // Ignore
            }
        }
    }
};
