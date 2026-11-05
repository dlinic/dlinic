<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جداول تفاعلات فيديوهات العيادة:
 * 1. clinic_video_likes (الإعجابات)
 * 2. clinic_video_saves (الحفظ في القائمة)
 * 3. clinic_video_views (سجل المشاهدات)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('clinic_video_likes')) {
        // 1. جدول الإعجابات
        Schema::create('clinic_video_likes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable()->index();
            $table->foreignId('clinic_video_id')->constrained('clinic_videos')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['clinic_video_id', 'patient_id'], 'clinic_video_likes_unique');
        });

        // 2. جدول حفظ الفيديو في القائمة
        Schema::create('clinic_video_saves', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable()->index();
            $table->foreignId('clinic_video_id')->constrained('clinic_videos')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['clinic_video_id', 'patient_id'], 'clinic_video_saves_unique');
        });

        // 3. جدول تتبع المشاهدات
        Schema::create('clinic_video_views', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable()->index();
            $table->foreignId('clinic_video_id')->constrained('clinic_videos')->cascadeOnDelete();
            $table->unsignedBigInteger('patient_id')->nullable()->index();
            $table->unsignedInteger('seconds_watched')->default(0);
            $table->boolean('counted')->default(true);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });
            }
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_video_views');
        Schema::dropIfExists('clinic_video_saves');
        Schema::dropIfExists('clinic_video_likes');
    }
};
