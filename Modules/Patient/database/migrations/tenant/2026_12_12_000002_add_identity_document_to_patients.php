<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * National ID / passport on clinic patient files (encrypted, looked up by hash),
 * and phone becomes optional: a child under 16 may have no phone of their own.
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());

        $schema->table('patients', function (Blueprint $table) use ($schema) {
            if (! $schema->hasColumn('patients', 'id_document_type')) {
                $table->string('id_document_type', 20)->nullable()->after('gender');
            }
            if (! $schema->hasColumn('patients', 'national_id')) {
                $table->text('national_id')->nullable()->after('id_document_type');
            }
            if (! $schema->hasColumn('patients', 'national_id_hash')) {
                $table->char('national_id_hash', 64)->nullable()->after('national_id');
                $table->index(['clinic_id', 'national_id_hash'], 'patients_clinic_national_id_idx');
                $table->index('national_id_hash', 'patients_national_id_hash_idx');
            }
        });

        $schema->table('patients', function (Blueprint $table) {
            $table->string('phone')->nullable()->change();
        });
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());

        $schema->table('patients', function (Blueprint $table) {
            $table->dropIndex('patients_clinic_national_id_idx');
            $table->dropIndex('patients_national_id_hash_idx');
            $table->dropColumn(['id_document_type', 'national_id', 'national_id_hash']);
        });
    }
};
