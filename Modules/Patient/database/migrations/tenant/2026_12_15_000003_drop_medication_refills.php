<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The medication refill feature is removed: its request table and the refill
// columns on prescriptions go (both were empty in production).
return new class extends Migration
{
    private const COLUMNS = ['is_refillable', 'refills_allowed', 'refills_used'];

    public function up(): void
    {
        Schema::dropIfExists('medication_refill_requests');

        if (Schema::hasTable('prescriptions')) {
            $present = array_values(array_filter(self::COLUMNS, fn ($c) => Schema::hasColumn('prescriptions', $c)));
            if ($present !== []) {
                Schema::table('prescriptions', function (Blueprint $table) use ($present) {
                    $table->dropColumn($present);
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('prescriptions') && ! Schema::hasColumn('prescriptions', 'is_refillable')) {
            Schema::table('prescriptions', function (Blueprint $table) {
                $table->boolean('is_refillable')->default(false);
                $table->unsignedTinyInteger('refills_allowed')->default(0);
                $table->unsignedTinyInteger('refills_used')->default(0);
            });
        }
    }
};
