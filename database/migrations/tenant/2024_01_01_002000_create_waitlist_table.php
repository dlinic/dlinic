<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: waitlist
 * الوصف: قائمة انتظار المرضى عند عدم توفر موعد
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('waitlist', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // معرف الفرع
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete(); // معرف المريض
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete(); // معرف الخدمة الطبية
            $table->date('preferred_date')->nullable(); // التاريخ المفضل للمريض
            $table->enum('status', ['waiting', 'notified', 'converted', 'expired'])->default('waiting'); // حالة الانتظار
            $table->timestamps(); // تاريخ الإنشاء والتحديث

            $table->index(['clinic_id', 'status'], 'waitlist_clinic_status_idx');
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('waitlist');
    }
};
