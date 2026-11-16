<?php

namespace Modules\Clinic\Database\Factories;

use Modules\Clinic\Models\Branch;
use App\Models\Clinic;
use Illuminate\Database\Eloquent\Factories\Factory;

class BranchFactory extends Factory
{
    protected $model = \Modules\Clinic\Models\Branch::class;

    public function definition(): array
    {
        $branches = [
            ['name' => 'فرع مدينة نصر', 'address' => 'القاهرة - مدينة نصر - شارع الطيران بجوار مستشفى الجولف'],
            ['name' => 'فرع التجمع الخامس', 'address' => 'القاهرة الجديدة - التجمع الخامس - شارع التسعين الشمالي - مجمع الأطباء'],
            ['name' => 'فرع المهندسين', 'address' => 'الجيزة - المهندسين - شارع جامعة الدول العربية'],
            ['name' => 'فرع الدقي', 'address' => 'الجيزة - الدقي - شارع مصدق أمام البنك الأهلي'],
            ['name' => 'فرع المعادي', 'address' => 'القاهرة - المعادي - شارع النصر بجوار اللاسلكي'],
            ['name' => 'فرع الإسكندرية - سموحة', 'address' => 'الإسكندرية - سموحة - ميدان علي بن أبي طالب'],
            ['name' => 'فرع طنطا', 'address' => 'طنطا - شارع البحر بجوار المستشفى الفرنساوي'],
            ['name' => 'فرع المنصورة', 'address' => 'المنصورة - شارع المشاية السفلي أفق النيل'],
        ];

        $br = fake()->randomElement($branches);

        $egyptPhones = ['010', '011', '012', '015'];
        $phone = fake()->randomElement($egyptPhones) . fake()->numerify('#######');

        return [
            'clinic_id' => Clinic::factory(),
            'name' => $br['name'],
            'phone' => $phone,
            'address' => $br['address'],
            'google_maps_url' => 'https://maps.google.com/?q=' . fake()->latitude() . ',' . fake()->longitude(),
            'latitude' => 30.0444,
            'longitude' => 31.2357,
            'status' => 'active',
        ];
    }
}
