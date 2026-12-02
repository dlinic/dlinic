<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to add renewal idempotency and manual collection audit columns.
     */
    public function up(): void
    {
        if (! Schema::hasTable('clinic_billing')) {
            return;
        }

        Schema::table('clinic_billing', function (Blueprint $table): void {
            if (! Schema::hasColumn('clinic_billing', 'renewed_from_billing_id')) {
                $table->unsignedBigInteger('renewed_from_billing_id')->nullable()->after('invoice_type')->unique();
            }

            if (! Schema::hasColumn('clinic_billing', 'payment_reference')) {
                $table->string('payment_reference', 120)->nullable()->after('payment_status');
            }

            if (! Schema::hasColumn('clinic_billing', 'collection_reason')) {
                $table->string('collection_reason', 500)->nullable()->after('payment_reference');
            }

            if (! Schema::hasColumn('clinic_billing', 'collected_by')) {
                $table->unsignedBigInteger('collected_by')->nullable()->after('collection_reason')->index();
            }

            if (! Schema::hasColumn('clinic_billing', 'collected_at')) {
                $table->timestamp('collected_at')->nullable()->after('collected_by');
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
            if (Schema::hasColumn('clinic_billing', 'collected_at')) {
                $table->dropColumn('collected_at');
            }

            if (Schema::hasColumn('clinic_billing', 'collected_by')) {
                $table->dropIndex(['collected_by']);
                $table->dropColumn('collected_by');
            }

            if (Schema::hasColumn('clinic_billing', 'collection_reason')) {
                $table->dropColumn('collection_reason');
            }

            if (Schema::hasColumn('clinic_billing', 'payment_reference')) {
                $table->dropColumn('payment_reference');
            }

            if (Schema::hasColumn('clinic_billing', 'renewed_from_billing_id')) {
                $table->dropUnique(['renewed_from_billing_id']);
                $table->dropColumn('renewed_from_billing_id');
            }
        });
    }
};
