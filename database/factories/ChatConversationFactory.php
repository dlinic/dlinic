<?php

namespace Database\Factories;

use App\Models\ChatConversation;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChatConversationFactory extends Factory
{
    protected $model = ChatConversation::class;

    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'patient_id' => Patient::factory(),
            'clinic_staff_id' => ClinicStaff::factory(),
            'last_message_at' => now(),
        ];
    }
}
