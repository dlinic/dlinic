<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clinic_appointment_settings')) {
            if (!Schema::hasColumn('clinic_appointment_settings', 'preparation_instructions')) {
                Schema::table('clinic_appointment_settings', function (Blueprint $table) {
                    $table->json('preparation_instructions')->nullable()->after('deposit_amount');
                });
            }

            // إضافة بيانات إرشادات التحضير للكشف الافتراضية للسجلات الموجودة
            $defaultInstructions = json_encode([
                'title' => 'إرشادات التحضير للكشف الطبي',
                'items' => [
                    'يرجى الحضور قبل الموعد بـ 15 دقيقة لإنهاء إجراءات التسجيل وقياس المؤشرات الحيوية.',
                    'إحضار بطاقة الهوية أو التأمين الطبي مع الفحوصات والتحاليل والأشعة السابقة والحديثة.',
                    'تسجيل قائمة بجميع الأدوية والمكملات الغذائية الحالية مع الجرعات وأوقات تناولها.',
                    'الصيام لمدة 6 إلى 8 ساعات في حال كان الكشف يتطلب تحاليل دم أو فحوصات خاصة بالجهاز الهضمي.',
                    'ارتداء ملابس مريحة وفضفاضة لتسهيل إجراء الفحص السريري.',
                    'إبلاغ الطبيب والتمريض فوراً بأي حساسية معروفة لأي دواء أو مادة طبية.'
                ],
                'notes' => 'في حال تعذر الحضور أو الرغبة في تأجيل الموعد، يرجى إعادة الجدولة أو إبلاغ العيادة قبل الموعد بوقت كافٍ.'
            ], JSON_UNESCAPED_UNICODE);

            DB::table('clinic_appointment_settings')
                ->whereNull('preparation_instructions')
                ->update(['preparation_instructions' => $defaultInstructions]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('clinic_appointment_settings') && Schema::hasColumn('clinic_appointment_settings', 'preparation_instructions')) {
            Schema::table('clinic_appointment_settings', function (Blueprint $table) {
                $table->dropColumn('preparation_instructions');
            });
        }
    }
};
