<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: stories
 * الوصف: ستوريز العيادة التثقيفية اليومية (صلاحيتها 24 ساعة فقط)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->index();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('title')->nullable(); // عنوان الستوري
            $table->string('title_en')->nullable(); // English title
            $table->string('video_path'); // مسار ملف الفيديو
            $table->unsignedInteger('duration_seconds'); // مدة الستوري بالثواني (حد أقصى 60 ثانية)
            $table->unsignedInteger('views_count')->default(0); // عدد المشاهدات
            $table->unsignedInteger('likes_count')->default(0); // عدد الإعجابات
            $table->timestamp('uploaded_at')->useCurrent(); // تاريخ النشر
            $table->timestamp('expires_at')->nullable(); // تاريخ الحذف والانتهاء (24 ساعة من تاريخ النشر)
            $table->string('moderation_status')->default('approved')->index();
            $table->text('moderation_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stories');
    }
};
