<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_platform_payment_gateways_table
 * Description: Store platform-level payment gateway configurations (e.g. Paymob)
 *              used by the SaaS Platform Owner to collect package subscription
 *              fees and add-on charges from doctors and clinics.
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('tenancy.central_connection', 'central'));

        if (!$schema->hasTable('platform_payment_gateways')) {
            $schema->create('platform_payment_gateways', function (Blueprint $table) {
                $table->id();
                $table->string('gateway_name', 50)->default('paymob')->unique();
                $table->boolean('is_active')->default(true);
                $table->string('mode', 20)->default('test'); // 'test' or 'live'

                // Paymob Credentials for the SaaS Platform Owner
                $table->text('api_key')->nullable();
                $table->string('integration_id_card', 100)->nullable();
                $table->string('integration_id_wallet', 100)->nullable();
                $table->string('iframe_id', 100)->nullable();
                $table->text('hmac_secret')->nullable();

                $table->string('currency', 10)->default('EGP');
                $table->json('extra_settings')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', 'central'))
            ->dropIfExists('platform_payment_gateways');
    }
};
