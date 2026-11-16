<?php

namespace Modules\Clinic\Database\Seeders;

use Modules\Clinic\Models\Specialty;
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
                'slug' => 'pediatrics',
                'description' => 'عناية طبية شاملة للرضع والأطفال والمراهقين.',
                'is_active' => true,
            ],
            [
                'name' => 'أمراض القلب (Cardiology)',
                'slug' => 'cardiology',
                'description' => 'تشخيص وعلاج أمراض القلب والأوعية الدموية.',
                'is_active' => true,
            ],
            [
                'name' => 'الأمراض الجلدية (Dermatology)',
                'slug' => 'dermatology',
                'description' => 'علاج مشاكل الجلد والشعر والأظافر للأطفال والبالغين.',
                'is_active' => true,
            ],
            [
                'name' => 'طب الأسنان (Dentistry)',
                'slug' => 'dentistry',
                'description' => 'عناية كاملة بصحة الفم والأسنان وتجميل الأسنان.',
                'is_active' => true,
            ],
            [
                'name' => 'طب العظام (Orthopedics)',
                'slug' => 'orthopedics',
                'description' => 'علاج الجهاز العضلي الهيكلي والكسور والمفاصل.',
                'is_active' => true,
            ],
            [
                'name' => 'طب العيون (Ophthalmology)',
                'slug' => 'ophthalmology',
                'description' => 'فحص النظر وعلاج أمراض العيون وجراحاتها.',
                'is_active' => true,
            ],
            [
                'name' => 'النساء والتوليد (Obstetrics & Gynecology)',
                'slug' => 'gynecology',
                'description' => 'متابعة الحمل والولادة وعلاج أمراض النساء والتوليد.',
                'is_active' => true,
            ],
            [
                'name' => 'الطب النفسي (Psychiatry)',
                'slug' => 'psychiatry',
                'description' => 'علاج الاضطرابات النفسية والسلوكية والدعم النفسي.',
                'is_active' => true,
            ],
        ];

        foreach ($specialties as $specialty) {
            Specialty::updateOrCreate(
                ['slug' => $specialty['slug']],
                [
                    'name' => $specialty['name'],
                    'description' => $specialty['description'],
                    'is_active' => $specialty['is_active'],
                ]
            );
        }
    }
}
