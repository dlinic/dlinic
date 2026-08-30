<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: clinic_staff
 * الوصف: طاقم العيادة (الدكتور / السكرتيرة / التمريض)
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('clinic_staff', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // معرف العيادة
            $table->foreignId('role_id')->constrained(); // معرف الدور المرتبط (يحدد الصلاحيات الفعلية)
            $table->enum('staff_type', ['doctor', 'secretary', 'nurse']); // نوع الموظف (لأغراض العرض فقط، الصلاحيات الفعلية من role_id)
            $table->string('name'); // اسم الموظف
            $table->string('phone'); // رقم جوال الموظف (يُستخدم للدخول)
            $table->string('email')->nullable(); // البريد الإلكتروني
            $table->string('password'); // كلمة المرور
            $table->boolean('is_active')->default(true); // حالة الحساب (مفعل / موقوف)
            $table->timestamp('last_login_at')->nullable(); // تاريخ آخر تسجيل دخول
            $table->rememberToken(); // توكن تذكرني
            $table->timestamps(); // تاريخ الإنشاء والتحديث
            $table->unique(['clinic_id', 'phone']); // فريد داخل العيادة
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('clinic_staff');
    }
};
