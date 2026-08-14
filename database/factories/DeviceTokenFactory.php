<?php

namespace Database\Factories;

use App\Models\DeviceToken;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeviceTokenFactory extends Factory
{
    protected $model = DeviceToken::class;

    public function definition(): array
    {
        return [
            'tokenable_type' => Patient::class,
            'tokenable_id' => Patient::factory(),
            'token' => fake()->unique()->sha256(),
            'platform' => fake()->randomElement(['android', 'ios']),
        ];
    }
}
