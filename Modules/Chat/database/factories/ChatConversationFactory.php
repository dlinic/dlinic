<?php

namespace Modules\Chat\Database\Factories;

use Modules\Chat\Models\ChatConversation;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChatConversationFactory extends Factory
{
    protected $model = \Modules\Chat\Models\ChatConversation::class;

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
