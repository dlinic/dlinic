<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('slot_reservations')) {
            return;
        }

        Schema::create('slot_reservations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->index();
            $table->unsignedBigInteger('branch_id')->index();
            $table->unsignedBigInteger('clinic_staff_id')->nullable()->index();
            $table->date('appointment_date');
            $table->time('start_time');
            $table->unsignedBigInteger('appointment_id')->nullable()->index();
            $table->string('state', 20)->default('held');
            $table->timestamps();
            $table->unique(
                ['clinic_id', 'branch_id', 'clinic_staff_id', 'appointment_date', 'start_time'],
                'slot_reservations_identity_unique'
            );
            $table->index(['clinic_id', 'appointment_date', 'state'], 'slot_reservations_calendar_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slot_reservations');
    }
};
