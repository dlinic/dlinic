<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * تعديل جدول: clinic_videos
 * الوصف: إضافة التصنيف، العنوان، الهاشتاجات (json)، وعدادات المشاهدات والإعجابات والحفظ
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinic_videos', function (Blueprint $table) {
            $table->foreignId('video_category_id')->nullable()->after('branch_id')->constrained('video_categories')->nullOnDelete();
            $table->string('title')->nullable()->after('video_category_id');
            $table->json('hashtags')->nullable()->after('description');
            $table->unsignedInteger('views_count')->default(0)->after('duration_seconds');
            $table->unsignedInteger('likes_count')->default(0)->after('views_count');
            $table->unsignedInteger('saves_count')->default(0)->after('likes_count');
        });
    }

    public function down(): void
    {
        Schema::table('clinic_videos', function (Blueprint $table) {
            $table->dropForeign(['video_category_id']);
            $table->dropColumn([
                'video_category_id',
                'title',
                'hashtags',
                'views_count',
                'likes_count',
                'saves_count',
            ]);
        });
    }
};
