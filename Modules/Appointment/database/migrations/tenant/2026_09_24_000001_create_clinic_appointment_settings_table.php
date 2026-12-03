<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('clinic_appointment_settings')) {
            Schema::create('clinic_appointment_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->nullable()->index();
                $table->boolean('is_time_slot_enabled')->default(true);
                $table->unsignedSmallInteger('booking_window_days')->nullable()->default(7);
                $table->boolean('requires_approval')->default(false);
                $table->unsignedInteger('payment_timeout_hours')->default(10);
                $table->unsignedInteger('followup_window_days')->default(14);
                $table->decimal('followup_fee', 10, 2)->default(0.00);
                $table->string('deposit_type', 20)->default('none');
                $table->decimal('deposit_amount', 10, 2)->default(0.00);
            $table->json('preparation_instructions')->nullable();
            $table->json('preparation_instructions_en')->nullable(); // English preparation instructions
            $table->unsignedSmallInteger('cancellation_refund_days')->default(0);
            $table->unsignedSmallInteger('cancellation_refund_hours')->default(0);
            $table->boolean('vacation_mode')->default(false);
            $table->text('vacation_message')->nullable();
            $table->text('vacation_message_en')->nullable(); // English vacation message
                $table->timestamps();

                $table->unique('clinic_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_appointment_settings');
    }
};
