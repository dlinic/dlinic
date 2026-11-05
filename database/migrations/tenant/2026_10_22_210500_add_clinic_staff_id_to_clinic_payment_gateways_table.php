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
                if (! Schema::hasColumn('clinic_payment_gateways', 'clinic_staff_id')) {
                    $table->unsignedBigInteger('clinic_staff_id')->nullable()->after('clinic_id')->index();
                }

                // Drop old unique constraint if present
                try {
                    $table->dropUnique('clinic_gateway_unique');
                } catch (\Throwable $e) {
                    // Ignore if does not exist
                }

                // Add composite unique constraint if not present
                try {
                    $table->unique(['clinic_id', 'clinic_staff_id', 'gateway_name'], 'clinic_staff_gateway_unique');
                } catch (\Throwable $e) {
                    // Ignore if already exists
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('clinic_payment_gateways')) {
            Schema::table('clinic_payment_gateways', function (Blueprint $table) {
                try {
                    $table->dropUnique('clinic_staff_gateway_unique');
                } catch (\Throwable $e) {}

                try {
                    $table->unique(['clinic_id', 'gateway_name'], 'clinic_gateway_unique');
                } catch (\Throwable $e) {}

                if (Schema::hasColumn('clinic_payment_gateways', 'clinic_staff_id')) {
                    $table->dropColumn('clinic_staff_id');
                }
            });
        }
    }
};
