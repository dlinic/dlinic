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
        Schema::create('patients', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // معرف العيادة
            $table->string('name'); // اسم المريض
            $table->string('phone'); // رقم جوال المريض (يُستخدم للدخول عبر OTP)
            $table->string('email')->nullable(); // البريد الإلكتروني
            $table->rememberToken(); // توكن تذكرني
            $table->timestamps(); // تاريخ الإنشاء والتحديث
            $table->unique(['clinic_id', 'phone']); // فريد على مستوى (العيادة + رقم الجوال) وليس رقم الجوال وحده
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
