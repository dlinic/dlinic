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
        Schema::create('video_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable()->index();
            $table->string('name');
            $table->string('name_en')->nullable(); // English name
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_categories');
    }
};
