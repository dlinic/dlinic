<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\Clinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ActivityLogFactory extends Factory
{
    protected $model = ActivityLog::class;

    public function definition(): array
    {
        return [
            'causer_type' => User::class,
            'causer_id' => User::factory(),
            'clinic_id' => Clinic::factory(),
            'action' => fake()->randomElement(['created', 'updated', 'deleted']),
            'subject_type' => Clinic::class,
            'subject_id' => Clinic::factory(),
            'old_values' => null,
            'new_values' => ['status' => 'active'],
        ];
    }
}
