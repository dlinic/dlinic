<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: roles
 * الوصف: أدوار الطاقم داخل كل عيادة (Owner / Secretary / Nurse ...)
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id(); // المعرف الفريد
                $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة صاحبة الدور
                $table->string('name'); // اسم الدور
                $table->boolean('is_default')->default(false); // هل هو دور افتراضي للنظام (مثل الدكتور Owner)
                $table->timestamps(); // تاريخ الإنشاء والتحديث
                $table->unique(['clinic_id', 'name']); // منع تكرار اسم الدور داخل نفس العيادة
            });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
