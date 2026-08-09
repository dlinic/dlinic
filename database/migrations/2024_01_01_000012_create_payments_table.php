<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // مدفوعات المريض للكشف عن طريق Paymob
        Schema::create('payments', function (Blueprint $table) {
            $table->id(); // رقم العملية التلقائي
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // العيادة اللي المبلغ ليها
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete(); // الحجز المرتبط بالدفعة (اختياري)
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete(); // المريض اللي دفع
            $table->decimal('amount', 10, 2); // المبلغ المدفوع
            $table->string('currency', 3)->default('EGP'); // العملة (جنيه مصري افتراضيًا)
            $table->enum('status', ['pending', 'paid', 'failed', 'refunded'])->default('pending'); // حالة الدفع
            $table->string('paymob_order_id')->nullable(); // رقم الأوردر في نظام Paymob
            $table->string('paymob_transaction_id')->nullable(); // رقم العملية في نظام Paymob
            $table->string('integration_id')->nullable(); // معرّف بوابة الدفع المستخدمة في Paymob
            $table->timestamp('paid_at')->nullable(); // وقت إتمام الدفع فعليًا
            $table->timestamps(); // تاريخ الإنشاء والتعديل
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
