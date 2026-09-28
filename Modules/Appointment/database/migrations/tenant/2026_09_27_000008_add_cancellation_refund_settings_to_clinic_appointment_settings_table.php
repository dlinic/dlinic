<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clinic_appointment_settings')) {
            Schema::table('clinic_appointment_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('clinic_appointment_settings', 'cancellation_refund_days')) {
                    $table->unsignedSmallInteger('cancellation_refund_days')->default(0)->after('deposit_amount');
                }
                if (!Schema::hasColumn('clinic_appointment_settings', 'cancellation_refund_hours')) {
                    $table->unsignedSmallInteger('cancellation_refund_hours')->default(0)->after('cancellation_refund_days');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('clinic_appointment_settings')) {
            Schema::table('clinic_appointment_settings', function (Blueprint $table) {
                if (Schema::hasColumn('clinic_appointment_settings', 'cancellation_refund_hours')) {
                    $table->dropColumn('cancellation_refund_hours');
                }
                if (Schema::hasColumn('clinic_appointment_settings', 'cancellation_refund_days')) {
                    $table->dropColumn('cancellation_refund_days');
                }
            });
        }
    }
};
