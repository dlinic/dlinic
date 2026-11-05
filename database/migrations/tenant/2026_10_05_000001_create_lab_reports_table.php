<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل الـ Migration — جدول التقارير والتحاليل الطبية
     */
    public function up(): void
    {
        if (!Schema::hasTable('lab_reports')) {
        Schema::create('lab_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة (Tenant)
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete(); // معرف المريض
            $table->foreignId('doctor_id')->nullable()->constrained('clinic_staff')->nullOnDelete(); // معرف الطبيب
            $table->string('title'); // عنوان التحليل أو التقرير
            $table->string('lab_name')->nullable(); // اسم المعمل أو مركز الفحص
            $table->date('report_date')->nullable(); // تاريخ إجراء التحليل
            $table->string('status')->default('طبيعي'); // الحالة (طبيعي، يحتاج مراجعة، إلخ)
            $table->string('file_path'); // مسار الملف في نظام التخزين
            $table->string('file_name')->nullable(); // اسم الملف الأصلي
            $table->string('file_type')->nullable(); // نوع أو امتداد الملف (pdf, png, jpg)
            $table->unsignedBigInteger('file_size')->nullable(); // حجم الملف بالبايت
            $table->text('notes')->nullable(); // ملاحظات
            $table->timestamps();

            $table->index(['clinic_id', 'patient_id']);
        });
        }
    }

    /**
     * التراجع عن الـ Migration
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_reports');
    }
};
