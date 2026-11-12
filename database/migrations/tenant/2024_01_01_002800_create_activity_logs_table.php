<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: activity_logs
 * الوصف: سجل العمليات والتدقيق (Audit Trail)
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::hasTable('activity_logs')) {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->string('causer_type')->nullable(); // نوع من قام بالعملية (User أو ClinicStaff)
            $table->unsignedBigInteger('causer_id')->nullable(); // معرف من قام بالعملية
            $table->unsignedBigInteger('clinic_id')->nullable()->index()->nullOnDelete(); // معرف العيادة المرتبطة بالعملية (إن وجدت)
            $table->string('action'); // نوع العملية (إضافة / تعديل / حذف / تفعيل / تعطيل...)
            $table->text('description')->nullable(); // وصف العملية
            $table->string('subject_type')->nullable(); // نوع الكيان المتأثر بالعملية
            $table->unsignedBigInteger('subject_id')->nullable(); // معرف الكيان المتأثر بالعملية
            $table->json('old_values')->nullable(); // القيم قبل التغيير
            $table->json('new_values')->nullable(); // القيم بعد التغيير
            $table->json('metadata')->nullable();
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
