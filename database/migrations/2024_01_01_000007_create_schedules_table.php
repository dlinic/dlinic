<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // الجدول ده بيحدد مواعيد الشغل الأسبوعية الثابتة للدكتور
        Schema::create('schedules', function (Blueprint $table) {
            $table->id(); // رقم تلقائي
            $table->foreignId('staff_id')->constrained('clinic_staff')->cascadeOnDelete(); // الدكتور صاحب الجدول ده
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // في أنهي فرع الجدول ده شغال
            $table->tinyInteger('day_of_week'); // يوم الأسبوع (0 = الأحد، 1 = الاتنين... لغاية 6 = السبت)
            $table->time('start_time'); // معاد بداية الشغل في اليوم ده
            $table->time('end_time'); // معاد نهاية الشغل في اليوم ده
            $table->integer('slot_duration_minutes')->default(30); // مدة كل حجز بالدقايق (كل كام دقيقة يبقى في موعد جديد)
            $table->boolean('is_active')->default(true); // اليوم ده شغال ولا متوقف مؤقتًا
            $table->timestamps(); // تاريخ الإنشاء والتعديل
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
