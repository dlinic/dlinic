<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('clinic_billing')) {
            return;
        }

        Schema::table('clinic_billing', function (Blueprint $table): void {
            if (! Schema::hasColumn('clinic_billing', 'activation_mode')) {
                $table->string('activation_mode', 32)->nullable()->default('after_current')->after('invoice_type');
            }
            if (! Schema::hasColumn('clinic_billing', 'payment_method')) {
                $table->string('payment_method', 32)->nullable()->after('payment_status');
            }
            if (! Schema::hasColumn('clinic_billing', 'paymob_order_id')) {
                $table->string('paymob_order_id', 64)->nullable()->index()->after('paymob_transaction_id');
            }
            if (! Schema::hasColumn('clinic_billing', 'initiated_by_staff_id')) {
                $table->unsignedBigInteger('initiated_by_staff_id')->nullable()->after('collected_by');
            }
            if (! Schema::hasColumn('clinic_billing', 'activation_metadata')) {
                $table->json('activation_metadata')->nullable()->after('collection_reason');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('clinic_billing')) {
            return;
        }

        Schema::table('clinic_billing', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('clinic_billing', 'activation_mode') ? 'activation_mode' : null,
                Schema::hasColumn('clinic_billing', 'payment_method') ? 'payment_method' : null,
                Schema::hasColumn('clinic_billing', 'paymob_order_id') ? 'paymob_order_id' : null,
                Schema::hasColumn('clinic_billing', 'initiated_by_staff_id') ? 'initiated_by_staff_id' : null,
                Schema::hasColumn('clinic_billing', 'activation_metadata') ? 'activation_metadata' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
