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
            $table->foreignId('appointment_id')->nullable()->constrained(); // معرف الموعد المرتبط بالدفعة
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete(); // معرف المريض الدافع
            $table->decimal('amount', 10, 2); // مبلغ الدفعة
            $table->string('currency', 10)->default('EGP'); // عملة الدفع
            $table->string('paymob_order_id')->unique()->nullable(); // رقم الطلب في نظام Paymob
            $table->string('transaction_id')->unique()->nullable(); // رقم العملية المالية (لمنع التكرار)
            $table->enum('status', ['pending', 'paid', 'failed', 'refunded'])->default('pending'); // حالة الدفع (يُحدَّث عبر Webhook من الـ Backend)
            $table->timestamp('paid_at')->nullable(); // تاريخ إتمام الدفع فعليًا
            $table->timestamps(); // تاريخ الإنشاء والتحديث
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
