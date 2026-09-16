<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: schedules
 * الوصف: الجدول الأسبوعي لأوقات عمل الفروع/الأطباء
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // معرف الفرع
            $table->foreignId('clinic_staff_id')->nullable()->constrained('clinic_staff')->cascadeOnDelete(); // معرف الطبيب (إذا كان الجدول خاصًا بطبيب معيّن)
            $table->unsignedTinyInteger('day_of_week'); // رقم اليوم في الأسبوع (0 = الأحد ... 6 = السبت)
            $table->time('start_time'); // وقت بداية الدوام
            $table->time('end_time'); // وقت نهاية الدوام
            $table->unsignedInteger('slot_duration'); // مدة الفترة الواحدة بالدقائق
            $table->boolean('is_active')->default(true); // حالة هذا اليوم في الجدول
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
