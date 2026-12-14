<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// When the platform stopped a clinic because its subscription ended (null when stopped by hand),
// so a renewal can bring back only the clinics it stopped itself.
return new class extends Migration
{
    public function up(): void
    {
        $connection = config('tenancy.central_connection', 'central');

        if (Schema::connection($connection)->hasTable('clinics') && ! Schema::connection($connection)->hasColumn('clinics', 'subscription_suspended_at')) {
            Schema::connection($connection)->table('clinics', function (Blueprint $table) {
                $table->timestamp('subscription_suspended_at')->nullable()->after('status');
            });
        }
    }

    public function down(): void
    {
        $connection = config('tenancy.central_connection', 'central');

        if (Schema::connection($connection)->hasTable('clinics') && Schema::connection($connection)->hasColumn('clinics', 'subscription_suspended_at')) {
            Schema::connection($connection)->table('clinics', function (Blueprint $table) {
                $table->dropColumn('subscription_suspended_at');
            });
        }
    }
};
