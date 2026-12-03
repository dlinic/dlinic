<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: clinic_apps
 * الوصف: إعدادات وبناء تطبيق كل عيادة (White-label Build Factory)
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('clinic_apps', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة
            $table->string('app_mode', 20)->default('white_label');
            $table->string('app_name'); // اسم التطبيق كما يظهر على المتجرين
            $table->string('app_name_en')->nullable(); // English app name
            $table->string('icon')->nullable(); // مسار أيقونة التطبيق
            $table->string('splash_screen')->nullable(); // مسار شاشة البداية
            $table->string('primary_color'); // اللون الأساسي للتطبيق
            $table->string('secondary_color')->nullable(); // اللون الثانوي للتطبيق
            $table->string('android_package_name')->unique()->nullable(); // اسم حزمة أندرويد الفريد
            $table->string('ios_bundle_id')->unique()->nullable(); // معرف حزمة iOS الفريد
            $table->string('version')->nullable(); // رقم إصدار التطبيق
            $table->unsignedInteger('build_number')->nullable(); // رقم البناء (يتزايد تلقائيًا)
            $table->string('last_reported_version')->nullable();
            $table->string('last_reported_build_id')->nullable();
            $table->text('store_description')->nullable(); // وصف التطبيق في المتجر
            $table->text('store_description_en')->nullable(); // English store description
            $table->text('store_keywords')->nullable(); // الكلمات المفتاحية للمتجر
            $table->text('store_keywords_en')->nullable(); // English store keywords
            $table->enum('status', ['draft', 'building', 'ready', 'submitted', 'in_review', 'published', 'rejected'])->default('draft'); // حالة التطبيق
            $table->string('google_play_url')->nullable(); // رابط المتجر على Google Play
            $table->string('app_store_url')->nullable(); // رابط المتجر على App Store
            $table->text('rejection_reason')->nullable(); // سبب الرفض إن وجد
            $table->longText('build_logs')->nullable(); // سجل عمليات البناء Build Logs
            $table->timestamp('last_telemetry_ping_at')->nullable();
            $table->unsignedInteger('crash_reports_count')->default(0);
            $table->json('build_artifacts')->nullable(); // روابط ملفات البناء AAB/IPA/Config
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('clinic_apps');
    }
};
