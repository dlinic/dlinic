<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinic_payment_gateways', function (Blueprint $table) {
            // Drop legacy clinic-level unique constraint if it exists
            $table->dropUnique('clinic_gateway_unique');

            // Add composite unique constraint allowing per-doctor per-gateway configurations
            $table->unique(['clinic_id', 'clinic_staff_id', 'gateway_name'], 'clinic_staff_gateway_unique');
        });
    }

    public function down(): void
    {
        Schema::table('clinic_payment_gateways', function (Blueprint $table) {
            $table->dropUnique('clinic_staff_gateway_unique');
            $table->unique(['clinic_id', 'gateway_name'], 'clinic_gateway_unique');
        });
    }
};
