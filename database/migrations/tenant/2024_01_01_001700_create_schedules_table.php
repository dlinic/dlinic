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
        if (!Schema::hasTable('schedules')) {
            Schema::create('schedules', function (Blueprint $table) {
                $table->id(); // المعرف الفريد
                $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة
                $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // معرف الفرع
                $table->foreignId('clinic_staff_id')->nullable()->constrained('clinic_staff')->cascadeOnDelete(); // معرف الطبيب (إذا كان الجدول خاصًا بطبيب معيّن)
                $table->string('day_of_week', 20); // اسم اليوم في الأسبوع (sunday, monday, ...)
                $table->time('start_time'); // وقت بداية الدوام
                $table->time('end_time'); // وقت نهاية الدوام
                $table->unsignedInteger('slot_duration'); // مدة الفترة الواحدة بالدقائق
                $table->unsignedSmallInteger('capacity')->nullable(); // الطاقة الاستيعابية للجلسة أو الشيفت
                $table->boolean('is_active')->default(true); // حالة هذا اليوم في الجدول
                $table->timestamps(); // تاريخ الإنشاء والتحديث

                $table->index(['clinic_id', 'branch_id']);
            });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
