<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: schedule_exceptions
 * الوصف: استثناءات الجدول (إجازات / إغلاق مؤقت / تعديل يوم معيّن)
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('schedule_exceptions', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // معرف الفرع
            $table->foreignId('clinic_staff_id')->nullable()->constrained('clinic_staff')->cascadeOnDelete(); // معرف الطبيب المرتبط بالاستثناء (إن وجد)
            $table->date('date'); // تاريخ الاستثناء
            $table->boolean('is_closed')->default(true); // هل اليوم مغلق بالكامل
            $table->time('start_time')->nullable(); // وقت بداية بديل (إذا لم يكن مغلقًا بالكامل)
            $table->time('end_time')->nullable(); // وقت نهاية بديل (إذا لم يكن مغلقًا بالكامل)
            $table->unsignedSmallInteger('capacity')->nullable(); // الطاقة الاستيعابية الاستثنائية
            $table->string('reason')->nullable(); // سبب الاستثناء
            $table->string('reason_en')->nullable(); // English reason
            $table->timestamps(); // تاريخ الإنشاء والتحديث

            $table->index(['clinic_id', 'date']);
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_exceptions');
    }
};
