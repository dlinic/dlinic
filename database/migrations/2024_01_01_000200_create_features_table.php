<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: features
 * الوصف: كتالوج الميزات القابلة للتفعيل في النظام
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::connection(config('tenancy.central_connection', 'central'))->hasTable('features')) {
            Schema::connection(config('tenancy.central_connection', 'central'))->create('features', function (Blueprint $table) {
                $table->id(); // المعرف الفريد
                $table->string('name'); // اسم الميزة
                $table->string('name_en')->nullable(); // English name
                $table->string('key')->unique(); // المفتاح التقني الفريد للميزة
                $table->text('description')->nullable(); // وصف الميزة
                $table->text('description_en')->nullable(); // English description
                $table->decimal('price', 10, 2); // سعر الميزة
                $table->enum('price_type', ['monthly', 'one_time']); // نوع التسعير (شهري متكرر / دفعة واحدة)
                $table->boolean('is_active')->default(true); // حالة الميزة على مستوى النظام بالكامل
                $table->timestamps(); // تاريخ الإنشاء والتحديث
            });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', 'central'))->dropIfExists('features');
    }
};
