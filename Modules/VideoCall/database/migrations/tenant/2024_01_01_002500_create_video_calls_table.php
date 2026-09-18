<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: video_calls
 * الوصف: مكالمات الفيديو المرتبطة بالمواعيد
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('video_calls', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete(); // معرف الموعد المرتبط بالمكالمة
            $table->string('room_id'); // معرف غرفة المكالمة عند مزوّد الخدمة
            $table->enum('status', ['scheduled', 'ongoing', 'ended', 'missed'])->default('scheduled'); // حالة المكالمة
            $table->timestamp('started_at')->nullable(); // وقت بدء المكالمة فعليًا
            $table->timestamp('ended_at')->nullable(); // وقت انتهاء المكالمة
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('video_calls');
    }
};
