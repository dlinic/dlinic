<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clinic_billing')) {
            Schema::table('clinic_billing', function (Blueprint $table): void {
                if (! Schema::hasColumn('clinic_billing', 'paymob_transaction_id')) {
                    $table->string('paymob_transaction_id', 100)->nullable()->index();
                }
                if (! Schema::hasColumn('clinic_billing', 'refunded_amount')) {
                    $table->decimal('refunded_amount', 10, 2)->default(0.00);
                }
                if (! Schema::hasColumn('clinic_billing', 'refund_reason')) {
                    $table->string('refund_reason', 500)->nullable();
                }
                if (! Schema::hasColumn('clinic_billing', 'refunded_at')) {
                    $table->timestamp('refunded_at')->nullable();
                }
                if (! Schema::hasColumn('clinic_billing', 'refund_reference')) {
                    $table->string('refund_reference', 100)->nullable();
                }
            });
        }

        if (Schema::hasTable('clinic_billing_refund_attempts')) {
            return;
        }

        Schema::create('clinic_billing_refund_attempts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable()->index();
            $table->foreignId('clinic_billing_id')->constrained('clinic_billing')->cascadeOnDelete();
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
            $table->unsignedBigInteger('platform_gateway_id')->nullable();
            $table->unsignedBigInteger('initiated_by_id')->nullable();
            $table->json('provider_response')->nullable();
            $table->string('error_message', 500)->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'clinic_billing_id', 'status'], 'billing_refund_attempts_clinic_billing_status_idx');
            $table->index(['status', 'last_checked_at'], 'billing_refund_attempts_status_checked_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_billing_refund_attempts');

        if (Schema::hasTable('clinic_billing')) {
            Schema::table('clinic_billing', function (Blueprint $table): void {
                foreach (['refund_reference', 'refunded_at', 'refund_reason', 'refunded_amount', 'paymob_transaction_id'] as $col) {
                    if (Schema::hasColumn('clinic_billing', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
