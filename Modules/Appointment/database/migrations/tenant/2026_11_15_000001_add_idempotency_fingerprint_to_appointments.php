<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('tenancy.tenant_connection', 'tenant'));
        if (! $schema->hasTable('appointments')) {
            return;
        }
        if (! $schema->hasColumn('appointments', 'idempotency_key')) {
            $schema->table('appointments', function (Blueprint $table) {
                $table->string('idempotency_key', 120)->nullable();
            });
        }
        $indexes = collect($schema->getIndexes('appointments'))->pluck('name');
        if (! $indexes->contains('appointments_clinic_idempotency_unique')) {
            $schema->table('appointments', function (Blueprint $table) {
                $table->unique(['clinic_id', 'idempotency_key'], 'appointments_clinic_idempotency_unique');
            });
        }
        if (! $schema->hasColumn('appointments', 'idempotency_fingerprint')) {
            $schema->table('appointments', function (Blueprint $table) {
                $table->string('idempotency_fingerprint', 64)->nullable()->after('idempotency_key');
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection(config('tenancy.tenant_connection', 'tenant'));
        if ($schema->hasTable('appointments') && $schema->hasColumn('appointments', 'idempotency_fingerprint')) {
            $schema->table('appointments', function (Blueprint $table) {
                $table->dropColumn('idempotency_fingerprint');
            });
        }
    }
};
