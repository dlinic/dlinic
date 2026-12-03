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
        if (!Schema::hasTable('clinic_billing')) {
        Schema::create('clinic_billing', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة
            $table->unsignedBigInteger('package_id')->nullable()->index(); // معرف الباقة المشترك بها
            $table->decimal('amount', 10, 2); // مبلغ الفاتورة
            $table->enum('billing_cycle', ['monthly', 'yearly']); // دورية الفاتورة
            $table->date('starts_at'); // تاريخ بداية الفاتورة
            $table->date('ends_at'); // تاريخ نهاية الفاتورة
            $table->boolean('auto_renew')->default(false); // هل التجديد تلقائي
            $table->unsignedInteger('months_count')->default(1); // عدد الشهور المشمولة في الفاتورة
            $table->decimal('discount_percent', 5, 2)->default(0); // نسبة الخصم (لو استُخدمت)
            $table->decimal('discount_amount', 10, 2)->default(0); // قيمة الخصم الثابتة (لو استُخدمت)
            $table->decimal('gross_amount', 10, 2)->default(0); // المبلغ الإجمالي قبل الخصم
            $table->decimal('net_amount', 10, 2)->default(0); // المبلغ الصافي بعد الخصم
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending'); // حالة دفع الفاتورة
            $table->string('activation_mode', 32)->nullable()->default('after_current'); // after_current | immediate
            $table->string('payment_method', 32)->nullable(); // card | wallet | cash
            $table->string('paymob_order_id', 64)->nullable()->index();
            $table->unsignedBigInteger('initiated_by_staff_id')->nullable();
            $table->json('activation_metadata')->nullable();
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('clinic_billing');
    }
};
