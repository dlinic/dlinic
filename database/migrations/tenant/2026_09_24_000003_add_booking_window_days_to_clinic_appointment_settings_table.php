<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clinic_appointment_settings') && !Schema::hasColumn('clinic_appointment_settings', 'booking_window_days')) {
            Schema::table('clinic_appointment_settings', function (Blueprint $table) {
                $table->unsignedSmallInteger('booking_window_days')->nullable()->default(7)->after('is_time_slot_enabled');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('clinic_appointment_settings') && Schema::hasColumn('clinic_appointment_settings', 'booking_window_days')) {
            Schema::table('clinic_appointment_settings', function (Blueprint $table) {
                $table->dropColumn('booking_window_days');
            });
        }
    }
};
