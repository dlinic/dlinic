<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: permissions
 * الوصف: كتالوج الصلاحيات النظامية
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::connection(config('tenancy.central_connection', 'central'))->hasTable('permissions')) {
        Schema::connection(config('tenancy.central_connection', 'central'))->create('permissions', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->string('key')->unique(); // المفتاح التقني للصلاحية (يُستخدم في الكود)
            $table->string('name'); // الاسم الظاهر للصلاحية
            $table->string('name_en')->nullable(); // English name
            $table->text('description')->nullable(); // الوصف الوظيفي للصلاحية
            $table->text('description_en')->nullable(); // English description
            $table->boolean('is_active')->default(true); // حالة الصلاحية
            $table->foreignId('feature_id')->nullable()->constrained('features')->nullOnDelete(); // معرف الميزة المرتبطة
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', 'central'))->dropIfExists('permissions');
    }
};
