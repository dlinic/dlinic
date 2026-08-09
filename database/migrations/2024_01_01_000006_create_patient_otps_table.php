<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_otps', function (Blueprint $table) {
            $table->id(); // رقم تلقائي
            $table->string('phone'); // رقم الموبايل اللي طلب الكود
            $table->string('otp_code'); // الكود نفسه (مثلاً 123456)
            $table->enum('channel', ['sms', 'whatsapp'])->default('whatsapp'); // اتبعت عن طريق SMS ولا واتساب
            $table->timestamp('expires_at')->nullable(); // الكود بيبقى غير صالح بعد وقت معين
            $table->timestamp('verified_at')->nullable(); // تاريخ استخدام الكود بنجاح
            $table->timestamps(); // تاريخ الإنشاء والتعديل

            $table->index('phone'); // فهرسة على رقم الموبايل عشان البحث يبقى أسرع
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_otps');
    }
};
