<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: users
 * الوصف: المستخدمون (Master Admin - لوحة التحكم المركزية)
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::connection(config('tenancy.central_connection', 'central'))->hasTable('users')) {
            Schema::connection(config('tenancy.central_connection', 'central'))->create('users', function (Blueprint $table) {
                $table->id(); // المعرف الفريد
                $table->uuid('uuid')->unique(); // المعرف الـ UUID الفريد
                $table->string('name'); // الاسم
                $table->string('email')->unique(); // البريد الإلكتروني
                $table->string('locale', 10)->default('ar'); // لغة الواجهة المفضلة
                $table->string('theme_mode', 20)->default('light'); // المظهر (فاتح / داكن)
                $table->string('phone')->nullable()->unique(); // رقم الهاتف
                $table->timestamp('email_verified_at')->nullable(); // تاريخ توثيق البريد الإلكتروني
                $table->string('password'); // كلمة المرور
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
        Schema::connection(config('tenancy.central_connection', 'central'))->dropIfExists('users');
    }
};
