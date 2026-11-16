<?php

namespace Modules\Clinic\Database\Factories;

use Modules\Clinic\Models\Feature;
use Illuminate\Database\Eloquent\Factories\Factory;

class FeatureFactory extends Factory
{
    protected $model = \Modules\Clinic\Models\Feature::class;

    public function definition(): array
    {
        $features = [
            ['name' => 'نظام الحجز الفوري للمرضى', 'desc' => 'إمكانية حجز وتحديد المواعيد مباشرة عبر التطبيق.'],
            ['name' => 'إشعارات الواتساب التلقائية', 'desc' => 'إرسال تأكيد وتذكير بالمواعيد عبر الواتساب.'],
            ['name' => 'مكالمات الفيديو الطبية', 'desc' => 'إجراء استشارات طبية عن بُعد بالصوت والصورة.'],
            ['name' => 'بوابة الدفع الإلكتروني (Paymob)', 'desc' => 'تحصيل قيمة الكشف مقدماً عبر البطاقات والفيزا.'],
            ['name' => 'نظام المحادثة المباشرة (Chat)', 'desc' => 'شات مباشر بين مريض العيادة وطاقم السكرتارية أو الطبيب.'],
            ['name' => 'تطبيقات الأجهزة الذكية المخصصة', 'desc' => 'تطبيق آيفون وأندرويد باسم وشعار العيادة (White-label).'],
            ['name' => 'الفيديوهات التعريفية القصيرة', 'desc' => 'عرض استوريات وفيديوهات تعريفية بالعيادة والخدمات.'],
            ['name' => 'إدارة الفروع المتعددة', 'desc' => 'ربط ومتابعة أكثر من فرع للعيادة في مكان واحد.'],
        ];

        $feat = fake()->randomElement($features);

        return [
            'name' => $feat['name'],
            'key' => fake()->unique()->slug(2),
            'description' => $feat['desc'],
            'price' => fake()->randomElement([150.00, 300.00, 500.00, 1000.00]),
            'price_type' => fake()->randomElement(['monthly', 'one_time']),
            'is_active' => true,
        ];
    }
}
