<?php

declare(strict_types=1);

namespace App\Notifications\Staff;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Modules\Patient\Models\QaQuestion;

class NewQaQuestionNotification extends Notification
{
    use Queueable;

    public function __construct(public QaQuestion $question) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $locale = method_exists($notifiable, 'preferredLocale') ? $notifiable->preferredLocale() : 'ar';

        return [
            'type' => 'qa_new_question',
            'title' => __('سؤال جديد من مريض', [], $locale),
            'message' => Str::limit((string) $this->question->question, 120),
            'question_id' => $this->question->id,
            'clinic_id' => $this->question->clinic_id,
            'action_url' => route('mobile.doctor-admin.qa-management'),
            'action_label' => __('الرد على السؤال', [], $locale),
            'icon' => 'help',
            'color' => 'primary',
            'created_at' => now()->toIso8601String(),
        ];
    }
}
