<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payment_refund_attempts')) {
            return;
        }

        Schema::create('payment_refund_attempts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable()->index();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->unsignedBigInteger('appointment_id')->nullable()->index();
            $table->string('gateway_name', 50)->default('paymob');
            $table->string('original_transaction_id', 100)->index();
            $table->string('idempotency_key', 100)->unique();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 10)->default('EGP');
            $table->string('reason', 500)->nullable();
            $table->string('prior_payment_status', 50);
            $table->decimal('prior_refunded_amount', 10, 2)->default(0.00);
            $table->string('status', 32)->default('processing')->index();
            $table->string('provider_refund_id', 100)->nullable()->index();
            $table->unsignedBigInteger('doctor_gateway_id')->nullable();
            $table->string('credential_generation', 64)->nullable();
            $table->string('attempt_integration_id', 64)->nullable();
            $table->string('context_type', 50)->nullable();
            $table->string('initiated_by_type', 100)->nullable();
            $table->unsignedBigInteger('initiated_by_id')->nullable();
            $table->string('collected_by', 100)->nullable();
            $table->json('provider_response')->nullable();
            $table->string('error_message', 500)->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'payment_id', 'status'], 'refund_attempts_clinic_payment_status_idx');
            $table->index(['status', 'last_checked_at'], 'refund_attempts_status_checked_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_refund_attempts');
    }
};
