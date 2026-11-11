<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('appointments')) {
            return;
        }

        Schema::table('appointments', function (Blueprint $table) {
            if (! Schema::hasColumn('appointments', 'cancellation_category')) {
                $table->string('cancellation_category', 50)->nullable()->index();
            }
            if (! Schema::hasColumn('appointments', 'cancellation_reason')) {
                $table->text('cancellation_reason')->nullable();
            }
            if (! Schema::hasColumn('appointments', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable();
            }
            if (! Schema::hasColumn('appointments', 'attendance_reminder_24h_sent_at')) {
                $table->timestamp('attendance_reminder_24h_sent_at')->nullable()->index();
            }
            if (! Schema::hasColumn('appointments', 'attendance_reminder_2h_sent_at')) {
                $table->timestamp('attendance_reminder_2h_sent_at')->nullable()->index();
            }
            if (! Schema::hasColumn('appointments', 'confirmed_by_patient_at')) {
                $table->timestamp('confirmed_by_patient_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('appointments')) {
            return;
        }

        Schema::table('appointments', function (Blueprint $table) {
            $columns = [
                'cancellation_category',
                'cancellation_reason',
                'cancelled_at',
                'attendance_reminder_24h_sent_at',
                'attendance_reminder_2h_sent_at',
                'confirmed_by_patient_at',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('appointments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
