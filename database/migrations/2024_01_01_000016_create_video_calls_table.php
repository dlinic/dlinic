<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_calls', function (Blueprint $table) {
            $table->id(); // رقم المكالمة التلقائي
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete(); // المكالمة دي مرتبطة بأنهي حجز
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // العيادة
            $table->foreignId('staff_id')->constrained('clinic_staff')->cascadeOnDelete(); // الدكتور في المكالمة
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete(); // المريض في المكالمة
            $table->enum('status', ['scheduled', 'ongoing', 'completed', 'missed'])->default('scheduled'); // حالة المكالمة
            $table->timestamp('started_at')->nullable(); // وقت بداية المكالمة الفعلي
            $table->timestamp('ended_at')->nullable(); // وقت انتهاء المكالمة
            $table->string('call_provider_reference')->nullable(); // رقم مرجعي من خدمة الفيديو المستخدمة (Agora/Twilio مثلاً)
            $table->timestamps(); // تاريخ الإنشاء والتعديل
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_calls');
    }
};
