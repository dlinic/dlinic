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
        if (Schema::connection(config('tenancy.central_connection', 'central'))->hasTable('users')) {
            Schema::connection(config('tenancy.central_connection', 'central'))->table('users', function (Blueprint $table) {
                if (!Schema::connection(config('tenancy.central_connection', 'central'))->hasColumn('users', 'is_super_admin')) {
                    $table->boolean('is_super_admin')->default(false)->index();
                }
                if (!Schema::connection(config('tenancy.central_connection', 'central'))->hasColumn('users', 'is_suspended')) {
                    $table->boolean('is_suspended')->default(false)->index();
                }
                if (!Schema::connection(config('tenancy.central_connection', 'central'))->hasColumn('users', 'suspended_at')) {
                    $table->timestamp('suspended_at')->nullable();
                }
                if (!Schema::connection(config('tenancy.central_connection', 'central'))->hasColumn('users', 'suspended_reason')) {
                    $table->string('suspended_reason')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::connection(config('tenancy.central_connection', 'central'))->hasTable('users')) {
            Schema::connection(config('tenancy.central_connection', 'central'))->table('users', function (Blueprint $table) {
                if (Schema::connection(config('tenancy.central_connection', 'central'))->hasColumn('users', 'is_super_admin')) {
                    $table->dropColumn('is_super_admin');
                }
                if (Schema::connection(config('tenancy.central_connection', 'central'))->hasColumn('users', 'is_suspended')) {
                    $table->dropColumn('is_suspended');
                }
                if (Schema::connection(config('tenancy.central_connection', 'central'))->hasColumn('users', 'suspended_at')) {
                    $table->dropColumn('suspended_at');
                }
                if (Schema::connection(config('tenancy.central_connection', 'central'))->hasColumn('users', 'suspended_reason')) {
                    $table->dropColumn('suspended_reason');
                }
            });
        }
    }
};
