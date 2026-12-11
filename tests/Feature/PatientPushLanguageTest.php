<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Appointment\Models\Appointment;
use Modules\Notification\Services\PushNotificationService;
use Tests\TestCase;

/**
 * An English-speaking patient gets English pushes, even when the admin's
 * template for that push is written only in Arabic.
 */
class PatientPushLanguageTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    public array $titles = [];

    private function englishPatientPushService(): PushNotificationService
    {
        $test = $this;

        return new class($test) extends PushNotificationService
        {
            public function __construct(private PatientPushLanguageTest $test) {}

            protected function patientLocale(?int $patientId): string
            {
                return 'en';
            }

            public function getPatientTokens(int|array $patientIds): array
            {
                return ['patient-token'];
            }

            public function send(array $tokens, string $title, string $body, array $data = []): bool
            {
                $this->test->titles[] = $title.' | '.$body;

                return true;
            }
        };
    }

    public function test_queue_progress_push_is_english_for_an_english_patient(): void
    {
        $clinic = Clinic::factory()->create(['name_en' => 'Hope Clinic']);
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $appointment = (new Appointment())->forceFill(['id' => 91, 'clinic_id' => $clinic->id, 'patient_id' => $patient->id]);
        $appointment->setRelation('clinic', $clinic);

        // The built-in Arabic template exists (it is seeded on first use).
        \Modules\Notification\Models\PushNotificationTemplate::seedDefaultTemplates(true);

        $this->englishPatientPushService()->notifyQueueTurnProgress($appointment, 7, 2);

        $this->assertCount(1, $this->titles);
        $this->assertDoesNotMatchRegularExpression('/\p{Arabic}/u', $this->titles[0]);
        $this->assertStringContainsString('7', $this->titles[0]);
    }
}
