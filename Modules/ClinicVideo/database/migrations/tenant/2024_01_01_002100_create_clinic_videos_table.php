<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: clinic_videos
 * الوصف: الفيديوهات التعريفية القصيرة للعيادة
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('clinic_videos', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete(); // معرف الفرع (إن كان الفيديو خاصًا بفرع معيّن)
            $table->unsignedBigInteger('video_category_id')->nullable();
            $table->string('title')->nullable();
            $table->string('title_en')->nullable(); // English title
            $table->string('video_path'); // مسار ملف الفيديو المخزّن
            $table->text('description')->nullable(); // وصف الفيديو
            $table->text('description_en')->nullable(); // English description
            $table->json('hashtags')->nullable();
            $table->json('hashtags_en')->nullable(); // English hashtags
            $table->unsignedInteger('duration_seconds'); // مدة الفيديو بالثواني (حد أقصى 60)
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('likes_count')->default(0);
            $table->unsignedInteger('saves_count')->default(0);
            $table->timestamp('uploaded_at')->useCurrent(); // تاريخ رفع الفيديو
            $table->timestamp('expires_at')->nullable(); // تاريخ انتهاء صلاحية الفيديو (يُحسب تلقائيًا: تاريخ الرفع + 7 أيام)
            $table->string('moderation_status')->default('approved')->index();
            $table->text('moderation_reason')->nullable();
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('clinic_videos');
    }
};
