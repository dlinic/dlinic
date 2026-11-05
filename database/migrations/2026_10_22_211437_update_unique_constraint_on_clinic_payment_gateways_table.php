<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clinic_payment_gateways')) {
            try {
                Schema::table('clinic_payment_gateways', function (Blueprint $table) {
                    $table->dropUnique('clinic_gateway_unique');
                });
            } catch (\Throwable $e) {}

            try {
                Schema::table('clinic_payment_gateways', function (Blueprint $table) {
                    $table->unique(['clinic_id', 'clinic_staff_id', 'gateway_name'], 'clinic_staff_gateway_unique');
                });
            } catch (\Throwable $e) {}
        }
    }

    public function down(): void
    {
        Schema::table('clinic_payment_gateways', function (Blueprint $table) {
            $table->dropUnique('clinic_staff_gateway_unique');
            $table->unique(['clinic_id', 'gateway_name'], 'clinic_gateway_unique');
        });
    }
};
