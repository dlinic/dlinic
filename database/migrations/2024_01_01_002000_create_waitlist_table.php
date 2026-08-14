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
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // معرف العيادة
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // معرف الفرع
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete(); // معرف المريض
            $table->date('preferred_date')->nullable(); // التاريخ المفضل للمريض
            $table->enum('status', ['waiting', 'notified', 'converted', 'expired'])->default('waiting'); // حالة الانتظار
            $table->timestamps(); // تاريخ الإنشاء والتحديث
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
