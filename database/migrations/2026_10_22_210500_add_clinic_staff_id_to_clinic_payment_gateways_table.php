<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clinic_payment_gateways')) {
            Schema::table('clinic_payment_gateways', function (Blueprint $table) {
                if (!Schema::hasColumn('clinic_payment_gateways', 'clinic_staff_id')) {
                    $table->unsignedBigInteger('clinic_staff_id')->nullable()->after('clinic_id')->index();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('clinic_payment_gateways')) {
            Schema::table('clinic_payment_gateways', function (Blueprint $table) {
                if (Schema::hasColumn('clinic_payment_gateways', 'clinic_staff_id')) {
                    $table->dropColumn('clinic_staff_id');
                }
            });
        }
    }
};
