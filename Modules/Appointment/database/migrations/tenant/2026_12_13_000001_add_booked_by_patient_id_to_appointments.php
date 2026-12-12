<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A booking made by a family member for someone else: who booked it (gets booking news and pays).
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());
        if (! $schema->hasTable('appointments') || $schema->hasColumn('appointments', 'booked_by_patient_id')) {
            return;
        }
        $schema->table('appointments', function (Blueprint $table) {
            $table->unsignedBigInteger('booked_by_patient_id')->nullable()->after('patient_id');
            $table->index('booked_by_patient_id', 'appointments_booked_by_idx');
        });
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());
        if ($schema->hasColumn('appointments', 'booked_by_patient_id')) {
            $schema->table('appointments', function (Blueprint $table) {
                $table->dropIndex('appointments_booked_by_idx');
                $table->dropColumn('booked_by_patient_id');
            });
        }
    }
};
