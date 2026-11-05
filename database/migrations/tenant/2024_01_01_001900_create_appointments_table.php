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
        if (!Schema::hasTable('appointments')) {
            Schema::create('appointments', function (Blueprint $table) {
                $table->id(); // المعرف الفريد
                $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة
                $table->foreignId('branch_id')->constrained(); // معرف الفرع
                $table->foreignId('patient_id')->constrained()->cascadeOnDelete(); // معرف المريض
                $table->foreignId('clinic_staff_id')->nullable()->constrained('clinic_staff'); // معرف الطبيب المعالج
                $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete(); // معرف الخدمة الطبية
                $table->date('appointment_date'); // تاريخ الموعد
                $table->time('start_time'); // وقت بداية الموعد
                $table->time('end_time'); // وقت نهاية الموعد
                $table->enum('status', ['pending', 'confirmed', 'rejected', 'rescheduled', 'cancelled', 'completed', 'no_show'])->default('pending'); // حالة الحجز
                $table->string('payment_method', 50)->default('cash'); // طريقة الدفع
                $table->string('payment_status', 50)->default('unpaid'); // حالة الدفع
                $table->decimal('paid_amount', 10, 2)->nullable(); // المبلغ المدفوع
                $table->decimal('deposit_amount', 10, 2)->nullable(); // مبلغ العربون
                $table->decimal('remaining_amount', 10, 2)->nullable(); // المبلغ المتبقي
                $table->boolean('is_followup')->default(false); // هل الموعد استشارة متابعة
                $table->timestamp('payment_deadline_at')->nullable(); // الموعد النهائي للسداد
                $table->timestamp('payment_reminder_sent_at')->nullable(); // وقت إرسال تذكير الدفع
                $table->text('notes')->nullable(); // ملاحظات المريض عند الحجز
                $table->string('rejection_reason')->nullable(); // سبب الرفض (إن وجد)
                $table->timestamps(); // تاريخ الإنشاء والتحديث

                $table->index(['clinic_id', 'status'], 'appointments_clinic_status_idx');
                $table->index(['clinic_id', 'appointment_date'], 'appointments_clinic_date_idx');
            });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
