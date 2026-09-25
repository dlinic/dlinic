<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: clinic_video_settings
 * الوصف: إعدادات استشارات الفيديو عن بُعد للعيادة
 */
return new class extends Migration
{
    public function up(): void
    {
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
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_video_settings');
    }
};
