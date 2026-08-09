<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinics', function (Blueprint $table) {
            $table->id(); // رقم العيادة التلقائي
            $table->string('name'); // اسم العيادة
            $table->string('specialization')->nullable(); // تخصص العيادة (أسنان، جلدية...)
            $table->string('logo_path')->nullable(); // مسار اللوجو المرفوع
            $table->enum('subscription_plan', ['basic', 'premium'])->default('basic'); // الباقة المشترك فيها الدكتور
            $table->enum('subscription_status', ['active', 'inactive', 'suspended'])->default('active'); // حالة الاشتراك دلوقتي
            $table->boolean('setup_fee_paid')->default(false); // هل دفع رسوم الإنشاء الأولية ولا لأ
            $table->date('support_expires_at')->nullable(); // تاريخ انتهاء الدعم السنوي
            $table->json('features')->nullable(); // الفيتشرز المفعّلة (دفع، فيديو كول، شات...) بتتحكم فيها إنت من لوحة التحكم
            $table->timestamps(); // تاريخ الإنشاء والتعديل التلقائي
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinics');
    }
};
