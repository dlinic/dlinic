<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('tenancy.central_connection', 'central'))->create('platform_billing_activation_receipts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('clinic_id')->constrained('clinics')->cascadeOnDelete();
            $table->unsignedBigInteger('clinic_billing_id');
            $table->string('transaction_id', 120);
            $table->string('outcome', 40);
            $table->timestamp('applied_at');
            $table->unique(['clinic_id', 'clinic_billing_id'], 'billing_activation_clinic_invoice_unique');
        });
    }

    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', 'central'))->dropIfExists('platform_billing_activation_receipts');
    }
};
