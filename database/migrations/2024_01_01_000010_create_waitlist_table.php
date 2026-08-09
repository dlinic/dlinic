<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // قائمة انتظار للحالات المستعجلة اللي مش لاقية معاد فاضي دلوقتي
        Schema::create('waitlist', function (Blueprint $table) {
            $table->id(); // رقم تلقائي
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // العيادة
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // الفرع
            $table->foreignId('staff_id')->constrained('clinic_staff')->cascadeOnDelete(); // الدكتور المطلوب
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete(); // المريض المستنّي
            $table->date('requested_date'); // اليوم اللي عايز يحجز فيه
            $table->enum('status', ['pending', 'contacted', 'resolved'])->default('pending'); // حالة الطلب: مستنّي/اتكلم معاه/اتحل
            $table->timestamps(); // تاريخ الإنشاء والتعديل
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist');
    }
};
