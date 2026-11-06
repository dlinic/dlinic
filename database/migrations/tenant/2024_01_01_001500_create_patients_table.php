<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: patients
 * الوصف: مرضى العيادة
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::hasTable('patients')) {
            Schema::create('patients', function (Blueprint $table) {
                $table->id(); // المعرف الفريد
                $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة
                $table->string('name'); // اسم المريض
                $table->string('phone'); // رقم جوال المريض (يُستخدم للدخول عبر OTP)
                $table->string('email')->nullable(); // البريد الإلكتروني
                $table->string('locale', 10)->default('ar'); // لغة الواجهة المفضلة
                $table->string('theme_mode', 20)->default('light'); // المظهر (فاتح / داكن)
                $table->date('birth_date')->nullable(); // تاريخ الميلاد
                $table->enum('gender', ['male', 'female'])->nullable(); // النوع
                $table->unsignedTinyInteger('age')->nullable(); // السن
                $table->text('notes')->nullable(); // ملاحظات تشغيلية بسيطة
                $table->string('password')->nullable(); // كلمة المرور (Hash) — تُستخدم في الدخول بدل OTP في كل مرة
                $table->timestamp('phone_verified_at')->nullable(); // تاريخ التحقق من رقم الجوال عبر OTP وقت التسجيل
                // رابط اختياري بالهوية العامة — يُملأ فقط للمرضى القادمين من تطبيق
                // Dlinic المشتركة (Workspace). المرضى القادمون من تطبيقات White-label
                // مستقلون تمامًا ويبقى هذا العمود NULL دائمًا لهم.
                $table->unsignedBigInteger('global_profile_id')->nullable()->index(); // معرف الهوية العامة (Workspace فقط)
                $table->rememberToken(); // توكن تذكرني
                $table->timestamps(); // تاريخ الإنشاء والتحديث
                $table->unique(['clinic_id', 'phone']); // فريد على مستوى (العيادة + رقم الجوال) وليس رقم الجوال وحده
                $table->index(['clinic_id', 'phone'], 'patients_clinic_phone_idx');
            });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
