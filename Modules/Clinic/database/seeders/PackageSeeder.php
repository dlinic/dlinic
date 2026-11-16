<?php

namespace Modules\Clinic\Database\Seeders;

use Modules\Clinic\Models\Feature;
use Modules\Clinic\Models\Package;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            [
                'name' => 'الباقة الأساسية (عيادة واحدة)',
                'slug' => 'basic-monthly',
                'description' => 'مثالية للعيادات الفردية الصغير، تتضمن جدول المواعيد والتواصل المباشر مع المرضى.',
                'price' => 499.00,
                'billing_cycle' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'الباقة الاحترافية (نمو العيادة)',
                'slug' => 'pro-monthly',
                'description' => 'تتضمن تطبيقات الآيفون والأندرويد وبوابة الدفع الإلكتروني وتذكير الواتساب التلقائي.',
                'price' => 999.00,
                'billing_cycle' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'الباقة الشاملة (المراكز الطبية)',
                'slug' => 'enterprise-monthly',
                'description' => 'خصيصاً للمراكز والمجمعات الطبية متعددة الفروع والأطباء، مع دعم فني أولوية عالية.',
                'price' => 1999.00,
                'billing_cycle' => 'monthly',
                'is_active' => true,
            ],
        ];

        foreach ($packages as $pkg) {
            $package = Package::updateOrCreate(['slug' => $pkg['slug']], $pkg);

            // Attach features to package
            $features = Feature::all();
            if ($features->count() > 0) {
                $package->features()->sync($features->pluck('id'));
            }
        }
    }
}
