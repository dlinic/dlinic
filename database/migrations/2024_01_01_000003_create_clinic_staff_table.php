<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_staff', function (Blueprint $table) {
            $table->id(); // رقم الموظف التلقائي
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // الموظف ده تابع لأنهي عيادة
            $table->string('name'); // اسم الدكتور أو السكرتيرة
            $table->string('email'); // الإيميل (بيتسجل بيه دخول)
            $table->string('phone'); // رقم الموبايل
            $table->string('password'); // كلمة السر (متشفرة تلقائيًا)
            $table->enum('role', ['doctor', 'secretary'])->default('secretary'); // نوع الحساب: دكتور ولا سكرتيرة
            $table->string('specialization')->nullable(); // تخصص الدكتور (فاضي لو سكرتيرة)
            $table->string('profile_photo')->nullable(); // صورة البروفايل
            $table->json('permissions')->nullable(); // صلاحيات السكرتيرة (الدكتور دايمًا كل الصلاحيات متاحة له تلقائي)
            $table->boolean('is_active')->default(true); // الحساب مفعّل ولا موقوف
            $table->rememberToken(); // خاص بـ Laravel لتذكر تسجيل الدخول
            $table->timestamps(); // تاريخ الإنشاء والتعديل

            // مينفعش نفس الإيميل يتكرر لموظفين في نفس العيادة
            $table->unique(['clinic_id', 'email']);
            // مينفعش نفس رقم الموبايل يتكرر لموظفين في نفس العيادة
            $table->unique(['clinic_id', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_staff');
    }
};
