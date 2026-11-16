<?php

namespace Modules\VideoCall\Database\Factories;

use Modules\Appointment\Models\Appointment;
use Modules\VideoCall\Models\VideoCall;
use Illuminate\Database\Eloquent\Factories\Factory;

class VideoCallFactory extends Factory
{
    protected $model = \Modules\VideoCall\Models\VideoCall::class;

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
