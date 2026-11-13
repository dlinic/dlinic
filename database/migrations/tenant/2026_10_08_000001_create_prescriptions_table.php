<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل الـ Migration — جدول الروشتات الطبية
     */
    public function up(): void
    {
        if (!Schema::hasTable('prescriptions')) {
            Schema::create('prescriptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة (Tenant)
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete(); // معرف المريض
                $table->foreignId('doctor_id')->nullable()->constrained('clinic_staff')->nullOnDelete(); // معرف الطبيب
                $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
                $table->foreignId('video_call_id')->nullable()->constrained('video_calls')->nullOnDelete();
                $table->string('title'); // عنوان الروشتة
                $table->date('prescription_date')->nullable(); // تاريخ الروشتة
                $table->string('file_path'); // مسار الملف في نظام التخزين
                $table->string('file_name')->nullable(); // اسم الملف الأصلي
                $table->string('file_type')->nullable(); // نوع أو امتداد الملف (pdf, png, jpg)
                $table->unsignedBigInteger('file_size')->nullable(); // حجم الملف بالبايت
                $table->text('notes')->nullable(); // ملاحظات أو تعليمات
                $table->boolean('is_refillable')->default(false);
                $table->unsignedTinyInteger('refills_allowed')->default(0);
                $table->unsignedTinyInteger('refills_used')->default(0);
                $table->boolean('is_video_consultation')->default(false);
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
        Schema::dropIfExists('prescriptions');
    }
};
