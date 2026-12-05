<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: payments
 * الوصف: مدفوعات المرضى الإلكترونية عبر Paymob
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة
            $table->foreignId('appointment_id')->nullable()->constrained(); // معرف الموعد المرتبط بالدفعة
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete(); // معرف المريض الدافع
            $table->decimal('amount', 10, 2); // مبلغ الدفعة
            $table->decimal('refunded_amount', 10, 2)->default(0.00); // المبلغ المسترد
            $table->string('refund_reason', 255)->nullable(); // سبب الاسترداد
            $table->timestamp('refunded_at')->nullable();
            $table->string('refund_type', 50)->nullable(); // نوع الاسترداد (full, partial)
            $table->string('currency', 10)->default('EGP'); // عملة الدفع
            $table->string('payment_method', 50)->default('cash'); // طريقة الدفع (cash, card, wallet)
            $table->string('gateway_name', 50)->default('paymob'); // بوابة الدفع
            $table->string('paymob_order_id')->unique()->nullable(); // رقم الطلب في نظام Paymob
            $table->string('transaction_id')->unique()->nullable(); // رقم العملية المالية
            $table->string('idempotency_token', 100)->nullable()->index(); // توكن منع التكرار
            $table->text('checkout_url')->nullable(); // رابط بوابة الدفع
            $table->text('payment_token')->nullable(); // توكن المعاملة المؤقت
            $table->string('status', 50)->default('pending'); // حالة الدفع
            $table->timestamp('paid_at')->nullable(); // تاريخ إتمام الدفع فعليًا
            $table->json('gateway_response')->nullable(); // استجابة بوابة الدفع الخام
            $table->unsignedBigInteger('collected_by')->nullable(); // الموظف المستلم في الكاش
            $table->timestamps(); // تاريخ الإنشاء والتحديث

            $table->index(['clinic_id', 'status'], 'payments_clinic_status_idx');
            $table->index(['clinic_id', 'paid_at'], 'payments_clinic_paid_at_idx');
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
