<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: staff_branches
 * الوصف: جدول ربط الموظف بالفروع المسموح له بها (Many-to-Many)
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::hasTable('staff_branches')) {
        Schema::create('staff_branches', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->foreignId('clinic_staff_id')->constrained('clinic_staff')->cascadeOnDelete(); // معرف الموظف
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // معرف الفرع
            $table->timestamps(); // تاريخ الإنشاء والتحديث
            $table->unique(['clinic_staff_id', 'branch_id']); // منع تكرار نفس الفرع لنفس الموظف
        });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_branches');
    }
};
