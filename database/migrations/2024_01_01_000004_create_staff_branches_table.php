<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // جدول وسيط: بيحدد الدكتور أو السكرتيرة بيشتغلوا في أنهي فرع/فروع
        Schema::create('staff_branches', function (Blueprint $table) {
            $table->id(); // رقم تلقائي للصف
            $table->foreignId('staff_id')->constrained('clinic_staff')->cascadeOnDelete(); // الموظف
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // الفرع اللي بيشتغل فيه
            $table->timestamps(); // تاريخ الإنشاء والتعديل

            // مينفعش نفس الموظف يتربط بنفس الفرع مرتين
            $table->unique(['staff_id', 'branch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_branches');
    }
};
