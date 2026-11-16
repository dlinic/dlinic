<?php

namespace Modules\Clinic\Database\Factories;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClinicFeatureFactory extends Factory
{
    protected $model = \Modules\Clinic\Models\ClinicFeature::class;

    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'feature_id' => Feature::factory(),
            'is_enabled' => true,
            'price' => fake()->randomFloat(2, 50, 500),
            'enabled_at' => now(),
            'disabled_at' => null,
        ];
    }
}
