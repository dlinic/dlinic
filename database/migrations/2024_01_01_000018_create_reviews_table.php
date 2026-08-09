<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id(); // رقم التقييم التلقائي
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // العيادة اللي اتقيّمت
            $table->foreignId('staff_id')->constrained('clinic_staff')->cascadeOnDelete(); // الدكتور اللي اتقيّم
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete(); // المريض اللي كتب التقييم
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete(); // الحجز اللي التقييم مبني عليه
            $table->tinyInteger('rating'); // عدد النجوم من 1 لـ 5
            $table->text('comment')->nullable(); // تعليق المريض (اختياري)
            $table->timestamps(); // تاريخ الإنشاء والتعديل
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
