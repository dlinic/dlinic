<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The clinic's IANA time zone. Booking still runs on the app time zone (Cairo);
// this lets the API tell the app which zone its times are in.
return new class extends Migration
{
    public function up(): void
    {
        $connection = config('tenancy.central_connection', 'central');

        if (Schema::connection($connection)->hasTable('clinics') && ! Schema::connection($connection)->hasColumn('clinics', 'timezone')) {
            Schema::connection($connection)->table('clinics', function (Blueprint $table) {
                $table->string('timezone', 64)->default('Africa/Cairo')->after('status');
            });
        }
    }

    public function down(): void
    {
        $connection = config('tenancy.central_connection', 'central');

        if (Schema::connection($connection)->hasTable('clinics') && Schema::connection($connection)->hasColumn('clinics', 'timezone')) {
            Schema::connection($connection)->table('clinics', function (Blueprint $table) {
                $table->dropColumn('timezone');
            });
        }
    }
};
