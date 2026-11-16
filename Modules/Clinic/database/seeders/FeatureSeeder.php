<?php

namespace Modules\Clinic\Database\Seeders;

use Modules\Clinic\Models\Feature;
use Illuminate\Database\Seeder;

class FeatureSeeder extends Seeder
{
    public function run(): void
    {
        $features = [
            [
                'name' => 'نظام الحجز المباشر للمرضى',
                'key' => 'online-booking',
                'description' => 'إتاحة إمكانية حجز وتحديد المواعيد مباشرة عبر التكاليف والتطبيق.',
                'price' => 300.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'إشعارات الواتساب التلقائية',
                'key' => 'whatsapp-notifications',
                'description' => 'إرسال تأكيد وتذكير تلقائي بالمواعيد عبر الواتساب.',
                'price' => 200.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'مكالمات الفيديو والاستشارات الطبية',
                'key' => 'video-consultations',
                'description' => 'إجراء استشارات طبية عن بعد بصوت وصورة عالية الجودة.',
                'price' => 500.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'بوابة الدفع الإلكتروني (Paymob)',
                'key' => 'online-payments',
                'description' => 'تحصيل كشف المريض أونلاين عبر بطاقات الماستركارد والفيزا ومحافِظ المحمول.',
                'price' => 400.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'تطبيقات الهاتف المخصصة باسم العيادة',
                'key' => 'white-label-app',
                'description' => 'نشر تطبيق آيفون وأندرويد باسم وشعار العيادة الخاص.',
                'price' => 1500.00,
                'price_type' => 'one_time',
                'is_active' => true,
            ],
            [
                'name' => 'الفيديوهات التعريفية القصيرة',
                'key' => 'clinic-stories-video',
                'description' => 'رفع فيديوهات تعريفيّة بقسم الاستوري لإبراز خدمات العيادة.',
                'price' => 150.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'شاشة الطابور اللحظي الذكي',
                'key' => 'smart-queue',
                'description' => 'إظهار ترتيب المريض التقديري وزمن الانتظار المتوقع عبر التطبيق.',
                'price' => 250.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'المحادثة الطبية السريعة',
                'key' => 'medical-chat',
                'description' => 'تواصل ومحادثة فورية مع المريض وإرسال صور الفحوصات والتقارير الطبية.',
                'price' => 350.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'كوبونات الخصم والعروض الترويجية',
                'key' => 'discount-coupons',
                'description' => 'إتاحة إنشاء وتطبيق أكواد الخصم والعروض الترويجية عند تأكيد الحجز.',
                'price' => 200.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'متجر العيادة والمستلزمات الطبية',
                'key' => 'clinic-store',
                'description' => 'إتاحة كتالوج المنتجات والمستلزمات الطبية والطلب المباشر من خلال تطبيق المريض.',
                'price' => 350.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'تتبع المؤشرات الحيوية والضغط (Tracker)',
                'key' => 'health-tracker',
                'description' => 'تمكين المريض من تتبع وتسجيل قياسات ضغط الدم والنبض ومشاركتها مع الطبيب.',
                'price' => 200.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
        ];

        foreach ($features as $feature) {
            Feature::updateOrCreate(['key' => $feature['key']], $feature);
        }
    }
}
