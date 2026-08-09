<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // الجدول ده لتسجيل أي تغيير مؤقت عن الجدول الأسبوعي الثابت (زي إجازة يوم معين)
        Schema::create('schedule_exceptions', function (Blueprint $table) {
            $table->id(); // رقم تلقائي
            $table->foreignId('staff_id')->constrained('clinic_staff')->cascadeOnDelete(); // الدكتور صاحب الاستثناء
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // الفرع المتأثر
            $table->date('date'); // اليوم اللي فيه التغيير
            $table->boolean('is_closed')->default(true); // اليوم ده إجازة كاملة؟ (true = مقفول تمامًا)
            $table->time('custom_start_time')->nullable(); // لو مش إجازة كاملة، معاد بداية مختلف عن المعتاد
            $table->time('custom_end_time')->nullable(); // لو مش إجازة كاملة، معاد نهاية مختلف عن المعتاد
            $table->string('reason')->nullable(); // سبب الإجازة أو التغيير (اختياري)
            $table->timestamps(); // تاريخ الإنشاء والتعديل
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_exceptions');
    }
};
