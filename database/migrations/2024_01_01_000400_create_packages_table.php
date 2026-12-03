<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: packages
 * الوصف: الباقات التجارية القابلة للبيع للعيادات
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::connection(config('tenancy.central_connection', 'central'))->hasTable('packages')) {
        Schema::connection(config('tenancy.central_connection', 'central'))->create('packages', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->string('name'); // اسم الباقة
            $table->string('name_en')->nullable(); // English name
            $table->string('slug')->unique(); // الـ Slug الفريد في الـ URL
            $table->text('description')->nullable(); // وصف الباقة
            $table->text('description_en')->nullable(); // English description
            $table->decimal('price', 10, 2); // سعر الباقة
            $table->enum('billing_cycle', ['monthly', 'yearly']); // دورة الفوترة (شهري / سنوي)
            $table->boolean('is_active')->default(true); // حالة الباقة (نشطة / موقوفة)
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', 'central'))->dropIfExists('packages');
    }
};
