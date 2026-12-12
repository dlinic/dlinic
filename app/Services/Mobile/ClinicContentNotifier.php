<?php

namespace App\Services\Mobile;

use App\Models\Patient;
use App\Support\TableCheck;
use Modules\Notification\Models\MobilePatientNotification;

/**
 * Tells a clinic's patients that the doctor posted a new video or story.
 *
 * Called after every successful upload, whichever path it came through (the app's API or
 * the web form), so patients are told once per upload. A video opens on the videos page,
 * a story opens the stories viewer on the home screen.
 */
class ClinicContentNotifier
{
    public function videoPosted(int $clinicId, mixed $uploadResult): void
    {
        $videoId = $this->idFrom($uploadResult);

        $this->notify(
            $clinicId,
            ['فيديو جديد من العيادة', 'New video from the clinic'],
            ['تم نشر فيديو جديد، شاهده الآن.', 'A new video was posted. Watch it now.'],
            'clinic_video',
            'play_circle',
            route('mobile.videos', array_filter(['clinic_id' => $clinicId, 'video' => $videoId])),
            $videoId,
        );
    }

    public function storyPosted(int $clinicId, mixed $uploadResult = null): void
    {
        $this->notify(
            $clinicId,
            ['حالة جديدة من العيادة', 'New story from the clinic'],
            ['نشر الطبيب حالة جديدة، شاهدها الآن.', 'The doctor posted a new story. Watch it now.'],
            'story',
            'amp_stories',
            route('mobile.home', ['clinic_id' => $clinicId, 'stories' => 1]),
            $this->idFrom($uploadResult),
        );
    }

    /** reference_id lets the notification go away when the video or story is deleted. */
    private function notify(int $clinicId, array $title, array $message, string $referenceType, string $icon, string $actionUrl, ?int $referenceId = null): void
    {
        if (! TableCheck::exists('mobile_patient_notifications')) {
            return;
        }

        Patient::query()->where('clinic_id', $clinicId)->pluck('id')->each(function ($patientId) use ($clinicId, $title, $message, $referenceType, $icon, $actionUrl, $referenceId) {
            MobilePatientNotification::create([
                'clinic_id' => $clinicId, 'patient_id' => $patientId, 'type' => 'clinic_content',
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'title' => $title[0], 'title_en' => $title[1],
                'message' => $message[0], 'message_en' => $message[1],
                'action_url' => $actionUrl,
                'action_label' => 'مشاهدة', 'action_label_en' => 'Watch', 'icon' => $icon, 'color' => 'primary',
            ]);
        });
    }

    private function idFrom(mixed $uploadResult): ?int
    {
        $data = is_array($uploadResult) ? ($uploadResult['data'] ?? null) : null;
        $id = is_object($data) ? ($data->id ?? null) : (is_array($data) ? ($data['id'] ?? null) : null);

        return is_numeric($id) ? (int) $id : null;
    }
}
