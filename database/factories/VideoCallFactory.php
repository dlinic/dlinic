<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\VideoCall;
use Illuminate\Database\Eloquent\Factories\Factory;

class VideoCallFactory extends Factory
{
    protected $model = VideoCall::class;

    public function definition(): array
    {
        return [
            'appointment_id' => Appointment::factory(),
            'room_id' => 'room_' . fake()->uuid(),
            'status' => 'scheduled',
            'started_at' => null,
            'ended_at' => null,
        ];
    }
}
