<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: patient_otps
 * الوصف: رموز التحقق (OTP) الخاصة بدخول المرضى
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('patient_otps', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->foreignId('patient_id')->nullable()->constrained()->cascadeOnDelete(); // معرف المريض (فارغ إذا كانت أول محاولة دخول قبل التسجيل)
            $table->string('phone'); // رقم الجوال المرسل له الكود
            $table->string('code'); // كود التحقق
            $table->timestamp('expires_at'); // تاريخ ووقت انتهاء صلاحية الكود
            $table->boolean('is_used')->default(false); // هل تم استخدام الكود من قبل
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('patient_otps');
    }
};
