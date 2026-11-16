<?php

namespace Modules\Clinic\Database\Factories;

use Modules\Clinic\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

class PackageFactory extends Factory
{
    protected $model = \Modules\Clinic\Models\Package::class;

    public function definition(): array
    {
        $packages = [
            ['name' => 'الباقة الأساسية (عيادة واحدة)', 'desc' => 'مناسبة للعيادات الفردية الصغيرة، تشمل حجز المواعيد وشات المرضى.'],
            ['name' => 'الباقة الاحترافية (نمو العيادة)', 'desc' => 'تشمل تطبيقات الآيفون والأندرويد وبوابة الدفع وتذكير الواتساب.'],
            ['name' => 'الباقة الشاملة (المراكز الطبية)', 'desc' => 'للمراكز الطبية والمجمعات ذات الفروع المتعددة والطاقم الطبي الكبيرة.'],
        ];

        $pkg = fake()->randomElement($packages);

        return [
            'name' => $pkg['name'] . ' ' . fake()->unique()->numberBetween(1, 100),
            'description' => $pkg['desc'],
            'price' => fake()->randomElement([499.00, 999.00, 1999.00]),
            'billing_cycle' => fake()->randomElement(['monthly', 'yearly']),
            'is_active' => true,
        ];
    }
}
