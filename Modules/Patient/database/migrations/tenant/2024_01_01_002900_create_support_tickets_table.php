<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: support_tickets
 * الوصف: تذاكر الدعم الفني المقدَّمة من العيادات
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::hasTable('support_tickets')) {
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة صاحبة التذكرة
            $table->string('subject'); // موضوع التذكرة
            $table->text('description'); // وصف المشكلة
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium'); // أولوية التذكرة
            $table->enum('status', ['open', 'in_progress', 'resolved', 'closed'])->default('open'); // حالة التذكرة
            $table->unsignedBigInteger('assigned_to')->nullable()->index(); // موظف الدعم الفني المسؤول عن التذكرة
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
    }
};
