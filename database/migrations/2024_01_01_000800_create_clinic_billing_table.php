<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: clinic_billing
 * الوصف: اشتراكات وفواتير العيادات تجاه المنصة (منفصلة عن مدفوعات المرضى)
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('clinic_billing', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // معرف العيادة
            $table->foreignId('package_id')->constrained(); // معرف الباقة المشترك بها
            $table->decimal('amount', 10, 2); // مبلغ الفاتورة
            $table->enum('billing_cycle', ['monthly', 'yearly']); // دورية الاشتراك
            $table->date('starts_at'); // تاريخ بداية الاشتراك
            $table->date('ends_at'); // تاريخ نهاية الاشتراك
            $table->boolean('auto_renew')->default(false); // هل التجديد تلقائي
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending'); // حالة دفع الفاتورة
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('clinic_billing');
    }
};
