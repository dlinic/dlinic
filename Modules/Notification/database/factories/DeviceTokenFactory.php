<?php

namespace Modules\Notification\Database\Factories;

use Modules\Notification\Models\DeviceToken;
use Modules\Patient\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeviceTokenFactory extends Factory
{
    protected $model = \Modules\Notification\Models\DeviceToken::class;

    public function definition(): array
    {
        return [
            'tokenable_type' => \App\Models\Patient::class,
            'tokenable_id' => Patient::factory(),
            'token' => fake()->unique()->sha256(),
            'platform' => fake()->randomElement(['android', 'ios']),
        ];
    }
}
