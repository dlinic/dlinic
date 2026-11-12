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
        if (!Schema::hasTable('clinic_staff')) {
            Schema::create('clinic_staff', function (Blueprint $table) {
                $table->id(); // المعرف الفريد
                $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة
                $table->foreignId('role_id')->constrained(); // معرف الدور المرتبط (يحدد الصلاحيات الفعلية)
                $table->enum('staff_type', ['doctor', 'secretary', 'nurse']); // نوع الموظف (لأغراض العرض فقط، الصلاحيات الفعلية من role_id)
                $table->string('name'); // اسم الموظف
                $table->string('title')->nullable(); // اللقب الطبي/الوظيفي
                $table->string('specialty')->nullable(); // التخصص الدقيق للطبيب
                $table->string('medical_syndicate_number')->nullable();
                $table->string('syndicate_card_path')->nullable();
                $table->string('medical_license_number')->nullable();
                $table->string('medical_license_path')->nullable();
                $table->string('facility_license_path')->nullable();
                $table->string('kyc_status', 30)->default('approved');
                $table->text('kyc_notes')->nullable();
                $table->timestamp('kyc_verified_at')->nullable();
                $table->unsignedBigInteger('kyc_verified_by')->nullable();
                $table->unsignedSmallInteger('experience_years')->nullable(); // سنوات الخبرة
                $table->string('featured_certificate')->nullable(); // الشهادة أو الزمالة البارزة
                $table->text('memberships')->nullable();
                $table->text('bio')->nullable(); // النبذة التعريفية
                $table->string('avatar')->nullable(); // مسار الصورة الشخصية
                $table->string('phone'); // رقم جوال الموظف (يُستخدم للدخول)
                $table->string('email')->nullable(); // البريد الإلكتروني
                $table->string('locale', 10)->default('ar'); // لغة الواجهة المفضلة
                $table->string('theme_mode', 20)->default('light'); // المظهر (فاتح / داكن)
                $table->string('password'); // كلمة المرور
                $table->boolean('is_active')->default(true); // حالة الحساب (مفعل / موقوف)
                $table->timestamp('last_login_at')->nullable(); // تاريخ آخر تسجيل دخول
                $table->rememberToken(); // توكن تذكرني
                $table->timestamps(); // تاريخ الإنشاء والتحديث
                $table->unique(['clinic_id', 'phone']); // فريد داخل العيادة
                $table->index(['clinic_id', 'staff_type'], 'clinic_staff_clinic_type_idx');
                $table->index(['clinic_id', 'is_active'], 'clinic_staff_clinic_active_idx');
            });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('clinic_staff');
    }
};
