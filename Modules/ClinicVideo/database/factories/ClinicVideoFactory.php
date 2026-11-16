<?php

namespace Modules\ClinicVideo\Database\Factories;

use Modules\Clinic\Models\Branch;
use App\Models\Clinic;
use Modules\ClinicVideo\Models\ClinicVideo;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClinicVideoFactory extends Factory
{
    protected $model = \Modules\ClinicVideo\Models\ClinicVideo::class;

    public function definition(): array
    {
        $titles = [
            'جولة في العيادة وأحدث التقنيات',
            'نصائح طبية مهمة لصحتك النفسية',
            'كيف تحافظ على صحتك اليومية؟',
            'إرشادات وقائية قبل بدء العلاج',
        ];

        $descriptions = [
            'جولة تعريفيّة داخل العيادة وأحدث الأجهزة الطبية المستخدمة.',
            'نصائح صحية سريعة من الطبيب المعالج للوقاية العائلية.',
            'كيفية التحضير للفحص والاستشارة قبل زيارة العيادة.',
            'نبذة عن الخدمات والعروض الجديدة المتاحة هذا الشهر.',
        ];

        return [
            'clinic_id'         => Clinic::factory(),
            'branch_id'         => Branch::factory(),
            'video_category_id' => null,
            'title'             => fake()->randomElement($titles),
            'video_path'        => 'videos/intro_' . fake()->numberBetween(1, 10) . '.mp4',
            'description'       => fake()->randomElement($descriptions),
            'hashtags'          => ['#صحة_نفسية', '#عيادة_الشفاء'],
            'duration_seconds'  => fake()->numberBetween(20, 59),
            'views_count'       => fake()->numberBetween(0, 100),
            'likes_count'       => fake()->numberBetween(0, 50),
            'saves_count'       => fake()->numberBetween(0, 20),
            'uploaded_at'       => now(),
            'expires_at'        => now()->addDays(7),
        ];
    }
}
