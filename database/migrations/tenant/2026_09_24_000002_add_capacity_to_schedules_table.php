<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('schedules') && !Schema::hasColumn('schedules', 'capacity')) {
            Schema::table('schedules', function (Blueprint $table) {
                $table->unsignedSmallInteger('capacity')->nullable()->after('slot_duration');
            });
        }

        if (Schema::hasTable('schedule_exceptions') && !Schema::hasColumn('schedule_exceptions', 'capacity')) {
            Schema::table('schedule_exceptions', function (Blueprint $table) {
                $table->unsignedSmallInteger('capacity')->nullable()->after('end_time');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('schedules') && Schema::hasColumn('schedules', 'capacity')) {
            Schema::table('schedules', function (Blueprint $table) {
                $table->dropColumn('capacity');
            });
        }

        if (Schema::hasTable('schedule_exceptions') && Schema::hasColumn('schedule_exceptions', 'capacity')) {
            Schema::table('schedule_exceptions', function (Blueprint $table) {
                $table->dropColumn('capacity');
            });
        }
    }
};
