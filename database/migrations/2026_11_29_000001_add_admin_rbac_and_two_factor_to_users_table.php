<?php

declare(strict_types=1);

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
        $connection = config('tenancy.central_connection', 'central');

        if (Schema::connection($connection)->hasTable('users')) {
            Schema::connection($connection)->table('users', function (Blueprint $table) use ($connection): void {
                if (! Schema::connection($connection)->hasColumn('users', 'two_factor_secret')) {
                    $table->text('two_factor_secret')->nullable();
                }

                if (! Schema::connection($connection)->hasColumn('users', 'two_factor_recovery_codes')) {
                    $table->text('two_factor_recovery_codes')->nullable();
                }

                if (! Schema::connection($connection)->hasColumn('users', 'two_factor_confirmed_at')) {
                    $table->timestamp('two_factor_confirmed_at')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $connection = config('tenancy.central_connection', 'central');

        if (Schema::connection($connection)->hasTable('users')) {
            Schema::connection($connection)->table('users', function (Blueprint $table) use ($connection): void {
                foreach ([
                    'two_factor_secret',
                    'two_factor_recovery_codes',
                    'two_factor_confirmed_at',
                ] as $column) {
                    if (Schema::connection($connection)->hasColumn('users', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
