<?php

declare(strict_types=1);

namespace Modules\Patient\Services;

use App\Models\ClinicStaff;
use App\Notifications\Staff\NewQaQuestionNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Modules\Notification\Models\MobilePatientNotification;
use Modules\Notification\Services\PushNotificationService;
use Modules\Patient\Models\QaQuestion;

/**
 * Notifications around patient questions: the clinic hears about a new question,
 * the patient hears when the doctor answers or declines it.
 */
class QaNotificationService
{
    public function notifyPatientAnswered(QaQuestion $question): void
    {
        $this->notifyPatient($question, 'qa_answered', 'تم الرد على استفسارك الطبي', 'رد الطبيب على سؤالك: :question', 'عرض الإجابة', 'medical_services', 'emerald');
    }

    public function notifyPatientRejected(QaQuestion $question): void
    {
        $this->notifyPatient($question, 'qa_rejected', 'اعتذر الطبيب عن الرد على سؤالك', 'اعتذر الطبيب عن الرد على سؤالك: :question', 'عرض السؤال', 'help', 'amber');
    }

    /**
     * Tell the question's doctor, and any staff member who handles patient questions, that a new one arrived.
     */
    public function notifyStaffOfNewQuestion(QaQuestion $question): void
    {
        try {
            $staff = ClinicStaff::where('clinic_id', $question->clinic_id)
                ->where('is_active', true)
                ->get()
                ->filter(fn (ClinicStaff $member) => $member->staff_type === 'doctor'
                    ? (! $question->doctor_id || (int) $member->id === (int) $question->doctor_id)
                    : $member->hasPermission('manage_chat'));

            if ($staff->isEmpty()) {
                return;
            }

            Notification::send($staff, new NewQaQuestionNotification($question));

            $push = app(PushNotificationService::class);
            foreach ($staff as $member) {
                $guard = new \App\Support\LocaleGuard($member->preferredLocale());
                $push->sendToUser($member, __('سؤال جديد من مريض'), Str::limit((string) $question->question, 90), [
                    'type' => 'qa_new_question',
                    'question_id' => (string) $question->id,
                    'action_url' => route('mobile.doctor-admin.qa-management'),
                ]);
                unset($guard);
            }
        } catch (\Throwable $e) {
            // The question is already saved; a failed notification must not undo that.
            Log::warning('Failed to notify staff of new QA question #'.$question->id.': '.$e->getMessage());
        }
    }

    private function notifyPatient(QaQuestion $question, string $type, string $title, string $message, string $label, string $icon, string $color): void
    {
        if (! $question->patient_id) {
            return;
        }

        try {
            $excerpt = Str::limit((string) $question->question, 60);
            $actionUrl = '/mobile/telehealth/qa?question_id='.$question->id;

            MobilePatientNotification::create([
                'clinic_id' => $question->clinic_id,
                'patient_id' => $question->patient_id,
                'type' => $type,
                'reference_type' => 'qa_question',
                'reference_id' => $question->id,
                'title' => __($title, [], 'ar'),
                'title_en' => __($title, [], 'en'),
                'message' => __($message, ['question' => $excerpt], 'ar'),
                'message_en' => __($message, ['question' => $excerpt], 'en'),
                'action_url' => $actionUrl,
                'action_label' => __($label, [], 'ar'),
                'action_label_en' => __($label, [], 'en'),
                'icon' => $icon,
                'color' => $color,
            ]);

            $patient = $question->patient;
            if ($patient) {
                $locale = in_array($patient->locale ?? null, ['ar', 'en'], true) ? $patient->locale : 'ar';
                app(PushNotificationService::class)->sendToUser($patient, __($title, [], $locale), __($message, ['question' => $excerpt], $locale), [
                    'type' => $type,
                    'question_id' => (string) $question->id,
                    'action_url' => $actionUrl,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to notify patient about QA question #'.$question->id.': '.$e->getMessage());
        }
    }
}
