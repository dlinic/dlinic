<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('appointments')) {
            return;
        }
        if (! Schema::hasColumn('appointments', 'idempotency_key')) {
            Schema::table('appointments', function (Blueprint $table) {
                $table->string('idempotency_key', 120)->nullable();
            });
        }
        $indexes = collect(Schema::getIndexes('appointments'))->pluck('name');
        if (! $indexes->contains('appointments_clinic_idempotency_unique')) {
            Schema::table('appointments', function (Blueprint $table) {
                $table->unique(['clinic_id', 'idempotency_key'], 'appointments_clinic_idempotency_unique');
            });
        }
        if (! Schema::hasColumn('appointments', 'idempotency_fingerprint')) {
            Schema::table('appointments', function (Blueprint $table) {
                $table->string('idempotency_fingerprint', 64)->nullable()->after('idempotency_key');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('appointments') && Schema::hasColumn('appointments', 'idempotency_fingerprint')) {
            Schema::table('appointments', function (Blueprint $table) {
                $table->dropColumn('idempotency_fingerprint');
            });
        }
    }
};
