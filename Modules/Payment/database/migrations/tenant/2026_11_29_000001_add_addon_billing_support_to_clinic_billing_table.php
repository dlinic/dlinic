<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to support one-time add-on invoices alongside subscription invoices.
     */
    public function up(): void
    {
        if (! Schema::hasTable('clinic_billing')) {
            return;
        }

        Schema::table('clinic_billing', function (Blueprint $table): void {
            if (! Schema::hasColumn('clinic_billing', 'feature_id')) {
                $table->unsignedBigInteger('feature_id')->nullable()->after('package_id')->index();
            }

            if (! Schema::hasColumn('clinic_billing', 'invoice_type')) {
                $table->string('invoice_type', 20)->default('subscription')->after('feature_id')->index();
            }

            $table->string('billing_cycle', 20)->default('monthly')->change();
            $table->date('ends_at')->nullable()->change();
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
            if (Schema::hasColumn('clinic_billing', 'invoice_type')) {
                $table->dropIndex(['invoice_type']);
                $table->dropColumn('invoice_type');
            }

            if (Schema::hasColumn('clinic_billing', 'feature_id')) {
                $table->dropIndex(['feature_id']);
                $table->dropColumn('feature_id');
            }
        });
    }
};
