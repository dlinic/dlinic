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
        if (!Schema::hasTable('video_calls')) {
        Schema::create('video_calls', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete(); // معرف الموعد المرتبط بالمكالمة
            $table->foreignId('clinic_staff_id')->nullable()->constrained('clinic_staff')->nullOnDelete(); // معرف الطبيب
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete(); // معرف المريض
            $table->string('patient_name')->nullable(); // اسم المريض
            $table->string('patient_phone')->nullable(); // هاتف المريض
            $table->enum('booked_by_type', ['patient', 'staff'])->default('patient'); // جهة الحجز
            $table->unsignedBigInteger('booked_by_id')->nullable(); // معرف القائم بالحجز
            $table->date('call_date')->nullable(); // تاريخ المكالمة
            $table->time('start_time')->nullable(); // وقت البداية
            $table->time('end_time')->nullable(); // وقت النهاية
            $table->string('room_id'); // معرف غرفة المكالمة عند مزوّد الخدمة
            $table->string('call_token', 64)->nullable()->unique(); // توكن دخول الغرفة
            $table->enum('status', ['scheduled', 'ongoing', 'ended', 'missed'])->default('scheduled'); // حالة المكالمة
            $table->string('call_status', 30)->default('pending_approval'); // تفصيل حالة المكالمة
            $table->enum('payment_status', ['unpaid', 'paid', 'refunded', 'failed'])->default('unpaid'); // حالة الدفع
            $table->enum('refund_status', ['none', 'pending', 'processed', 'failed'])->default('none'); // حالة الاسترداد
            $table->timestamp('payment_deadline_at')->nullable(); // مهلة السداد
            $table->string('payment_reference')->nullable(); // مرجع العملية المالية
            $table->decimal('paid_amount', 10, 2)->default(0.00); // المبلغ المدفوع
            $table->text('rejection_reason')->nullable(); // سبب الرفض
            $table->text('cancellation_reason')->nullable(); // سبب الإلغاء
            $table->date('rescheduled_to_date')->nullable(); // تاريخ إعادة الجدولة
            $table->time('rescheduled_to_start_time')->nullable(); // وقت البداية بعد الجدولة
            $table->time('rescheduled_to_end_time')->nullable(); // وقت النهاية بعد الجدولة
            $table->enum('rescheduled_by', ['staff', 'patient'])->nullable(); // القائم بإعادة الجدولة
            $table->timestamp('started_at')->nullable(); // وقت بدء المكالمة فعليًا
            $table->timestamp('ended_at')->nullable(); // وقت انتهاء المكالمة
            $table->timestamp('access_expires_at')->nullable();
            $table->timestamps(); // تاريخ الإنشاء والتحديث
            $table->index(['clinic_id', 'appointment_id'], 'video_calls_clinic_appointment_idx');
        });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('video_calls');
    }
};
