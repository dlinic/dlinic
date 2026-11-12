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
                $table->string('consultation_type', 30)->default('in_clinic');
                $table->text('visit_address')->nullable();
                $table->decimal('visit_latitude', 10, 7)->nullable();
                $table->decimal('visit_longitude', 10, 7)->nullable();
                $table->date('appointment_date'); // تاريخ الموعد
                $table->time('start_time'); // وقت بداية الموعد
                $table->time('end_time'); // وقت نهاية الموعد
                $table->enum('status', ['pending', 'confirmed', 'rejected', 'rescheduled', 'cancelled', 'completed', 'no_show'])->default('pending'); // حالة الحجز
                $table->unsignedSmallInteger('queue_number')->nullable();
                $table->string('queue_status', 30)->default('waiting');
                $table->timestamp('checked_in_at')->nullable();
                $table->timestamp('called_in_at')->nullable();
                $table->timestamp('served_at')->nullable();
                $table->string('payment_method', 50)->default('cash'); // طريقة الدفع
                $table->string('payment_status', 50)->default('unpaid'); // حالة الدفع
                $table->decimal('paid_amount', 10, 2)->nullable(); // المبلغ المدفوع
                $table->decimal('deposit_amount', 10, 2)->nullable(); // مبلغ العربون
                $table->decimal('remaining_amount', 10, 2)->nullable(); // المبلغ المتبقي
                $table->boolean('is_followup')->default(false); // هل الموعد استشارة متابعة
                $table->timestamp('payment_deadline_at')->nullable(); // الموعد النهائي للسداد
                $table->timestamp('payment_reminder_sent_at')->nullable(); // وقت إرسال تذكير الدفع
                $table->text('notes')->nullable(); // ملاحظات المريض عند الحجز
                $table->string('idempotency_key', 120)->nullable();
                $table->unsignedBigInteger('coupon_id')->nullable()->index();
                $table->string('coupon_code', 50)->nullable();
                $table->decimal('coupon_discount', 10, 2)->default(0);
                $table->timestamp('coupon_used_at')->nullable();
                $table->string('cancellation_category', 50)->nullable()->index();
                $table->text('cancellation_reason')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamp('attendance_reminder_24h_sent_at')->nullable()->index();
                $table->timestamp('attendance_reminder_2h_sent_at')->nullable()->index();
                $table->timestamp('confirmed_by_patient_at')->nullable();
                $table->string('rejection_reason')->nullable(); // سبب الرفض (إن وجد)
                $table->timestamps(); // تاريخ الإنشاء والتحديث

                $table->index(['clinic_id', 'status'], 'appointments_clinic_status_idx');
                $table->index(['clinic_id', 'appointment_date'], 'appointments_clinic_date_idx');
                $table->unique(['clinic_id', 'idempotency_key'], 'appointments_clinic_idempotency_unique');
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
