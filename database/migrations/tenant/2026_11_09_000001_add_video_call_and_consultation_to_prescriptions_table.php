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
        if (Schema::hasTable('prescriptions')) {
            Schema::table('prescriptions', function (Blueprint $table) {
                if (! Schema::hasColumn('prescriptions', 'appointment_id')) {
                    $table->foreignId('appointment_id')->nullable()->after('doctor_id')->constrained('appointments')->nullOnDelete();
                }
                if (! Schema::hasColumn('prescriptions', 'video_call_id')) {
                    $table->foreignId('video_call_id')->nullable()->after('appointment_id')->constrained('video_calls')->nullOnDelete();
                }
                if (! Schema::hasColumn('prescriptions', 'is_refillable')) {
                    $table->boolean('is_refillable')->default(false)->after('notes');
                }
                if (! Schema::hasColumn('prescriptions', 'refills_allowed')) {
                    $table->unsignedTinyInteger('refills_allowed')->default(0)->after('is_refillable');
                }
                if (! Schema::hasColumn('prescriptions', 'refills_used')) {
                    $table->unsignedTinyInteger('refills_used')->default(0)->after('refills_allowed');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('prescriptions')) {
            Schema::table('prescriptions', function (Blueprint $table) {
                if (Schema::hasColumn('prescriptions', 'video_call_id')) {
                    $table->dropConstrainedForeignId('video_call_id');
                }
                if (Schema::hasColumn('prescriptions', 'appointment_id')) {
                    $table->dropConstrainedForeignId('appointment_id');
                }
            });
        }
    }
};
