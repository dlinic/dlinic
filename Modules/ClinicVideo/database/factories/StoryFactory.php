<?php

namespace Modules\ClinicVideo\Database\Factories;

use Modules\Clinic\Models\Branch;
use App\Models\Clinic;
use Modules\ClinicVideo\Models\Story;
use Illuminate\Database\Eloquent\Factories\Factory;

class StoryFactory extends Factory
{
    protected $model = \Modules\ClinicVideo\Models\Story::class;

    public function definition(): array
    {
        return [
            'clinic_id'        => Clinic::factory(),
            'branch_id'        => Branch::factory(),
            'title'            => fake()->sentence(4),
            'description'      => fake()->sentence(10),
            'video_path'       => 'stories/sample_' . fake()->numberBetween(1, 10) . '.mp4',
            'duration_seconds' => fake()->numberBetween(10, 59),
            'views_count'      => fake()->numberBetween(0, 50),
            'likes_count'      => fake()->numberBetween(0, 20),
            'uploaded_at'      => now(),
            'expires_at'       => now()->addHours(24),
        ];
    }
}
