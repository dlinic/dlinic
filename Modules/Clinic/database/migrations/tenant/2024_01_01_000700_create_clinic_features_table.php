<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: clinic_features
 * الوصف: الميزات المفعّلة لكل عيادة (Feature Flags)
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::hasTable('clinic_features')) {
            Schema::create('clinic_features', function (Blueprint $table) {
                $table->id(); // المعرف الفريد
                $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة
                $table->unsignedBigInteger('feature_id')->nullable()->index(); // معرف الميزة
                $table->boolean('is_enabled')->default(true); // هل الميزة مفعّلة لهذه العيادة
                $table->boolean('is_active')->default(true); // تفعيل/تعطيل الميزة بواسطة الطبيب أو طاقم العيادة المصرح له
                $table->decimal('price', 10, 2); // سعر الميزة وقت التفعيل (نسخة محفوظة لا تتأثر بتغيير السعر لاحقًا)
                $table->timestamp('enabled_at')->nullable(); // تاريخ تفعيل الميزة
                $table->timestamp('disabled_at')->nullable(); // تاريخ تعطيل الميزة
                $table->text('notes')->nullable(); // ملاحظات سبب التغيير أو التعطيل
                $table->timestamps(); // تاريخ الإنشاء والتحديث
                $table->unique(['clinic_id', 'feature_id']); // منع تكرار نفس الميزة لنفس العيادة
            });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('clinic_features');
    }
};
