<?php

namespace Database\Seeders;

use App\Models\Specialty;
use Illuminate\Database\Seeder;

class SpecialtyTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $specialties = [
            [
                'name' => 'طب الأطفال (Pediatrics)',
                'description' => 'عناية طبية شاملة للرضع والأطفال والمراهقين.',
                'is_active' => true,
            ],
            [
                'name' => 'أمراض القلب (Cardiology)',
                'description' => 'تشخيص وعلاج أمراض القلب والأوعية الدموية.',
                'is_active' => true,
            ],
            [
                'name' => 'الأمراض الجلدية (Dermatology)',
                'description' => 'علاج مشاكل الجلد والشعر والأظافر للأطفال والبالغين.',
                'is_active' => true,
            ],
            [
                'name' => 'طب الأسنان (Dentistry)',
                'description' => 'عناية كاملة بصحة الفم والأسنان وتجميل الأسنان.',
                'is_active' => true,
            ],
            [
                'name' => 'طب العظام (Orthopedics)',
                'description' => 'علاج الجهاز العضلي الهيكلي والكسور والمفاصل.',
                'is_active' => true,
            ],
            [
                'name' => 'طب العيون (Ophthalmology)',
                'description' => 'فحص النظر وعلاج أمراض العيون وجراحاتها.',
                'is_active' => true,
            ],
            [
                'name' => 'النساء والتوليد (Obstetrics & Gynecology)',
                'description' => 'متابعة الحمل والولادة وعلاج أمراض النساء والتوليد.',
                'is_active' => true,
            ],
            [
                'name' => 'الطب النفسي (Psychiatry)',
                'description' => 'علاج الاضطرابات النفسية والسلوكية والدعم النفسي.',
                'is_active' => true,
            ],
        ];

        foreach ($specialties as $specialty) {
            Specialty::updateOrCreate(
                ['name' => $specialty['name']],
                [
                    'description' => $specialty['description'],
                    'is_active' => $specialty['is_active'],
                ]
            );
        }
    }
}
