<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id(); // رقم الحجز التلقائي
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // الحجز ده لأنهي عيادة
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // الفرع اللي المريض اختاره
            $table->foreignId('staff_id')->constrained('clinic_staff')->cascadeOnDelete(); // الدكتور المحجوز عنده
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete(); // المريض صاحب الحجز
            $table->date('appointment_date'); // تاريخ الميعاد
            $table->time('start_time'); // معاد بداية الحجز
            $table->time('end_time')->nullable(); // معاد نهاية الحجز (اختياري)
            // كل حجز بيبدأ pending ولازم تأكيد يدوي من العيادة (مفيش حجز تلقائي مباشر)
            $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled', 'no_show'])
                  ->default('pending'); // حالة الحجز: طلب/مؤكد/خلص/ملغي/متغيب
            $table->enum('type', ['in_clinic', 'video_call'])->default('in_clinic'); // نوع الكشف: عيادة ولا فيديو كول
            $table->text('notes')->nullable(); // ملاحظات على الحجز
            $table->string('cancelled_reason')->nullable(); // سبب الإلغاء لو حصل
            $table->timestamps(); // تاريخ الإنشاء والتعديل

            $table->index(['clinic_id', 'appointment_date']); // فهرسة لتسريع البحث بالتاريخ لكل عيادة
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
