<?php

namespace Modules\Clinic\Database\Factories;

use Modules\Clinic\Models\Specialty;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpecialtyFactory extends Factory
{
    protected $model = \Modules\Clinic\Models\Specialty::class;

    public function definition(): array
    {
        $specialties = [
            ['name' => 'طب الأطفال', 'desc' => 'عناية طبية شاملة للرضع والأطفال والمراهقين.'],
            ['name' => 'أمراض القلب', 'desc' => 'تشخيص وعلاج أمراض القلب والأوعية الدموية.'],
            ['name' => 'الأمراض الجلدية', 'desc' => 'علاج مشاكل الجلد والشعر والأظافر للأطفال والبالغين.'],
            ['name' => 'طب الأسنان', 'desc' => 'عناية كاملة بصحة الفم والأسنان وتجميل الأسنان.'],
            ['name' => 'طب العظام', 'desc' => 'علاج الجهاز العضلي الهيكلي والكسور والمفاصل.'],
            ['name' => 'طب العيون', 'desc' => 'فحص النظر وعلاج أمراض العيون وجراحاتها.'],
            ['name' => 'النساء والتوليد', 'desc' => 'متابعة الحمل والولادة وعلاج أمراض النساء والتوليد.'],
            ['name' => 'الطب النفسي', 'desc' => 'علاج الاضطرابات النفسية والسلوكية والدعم النفسي.'],
            ['name' => 'المسالك البولية', 'desc' => 'تشخيص وعلاج أمراض الجهاز البولي والتناسلي.'],
            ['name' => 'الأنف والأذن والحنجرة', 'desc' => 'علاج أمراض ومشاكل السمع والجيوب الأنفية والحنجرة.'],
        ];

        $spec = fake()->randomElement($specialties);

        return [
            'name' => $spec['name'] . ' (' . fake()->unique()->word() . ')',
            'description' => $spec['desc'],
            'is_active' => true,
        ];
    }
}
