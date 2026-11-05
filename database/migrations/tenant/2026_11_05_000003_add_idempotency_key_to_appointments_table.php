<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('appointments') || Schema::hasColumn('appointments', 'idempotency_key')) {
            return;
        }

        Schema::table('appointments', function (Blueprint $table): void {
            $table->string('idempotency_key', 120)->nullable()->after('notes');
            $table->unique(['clinic_id', 'idempotency_key'], 'appointments_clinic_idempotency_unique');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('appointments') && Schema::hasColumn('appointments', 'idempotency_key')) {
            Schema::table('appointments', function (Blueprint $table): void {
                $table->dropUnique('appointments_clinic_idempotency_unique');
                $table->dropColumn('idempotency_key');
            });
        }
    }
};
