<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: role_permission
 * الوصف: جدول ربط الأدوار بالصلاحيات (Many-to-Many)
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::hasTable('role_permission')) {
            Schema::create('role_permission', function (Blueprint $table) {
                $table->id(); // المعرف الفريد
                $table->foreignId('role_id')->constrained()->cascadeOnDelete(); // معرف الدور
                $table->foreignId('permission_id')->constrained()->cascadeOnDelete(); // معرف الصلاحية
                $table->timestamps(); // تاريخ الإنشاء والتحديث
                $table->unique(['role_id', 'permission_id']); // منع تكرار نفس الصلاحية لنفس الدور
            });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_permission');
    }
};
