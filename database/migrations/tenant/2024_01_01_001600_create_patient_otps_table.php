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
        if (!Schema::hasTable('patient_otps')) {
        Schema::create('patient_otps', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            // Note: clinic_id is intentionally nullable and no foreign key constraint is added
            // due to multi-database tenant topologies where tenant DBs may be isolated from central DBs.
            $table->unsignedBigInteger('clinic_id')->nullable()->index();
            $table->foreignId('patient_id')->nullable()->constrained()->cascadeOnDelete(); // معرف المريض (فارغ إذا كانت أول محاولة دخول قبل التسجيل)
            // الغرض من الكود: تسجيل جديد (Register/الهوية العامة)، أو استرجاع كلمة
            // مرور منسية (يشمل الطاقم أيضًا بعد التراجع عن قرار "بلا استرجاع ذاتي").
            $table->enum('purpose', ['registration', 'password_reset'])->default('registration'); // الغرض من الكود
            $table->foreignId('staff_id')->nullable()->constrained('clinic_staff')->cascadeOnDelete(); // معرف الموظف (فقط عند purpose = password_reset لحساب Staff)
            $table->string('phone'); // رقم الجوال المرسل له الكود
            $table->string('code'); // كود التحقق
            $table->timestamp('expires_at'); // تاريخ ووقت انتهاء صلاحية الكود
            $table->boolean('is_used')->default(false); // هل تم استخدام الكود من قبل
            $table->timestamps(); // تاريخ الإنشاء والتحديث

            // Calculated query indexes for fast lookups, tenancy isolation, and rate limiting
            $table->index(['phone', 'purpose', 'is_used', 'expires_at'], 'patient_otps_lookup_idx');
            $table->index(['clinic_id', 'phone', 'purpose', 'is_used'], 'patient_otps_clinic_lookup_idx');
            $table->index(['phone', 'created_at'], 'patient_otps_phone_created_idx');
        });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('patient_otps');
    }
};
