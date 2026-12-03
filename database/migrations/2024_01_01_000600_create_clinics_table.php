<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: clinics
 * الوصف: العيادات المشتركة في المنصة
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::connection(config('tenancy.central_connection', 'central'))->hasTable('clinics')) {
            Schema::connection(config('tenancy.central_connection', 'central'))->create('clinics', function (Blueprint $table) {
                $table->id(); // المعرف الفريد
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // معرف Master Admin الذي أنشأ العيادة
                $table->foreignId('specialty_id')->nullable()->constrained()->nullOnDelete(); // معرف التخصص الطبي (اختياري / يدعم الطب العام)
                $table->string('doctor_name'); // اسم الطبيب
                $table->string('doctor_name_en')->nullable(); // English doctor name
                $table->string('doctor_phone')->unique(); // رقم جوال الطبيب
                $table->string('doctor_email')->nullable(); // البريد الإلكتروني للطبيب
                $table->string('name'); // اسم العيادة
                $table->string('name_en')->nullable(); // English clinic name
                $table->string('slug')->unique(); // الرابط الفريد للعيادة
                $table->text('description')->nullable(); // وصف العيادة
                $table->text('description_en')->nullable(); // English description
                $table->string('logo')->nullable(); // مسار شعار العيادة
                $table->string('primary_color'); // اللون الأساسي للهوية البصرية (HEX)
                $table->string('secondary_color')->nullable(); // اللون الثانوي للهوية البصرية (HEX)
                $table->enum('status', ['active', 'suspended'])->default('active'); // حالة العيادة
                $table->boolean('is_central_tenant')->default(false)->index(); // هل العيادة هي المستأجر المركزي للمنصة
                $table->string('database_name')->nullable()->index(); // اسم قاعدة بيانات المستأجر الخاصة بالعيادة
                $table->date('starts_at')->nullable(); // تاريخ بداية الاشتراك
                $table->date('ends_at')->nullable(); // تاريخ نهاية الاشتراك
                $table->enum('app_store_status', ['under_review', 'published', 'needs_update'])->nullable(); // حالة نشر التطبيق على App Store
                $table->enum('google_play_status', ['under_review', 'published', 'needs_update'])->nullable(); // حالة نشر التطبيق على Google Play
                $table->timestamps(); // تاريخ الإنشاء والتحديث
                $table->enum('app_type', ['white_label', 'workspace'])
                    ->default('white_label'); // نوع التطبيق: White-label مستقل أو Workspace مشتركة

                // توكن عشوائي فريد يُستخدم لتوليد QR Code لعيادات الـ Workspace فقط.
                // مخزَّن كقيمة عشوائية (وليس مشتقًا من clinic_id) لمنع تخمين/تعداد العيادات،
                // ويمكن للأدمن إعادة توليده في أي وقت (Revoke) لو تسرّب الـ QR القديم.
                $table->string('workspace_qr_token', 64)->unique()->nullable(); // توكن QR الخاص بعيادات Workspace
                $table->string('workspace_short_code', 50)->unique()->nullable(); // الكود المختصر للعيادة في الـ Workspace
            });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', 'central'))->dropIfExists('clinics');
    }
};
