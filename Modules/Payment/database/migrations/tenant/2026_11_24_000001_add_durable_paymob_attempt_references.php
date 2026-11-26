<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payments') || Schema::hasColumn('payments', 'attempt_reference')) {
            return;
        }

        Schema::table('payments', function (Blueprint $table): void {
            $table->uuid('attempt_reference')->nullable();
            $table->unique('attempt_reference', 'payments_attempt_reference_unique');
            $table->unsignedBigInteger('doctor_gateway_id')->nullable()->index();
            $table->char('credential_generation', 64)->nullable();
            $table->string('attempt_integration_id', 100)->nullable();
            $table->unsignedBigInteger('attempt_amount_minor_units')->nullable();
            $table->timestamp('attempt_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('payments') || ! Schema::hasColumn('payments', 'attempt_reference')) {
            return;
        }

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique('payments_attempt_reference_unique');
            $table->dropIndex(['doctor_gateway_id']);
            $table->dropColumn([
                'attempt_reference',
                'doctor_gateway_id',
                'credential_generation',
                'attempt_integration_id',
                'attempt_amount_minor_units',
                'attempt_expires_at',
            ]);
        });
    }
};
