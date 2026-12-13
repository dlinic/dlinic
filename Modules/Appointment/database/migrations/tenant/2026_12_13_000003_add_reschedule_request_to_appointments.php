<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A patient's move of a booking that waits for the clinic's approval: when it was asked,
 * and the time it moved from (restored if the clinic declines).
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());
        if (! $schema->hasTable('appointments') || $schema->hasColumn('appointments', 'reschedule_requested_at')) {
            return;
        }
        $schema->table('appointments', function (Blueprint $table) {
            $table->timestamp('reschedule_requested_at')->nullable();
            $table->date('previous_appointment_date')->nullable();
            $table->time('previous_start_time')->nullable();
            $table->time('previous_end_time')->nullable();
        });
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());
        if ($schema->hasColumn('appointments', 'reschedule_requested_at')) {
            $schema->table('appointments', function (Blueprint $table) {
                $table->dropColumn(['reschedule_requested_at', 'previous_appointment_date', 'previous_start_time', 'previous_end_time']);
            });
        }
    }
};
