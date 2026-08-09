<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // فلوس العيادة اللي بتدفعها لك إنت (رسوم إنشاء + دعم سنوي)
        Schema::create('clinic_billing', function (Blueprint $table) {
            $table->id(); // رقم الفاتورة التلقائي
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // الفاتورة دي بتاعة أنهي عيادة
            $table->enum('type', ['setup_fee', 'annual_support', 'addon']); // نوع الفاتورة: رسوم إنشاء / دعم سنوي / إضافة خدمة
            $table->decimal('amount', 10, 2); // المبلغ المطلوب
            $table->enum('status', ['pending', 'paid', 'overdue'])->default('pending'); // حالة السداد
            $table->date('due_date')->nullable(); // آخر ميعاد للسداد
            $table->timestamp('paid_at')->nullable(); // وقت السداد الفعلي
            $table->timestamps(); // تاريخ الإنشاء والتعديل
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_billing');
    }
};
