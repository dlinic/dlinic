<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicVideo;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClinicVideoFactory extends Factory
{
    protected $model = ClinicVideo::class;

    public function definition(): array
    {
        $descriptions = [
            'جولة تعريفيّة داخل العيادة وأحدث الأجهزة الطبية المستخدمة.',
            'نصائح صحية سريعة من الطبيب المعالج للوقاية العائلية.',
            'كيفية التحضير للفحص والاستشارة قبل زيارة العيادة.',
            'نبذة عن الخدمات والعروض الجديدة المتاحة هذا الشهر.',
        ];

        return [
            'clinic_id' => Clinic::factory(),
            'branch_id' => Branch::factory(),
            'video_path' => 'videos/intro_' . fake()->numberBetween(1, 10) . '.mp4',
            'description' => fake()->randomElement($descriptions),
            'duration_seconds' => fake()->numberBetween(20, 59),
            'uploaded_at' => now(),
            'expires_at' => now()->addDays(7),
        ];
    }
}
