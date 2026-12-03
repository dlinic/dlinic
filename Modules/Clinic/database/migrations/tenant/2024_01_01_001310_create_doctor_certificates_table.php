<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: doctor_certificates
 * الوصف: الشهادات والمؤهلات الأكاديمية للطبيب
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء جدول الشهادات العلمية للطبيب.
     */
    public function up(): void
    {
        if (!Schema::hasTable('doctor_certificates')) {
            Schema::create('doctor_certificates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->nullable()->index();
                $table->foreignId('clinic_staff_id')->constrained('clinic_staff')->cascadeOnDelete();
                $table->string('name'); // اسم الشهادة
                $table->string('name_en')->nullable(); // English name
                $table->string('institution'); // مكان/جهة الحصول عليها
                $table->string('institution_en')->nullable(); // English institution
                $table->unsignedSmallInteger('year'); // سنة الحصول عليها
                $table->timestamps();
            });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('doctor_certificates');
    }
};
