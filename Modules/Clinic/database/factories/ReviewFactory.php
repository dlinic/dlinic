<?php

namespace Modules\Clinic\Database\Factories;

use Modules\Appointment\Models\Appointment;
use App\Models\Clinic;
use Modules\Patient\Models\Patient;
use Modules\Clinic\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    protected $model = \Modules\Clinic\Models\Review::class;

    public function definition(): array
    {
        $arabicReviews = [
            'دكتور ممتاز جداً وخلق عالي وشرح التشخيص بدقة عالية.',
            'التعامل في الاستقبال راقي جداً والالتزام بالمواعيد ممتاز.',
            'عيادة نظيفة ومجهزة بأحدث الأجهزة الطبيّة، شكراً جزيلاً.',
            'تجربة ممتازة وتشخيص دقيق جداً والعيادة مريحة جداً.',
            'دكتور شاطر ومستمع جيد للمريض ويهتم بكافة التفاصيل.',
            'خدمة رائعة وسريعة والتطبيق سهل في حجز الموعد والتأكيد.',
        ];

        return [
            'appointment_id' => Appointment::factory(),
            'patient_id' => Patient::factory(),
            'clinic_id' => Clinic::factory(),
            'rating' => fake()->numberBetween(4, 5),
            'comment' => fake()->randomElement($arabicReviews),
        ];
    }
}
