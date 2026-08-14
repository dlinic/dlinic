<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: appointments
 * الوصف: مواعيد وحجوزات المرضى
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // معرف العيادة
            $table->foreignId('branch_id')->constrained(); // معرف الفرع
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete(); // معرف المريض
            $table->foreignId('clinic_staff_id')->nullable()->constrained('clinic_staff'); // معرف الطبيب المعالج
            $table->date('appointment_date'); // تاريخ الموعد
            $table->time('start_time'); // وقت بداية الموعد
            $table->time('end_time'); // وقت نهاية الموعد
            $table->enum('status', ['pending', 'confirmed', 'rejected', 'rescheduled', 'cancelled', 'completed', 'no_show'])->default('pending'); // حالة الحجز
            $table->text('notes')->nullable(); // ملاحظات المريض عند الحجز
            $table->string('rejection_reason')->nullable(); // سبب الرفض (إن وجد)
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
