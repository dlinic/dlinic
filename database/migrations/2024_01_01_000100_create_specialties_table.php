<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: specialties
 * الوصف: التخصصات الطبية
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::connection(config('tenancy.central_connection', 'central'))->hasTable('specialties')) {
            Schema::connection(config('tenancy.central_connection', 'central'))->create('specialties', function (Blueprint $table) {
                $table->id(); // المعرف الفريد
                $table->string('name'); // اسم التخصص
                $table->string('name_en')->nullable(); // English name
                $table->string('slug')->unique(); // الـ Slug الفريد في الـ URL
                $table->text('description')->nullable(); // وصف التخصص
                $table->text('description_en')->nullable(); // English description
                $table->boolean('is_active')->default(true); // الحالة (نشط / موقوف)
                $table->timestamps(); // تاريخ الإنشاء والتحديث
            });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', 'central'))->dropIfExists('specialties');
    }
};
