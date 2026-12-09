<?php

declare(strict_types=1);

namespace App\Notifications\Staff;

use App\Models\Patient;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewPatientJoinedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public \Modules\Patient\Models\Patient|\App\Models\Patient $patient,
        public string $source = 'registration' // 'registration' or 'qr_scan'
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $sourceLabel = $this->source === 'qr_scan'
            ? __('مسح كود العيادة (QR)')
            : __('التسجيل المباشر بالتطبيق');

        $message = $this->source === 'qr_scan'
            ? __('قام المريض :patient_name بمسح كود العيادة والانضمام لسجل المرضى.', ['patient_name' => $this->patient->name])
            : __('تم تسجيل مريض جديد بالعيادة: :patient_name.', ['patient_name' => $this->patient->name]);

        $actionUrl = route('mobile.doctor-admin.patients', ['search' => $this->patient->phone]);

        return [
            'type' => 'new_patient_joined',
            'title' => __('انضمام مريض جديد للعيادة'),
            'message' => $message,
            'patient_id' => $this->patient->id,
            'patient_name' => $this->patient->name,
            'patient_phone' => $this->patient->phone,
            'clinic_id' => $this->patient->clinic_id,
            'source' => $this->source,
            'source_label' => $sourceLabel,
            'action_url' => $actionUrl,
            'action_label' => __('عرض سجل المرضى'),
            'icon' => 'person_add',
            'color' => 'success',
            'created_at' => now()->toIso8601String(),
        ];
    }
}
