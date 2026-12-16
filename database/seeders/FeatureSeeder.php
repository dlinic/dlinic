<?php

namespace Database\Seeders;

use App\Models\Feature;
use Illuminate\Database\Seeder;

class FeatureSeeder extends Seeder
{
    public function run(): void
    {
        $features = [
            [
                'name' => 'نظام الحجز المباشر للمرضى',
                'name_en' => 'Online Patient Booking',
                'key' => 'online-booking',
                'description' => 'إتاحة إمكانية حجز وتحديد المواعيد مباشرة عبر التطبيق.',
                'description_en' => 'Allow patients to book and schedule appointments directly through the app.',
                'price' => 300.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'شاشة الطابور اللحظي الذكي',
                'name_en' => 'Smart Live Queue',
                'key' => 'smart-queue',
                'description' => 'إظهار ترتيب المريض التقديري وزمن الانتظار المتوقع وإدارة الطابور لحظياً.',
                'description_en' => 'Real-time clinic queue management with live patient turn tracking and estimated wait time.',
                'price' => 250.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'المحادثة الطبية السريعة',
                'name_en' => 'Quick Medical Chat',
                'key' => 'medical-chat',
                'description' => 'تواصل ومحادثة فورية مع المريض وإرسال صور الفحوصات والتقارير الطبية.',
                'description_en' => 'Instant messaging between the clinic and patients with medical attachment sharing.',
                'price' => 350.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'مكالمات الفيديو والاستشارات الطبية',
                'name_en' => 'Video Consultations (Telehealth)',
                'key' => 'video-consultations',
                'description' => 'إجراء استشارات طبية عن بُعد بصوت وصورة عالية الجودة.',
                'description_en' => 'High-quality remote video and audio medical consultations.',
                'price' => 500.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'بوابة الدفع الإلكتروني (Paymob)',
                'name_en' => 'Online Payments (Paymob)',
                'key' => 'online-payments',
                'description' => 'تحصيل كشف المريض أونلاين عبر بطاقات الماستركارد والفيزا ومحافظ المحمول.',
                'description_en' => 'Accept online booking payments via Visa, Mastercard, and mobile wallets through Paymob.',
                'price' => 400.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'الفيديوهات التعريفية والستوريز',
                'name_en' => 'Clinic Videos & Stories',
                'key' => 'clinic-stories-video',
                'description' => 'رفع فيديوهات تعريفية وحالات يومية (Stories) لإبراز خدمات العيادة.',
                'description_en' => 'Publish short educational videos and 24-hour clinic stories for patients.',
                'price' => 150.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'لوحة تحكم العيادة للويب',
                'name_en' => 'Clinic Web Dashboard',
                'key' => 'clinic-web-dashboard',
                'description' => 'إتاحة لوحة تحكم ويب متكاملة للطبيب وطاقم العيادة عبر نطاق فرعي (Subdomain) مخصص للعيادة.',
                'description_en' => 'Full web dashboard for the doctor and clinic staff via a dedicated clinic subdomain.',
                'price' => 500.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
        ];

        foreach ($features as $feature) {
            Feature::updateOrCreate(['key' => $feature['key']], $feature);
        }
    }
}
