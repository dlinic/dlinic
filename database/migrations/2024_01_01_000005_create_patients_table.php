<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id(); // رقم المريض التلقائي
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // المريض ده مسجل في أنهي عيادة
            $table->string('name'); // اسم المريض
            $table->string('phone'); // رقم موبايل المريض (بيدخل بيه ويستقبل عليه الواتساب)
            $table->timestamp('phone_verified_at')->nullable(); // تاريخ تأكيد الرقم بالـ OTP
            $table->date('date_of_birth')->nullable(); // تاريخ الميلاد
            $table->enum('gender', ['male', 'female'])->nullable(); // النوع
            $table->string('address')->nullable(); // عنوان المريض
            $table->text('medical_history')->nullable(); // ملخص التاريخ المرضي
            $table->text('allergies')->nullable(); // الحساسية من أدوية معينة
            $table->rememberToken(); // خاص بـ Laravel لتذكر تسجيل الدخول
            $table->timestamps(); // تاريخ الإنشاء والتعديل

            // نفس رقم الموبايل ممكن يتكرر في عيادات مختلفة، بس مش في نفس العيادة مرتين
            $table->unique(['clinic_id', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
