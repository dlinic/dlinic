<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinic_billing', function (Blueprint $table): void {
            $table->enum('payment_status', [
                'pending', 'paid', 'failed', 'refunded', 'partially_refunded', 'refund_verifying',
            ])->default('pending')->change();
        });
    }

    public function down(): void
    {
        // Never silently truncate a financial state during rollback.
        if (DB::table('clinic_billing')->whereIn('payment_status', ['partially_refunded', 'refund_verifying'])->exists()) {
            throw new RuntimeException('Cannot remove refund states while invoices still use them.');
        }

        Schema::table('clinic_billing', function (Blueprint $table): void {
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending')->change();
        });
    }
};
