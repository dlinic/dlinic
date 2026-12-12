<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use App\Services\Mobile\StaleNotificationCleaner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Modules\ClinicVideo\Models\ClinicVideo;
use Modules\Notification\Models\MobilePatientNotification;
use Tests\TestCase;

/**
 * A notification that points at a deleted item only opens an empty page, so it goes too.
 */
class StaleNotificationCleanupTest extends TestCase
{
    use RefreshDatabase;

    private function notification(int $clinicId, int $patientId, string $type, ?int $referenceId, string $url = '/mobile/home'): MobilePatientNotification
    {
        return MobilePatientNotification::withoutGlobalScopes()->create([
            'clinic_id' => $clinicId,
            'patient_id' => $patientId,
            'type' => 'test',
            'reference_type' => $type,
            'reference_id' => $referenceId,
            'title' => 'إشعار',
            'message' => 'رسالة',
            'action_url' => $url,
        ]);
    }

    public function test_deleting_a_video_removes_its_notifications_only(): void
    {
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $video = ClinicVideo::factory()->create(['clinic_id' => $clinic->id]);
        $other = ClinicVideo::factory()->create(['clinic_id' => $clinic->id]);

        $gone = $this->notification($clinic->id, $patient->id, 'clinic_video', $video->id);
        $kept = $this->notification($clinic->id, $patient->id, 'clinic_video', $other->id);

        $video->delete();

        $this->assertNull(MobilePatientNotification::withoutGlobalScopes()->find($gone->id));
        $this->assertNotNull(MobilePatientNotification::withoutGlobalScopes()->find($kept->id));
    }

    public function test_prune_clears_old_notifications_of_deleted_items(): void
    {
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $video = ClinicVideo::factory()->create(['clinic_id' => $clinic->id]);

        $deletedPrescription = $this->notification($clinic->id, $patient->id, 'prescription', 987654);
        $liveVideo = $this->notification($clinic->id, $patient->id, 'clinic_video', $video->id);
        // Made before videos carried their id: the link names the video.
        $oldDeletedVideo = $this->notification($clinic->id, $patient->id, 'clinic_video', null, '/mobile/videos?clinic_id='.$clinic->id.'&video=987654');
        $oldLiveVideo = $this->notification($clinic->id, $patient->id, 'clinic_video', null, '/mobile/videos?clinic_id='.$clinic->id.'&video='.$video->id);
        // A story notification without an id, in a clinic with no story left.
        $oldStory = $this->notification($clinic->id, $patient->id, 'story', null);
        // Not about an item at all: never touched.
        $plain = $this->notification($clinic->id, $patient->id, 'general', null);

        app(StaleNotificationCleaner::class)->prune();

        $exists = fn ($n) => MobilePatientNotification::withoutGlobalScopes()->whereKey($n->id)->exists();
        $this->assertFalse($exists($deletedPrescription));
        $this->assertFalse($exists($oldDeletedVideo));
        $this->assertFalse($exists($oldStory));
        $this->assertTrue($exists($liveVideo));
        $this->assertTrue($exists($oldLiveVideo));
        $this->assertTrue($exists($plain));
    }

    public function test_doctor_question_notification_goes_with_the_question_of_its_own_clinic_only(): void
    {
        $make = fn (int $clinicId, int $questionId) => DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\Staff\\NewQaQuestionNotification',
            'notifiable_type' => 'App\\Models\\ClinicStaff',
            'notifiable_id' => 1,
            'data' => ['question_id' => $questionId, 'clinic_id' => $clinicId],
        ]);
        $mine = $make(4, 9);
        $otherClinic = $make(5, 9);

        app(StaleNotificationCleaner::class)->forItem('qa_question', 9, 4);

        $this->assertNull(DatabaseNotification::find($mine->id));
        $this->assertNotNull(DatabaseNotification::find($otherClinic->id));
    }
}
