<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: video_categories
 * الوصف: تصنيفات الفيديوهات للعيادة
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('video_categories')) {
        Schema::create('video_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable()->index();
            $table->string('name');
            $table->timestamps();
        });
            }
    }

    public function down(): void
    {
        Schema::dropIfExists('video_categories');
    }
};
