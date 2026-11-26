<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: package_feature
 * الوصف: جدول ربط الباقات بالميزات (Many-to-Many)
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::connection(config('tenancy.central_connection', 'central'))->hasTable('package_feature')) {
        Schema::connection(config('tenancy.central_connection', 'central'))->create('package_feature', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->foreignId('package_id')->constrained()->cascadeOnDelete(); // معرف الباقة
            $table->foreignId('feature_id')->constrained()->cascadeOnDelete(); // معرف الميزة
            $table->timestamps(); // تاريخ الإنشاء والتحديث
            $table->unique(['package_id', 'feature_id']); // منع تكرار نفس الميزة داخل نفس الباقة
        });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', 'central'))->dropIfExists('package_feature');
    }
};
