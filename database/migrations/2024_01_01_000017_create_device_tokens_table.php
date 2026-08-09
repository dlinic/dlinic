<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // بيانات الموبايل المسجلة عشان نقدر نبعت له Push Notification عن طريق Firebase
        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id(); // رقم تلقائي
            $table->string('tokenable_type'); // نوع صاحب الجهاز: patient ولا staff (Polymorphic)
            $table->unsignedBigInteger('tokenable_id'); // رقم صاحب الجهاز (patient_id أو staff_id حسب النوع فوق)
            $table->string('fcm_token'); // الكود الخاص بالجهاز من Firebase Cloud Messaging
            $table->enum('device_type', ['ios', 'android']); // نوع الموبايل
            $table->timestamps(); // تاريخ الإنشاء والتعديل

            $table->index(['tokenable_type', 'tokenable_id']); // فهرسة لتسريع البحث عن أجهزة أي مستخدم
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_tokens');
    }
};
