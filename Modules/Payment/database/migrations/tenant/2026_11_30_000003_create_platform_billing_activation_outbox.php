<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_billing_activation_outbox', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('clinic_id')->index();
            $table->foreignId('clinic_billing_id')->constrained('clinic_billing')->cascadeOnDelete();
            $table->string('transaction_id', 120);
            $table->date('activation_ends_at');
            $table->timestamp('completed_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['clinic_id', 'clinic_billing_id'], 'billing_activation_outbox_clinic_invoice_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_billing_activation_outbox');
    }
};
