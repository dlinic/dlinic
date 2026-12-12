<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One phone number can belong to several patients of the same clinic (a mother booking her
 * children with her own number). The (clinic_id, phone) unique key becomes a plain lookup index.
 */
return new class extends Migration
{
    private const UNIQUE = 'patients_clinic_id_phone_unique';

    private const LOOKUP = 'patients_clinic_phone_lookup_idx';

    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());
        if (! $schema->hasTable('patients')) {
            return;
        }

        $names = collect($schema->getIndexes('patients'))->pluck('name')->all();

        // Add the lookup index before dropping the unique key, so (clinic_id, phone) searches stay indexed.
        if (! in_array(self::LOOKUP, $names, true)) {
            $schema->table('patients', fn (Blueprint $table) => $table->index(['clinic_id', 'phone'], self::LOOKUP));
        }
        if (in_array(self::UNIQUE, $names, true)) {
            $schema->table('patients', fn (Blueprint $table) => $table->dropUnique(self::UNIQUE));
        }
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());
        if (! $schema->hasTable('patients')) {
            return;
        }

        $names = collect($schema->getIndexes('patients'))->pluck('name')->all();
        // Only restorable while no phone is shared inside a clinic.
        if (! in_array(self::UNIQUE, $names, true)) {
            $schema->table('patients', fn (Blueprint $table) => $table->unique(['clinic_id', 'phone'], self::UNIQUE));
        }
        if (in_array(self::LOOKUP, $names, true)) {
            $schema->table('patients', fn (Blueprint $table) => $table->dropIndex(self::LOOKUP));
        }
    }
};
