<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: video_calls_schedules
 * الوصف: مواعيد توافر الأطباء لاستشارات الفيديو
 */
return new class extends Migration
{
    public function up(): void
    {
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

    public function down(): void
    {
        Schema::dropIfExists('video_calls_schedules');
    }
};
