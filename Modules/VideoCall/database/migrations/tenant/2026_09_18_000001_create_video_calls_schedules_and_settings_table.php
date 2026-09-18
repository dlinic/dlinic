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
        // 1. Clinic Video Settings
        if (!Schema::hasTable('clinic_video_settings')) {
            Schema::create('clinic_video_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->nullable()->index();
                $table->enum('booking_mode', ['require_approval', 'auto_confirm'])->default('require_approval');
                $table->decimal('consultation_fee', 10, 2)->default(300.00);
                $table->unsignedSmallInteger('duration_minutes')->default(30);
                $table->unsignedSmallInteger('payment_window_hours')->default(3);
                $table->boolean('is_enabled')->default(true);
                $table->timestamps();

                $table->unique('clinic_id');
            });
        }

        // 2. Video Calls Schedules (without branch_id)
        if (!Schema::hasTable('video_calls_schedules')) {
            Schema::create('video_calls_schedules', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->nullable()->index();
                $table->foreignId('clinic_staff_id')->nullable()->constrained('clinic_staff')->nullOnDelete();
                $table->enum('day_of_week', [
                    'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'
                ]);
                $table->time('start_time');
                $table->time('end_time');
                $table->unsignedSmallInteger('slot_duration')->default(30); // in minutes
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['clinic_id', 'day_of_week', 'is_active']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('video_calls_schedules');
        Schema::dropIfExists('clinic_video_settings');
    }
};
