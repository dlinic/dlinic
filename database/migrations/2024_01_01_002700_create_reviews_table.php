<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: reviews
 * الوصف: تقييمات المرضى للعيادة بعد اكتمال الموعد
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete()->unique(); // معرف الموعد (تقييم واحد فقط لكل موعد)
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete(); // معرف المريض المُقيِّم
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // معرف العيادة المُقيَّمة
            $table->unsignedTinyInteger('rating'); // التقييم من 1 إلى 5 نجوم
            $table->text('comment')->nullable(); // تعليق المريض الاختياري
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
