<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * National ID / passport on the app account (encrypted, one account per document).
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('tenancy.central_connection', 'central'));
        if (! $schema->hasTable('patient_global_profiles') || $schema->hasColumn('patient_global_profiles', 'national_id_hash')) {
            return;
        }

        $schema->table('patient_global_profiles', function (Blueprint $table) {
            $table->string('id_document_type', 20)->nullable()->after('gender');
            $table->text('national_id')->nullable()->after('id_document_type');
            $table->char('national_id_hash', 64)->nullable()->unique()->after('national_id');
        });
    }

    public function down(): void
    {
        $schema = Schema::connection(config('tenancy.central_connection', 'central'));
        if (! $schema->hasColumn('patient_global_profiles', 'national_id_hash')) {
            return;
        }

        $schema->table('patient_global_profiles', function (Blueprint $table) {
            $table->dropUnique(['national_id_hash']);
            $table->dropColumn(['id_document_type', 'national_id', 'national_id_hash']);
        });
    }
};
