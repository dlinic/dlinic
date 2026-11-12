<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: clinic_payment_gateways
 * الوصف: إعدادات ومفاتيح بوابات الدفع الإلكتروني المخصصة لكل عيادة (مثل Paymob)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('clinic_payment_gateways')) {
            Schema::create('clinic_payment_gateways', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->index();
                $table->unsignedBigInteger('clinic_staff_id')->nullable()->index();
                $table->string('gateway_name', 50)->default('paymob');
                $table->boolean('is_active')->default(false);

                // بيانات ربط Paymob المشفرة لكل عيادة
                $table->text('api_key')->nullable();
                $table->string('integration_id_card', 100)->nullable();
                $table->string('integration_id_wallet', 100)->nullable();
                $table->string('iframe_id', 100)->nullable();
                $table->text('hmac_secret')->nullable();

                $table->string('currency', 10)->default('EGP');
                $table->json('extra_settings')->nullable();
                $table->timestamps();

                $table->unique(['clinic_id', 'clinic_staff_id', 'gateway_name'], 'clinic_staff_gateway_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_payment_gateways');
    }
};
