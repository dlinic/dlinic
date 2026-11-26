<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('clinic_payment_gateways')) {
            return;
        }

        Schema::table('clinic_payment_gateways', function (Blueprint $table): void {
            if (! Schema::hasColumn('clinic_payment_gateways', 'test_verified_at')) {
                $table->timestamp('test_verified_at')->nullable();
            }
            if (! Schema::hasColumn('clinic_payment_gateways', 'verified_credential_fingerprint')) {
                $table->string('verified_credential_fingerprint', 64)->nullable();
            }
            if (! Schema::hasColumn('clinic_payment_gateways', 'verified_merchant_fingerprint')) {
                $table->string('verified_merchant_fingerprint', 64)->nullable();
                $table->unique('verified_merchant_fingerprint', 'doctor_paymob_merchant_fingerprint_unique');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('clinic_payment_gateways')) {
            return;
        }

        Schema::table('clinic_payment_gateways', function (Blueprint $table): void {
            if (Schema::hasColumn('clinic_payment_gateways', 'verified_merchant_fingerprint')) {
                $table->dropUnique('doctor_paymob_merchant_fingerprint_unique');
                $table->dropColumn('verified_merchant_fingerprint');
            }
            if (Schema::hasColumn('clinic_payment_gateways', 'verified_credential_fingerprint')) {
                $table->dropColumn('verified_credential_fingerprint');
            }
            if (Schema::hasColumn('clinic_payment_gateways', 'test_verified_at')) {
                $table->dropColumn('test_verified_at');
            }
        });
    }
};
