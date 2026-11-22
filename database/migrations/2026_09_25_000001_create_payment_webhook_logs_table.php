<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::connection(config('tenancy.central_connection', 'central'))->hasTable('payment_webhook_logs')) {
            Schema::connection(config('tenancy.central_connection', 'central'))->create('payment_webhook_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->nullable()->index();
                $table->string('gateway_name', 50)->default('paymob');
                $table->string('event_type', 50)->default('TRANSACTION');
                $table->string('transaction_id', 100)->nullable()->index();
                $table->string('order_id', 100)->nullable()->index();
                $table->string('status', 50)->default('processed')->index();
                $table->decimal('amount', 10, 2)->nullable();
                $table->string('currency', 10)->nullable();
                $table->json('payload')->nullable();
                $table->text('error_message')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', 'central'))->dropIfExists('payment_webhook_logs');
    }
};
