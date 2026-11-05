<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جداول تفاعلات ستوريز العيادة:
 * 1. story_likes (إعجابات الستوري)
 * 2. story_views (مشاهدات الستوري)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('story_likes')) {
        // 1. جدول الإعجابات
        Schema::create('story_likes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable()->index();
            $table->foreignId('story_id')->constrained('stories')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['story_id', 'patient_id'], 'story_likes_unique');
        });

        // 2. جدول تتبع المشاهدات (مشاهدة بمجرد فتح الستوري)
        Schema::create('story_views', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable()->index();
            $table->foreignId('story_id')->constrained('stories')->cascadeOnDelete();
            $table->unsignedBigInteger('patient_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });
            }
    }

    public function down(): void
    {
        Schema::dropIfExists('story_views');
        Schema::dropIfExists('story_likes');
    }
};
