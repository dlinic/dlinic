<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: doctor_awards
 * الوصف: الجوائز والتكريمات الشرفية للطبيب
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء جدول الجوائز والتكريمات للطبيب.
     */
    public function up(): void
    {
        if (!Schema::hasTable('doctor_awards')) {
            Schema::create('doctor_awards', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->nullable()->index();
                $table->foreignId('clinic_staff_id')->constrained('clinic_staff')->cascadeOnDelete();
                $table->string('title'); // اسم الجائزة أو التكريم
                $table->string('title_en')->nullable(); // English title
                $table->string('organization'); // جهة/مكان الحصول عليها
                $table->string('organization_en')->nullable(); // English organization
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
        Schema::dropIfExists('doctor_awards');
    }
};
