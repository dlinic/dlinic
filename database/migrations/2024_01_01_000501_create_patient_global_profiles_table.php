<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: patient_global_profiles
 * الوصف: الهوية العامة الموحّدة للمريض داخل تطبيق "Dlinic" المشتركة فقط
 *         (Workspace). لا علاقة له إطلاقًا بتطبيقات White-label المستقلة —
 *         كل تطبيق White-label له مرضاه المستقلون تمامًا في جدول patients
 *         بدون أي ربط بهذا الجدول (عمود global_profile_id يبقى NULL لهم دائمًا).
 *
 * الفكرة: تسجيل واحد فقط طوال عمر المريض داخل Dlinic. عند إضافة عيادة
 * جديدة (Workspace) لاحقًا، يُنسخ الاسم/الإيميل/السن/النوع تلقائيًا من هنا
 * إلى صف جديد في patients الخاص بتلك العيادة، دون أي إعادة تسجيل.
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::connection(config('tenancy.central_connection', 'central'))->hasTable('patient_global_profiles')) {
            Schema::connection(config('tenancy.central_connection', 'central'))->create('patient_global_profiles', function (Blueprint $table) {
                $table->id(); // المعرف الفريد
                $table->string('phone')->unique(); // رقم الجوال — المعرف الحقيقي للهوية العامة، فريد عالميًا
                $table->string('name'); // الاسم
                $table->string('email')->nullable(); // البريد الإلكتروني
                $table->string('locale', 10)->default('ar'); // لغة الواجهة المفضلة
                $table->string('theme_mode', 20)->default('light'); // المظهر (فاتح / داكن)
                $table->string('password'); // كلمة مرور واحدة فقط لكل حياة المريض داخل Dlinic
                $table->date('birth_date')->nullable(); // تاريخ الميلاد
                $table->unsignedTinyInteger('age')->nullable(); // السن
                $table->enum('gender', ['male', 'female'])->nullable(); // النوع
                $table->timestamp('terms_accepted_at')->nullable(); // تاريخ الموافقة على الشروط والأحكام
                $table->timestamp('phone_verified_at')->nullable(); // تاريخ التحقق من الجوال عبر OTP وقت التسجيل
                $table->rememberToken(); // توكن تذكرني
                $table->timestamps(); // تاريخ الإنشاء والتحديث
            });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', 'central'))->dropIfExists('patient_global_profiles');
    }
};
