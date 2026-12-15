<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Resources;

use Modules\Appointment\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statusMeta = $this->resolveStatusMeta($this->status);

        $dateStr = $this->appointment_date
            ? (is_string($this->appointment_date)
                ? $this->appointment_date
                : $this->appointment_date->format('Y-m-d'))
            : null;

        $preparationInstructions = $this->clinic?->appointmentSetting;
        $timezone = \App\Support\ClinicTime::zoneFor($this->clinic_id ? (int) $this->clinic_id : null);

        return [
            'id'               => $this->id,
            'clinic_id'        => $this->clinic_id,
            'branch_id'        => $this->branch_id,
            'patient_id'       => $this->patient_id,
            'clinic_staff_id'  => $this->clinic_staff_id,
            'booking_code'     => $this->booking_code,
            'patient_name'     => $this->patient?->name,
            'patient_phone'    => $this->patient?->phone,
            'doctor_name'      => $this->doctor && method_exists($this->doctor, 'localized') ? $this->doctor->localized('name') : $this->doctor?->name,
            'doctor_specialty' => $this->branch?->clinic?->specialty
                ? (method_exists($this->branch->clinic->specialty, 'localized') ? $this->branch->clinic->specialty->localized('name') : $this->branch->clinic->specialty->name)
                : '',
            'avatar'           => $this->doctor?->avatar_url ?? asset('images/default-doctor.svg'),
            'branch_name'      => $this->branch && method_exists($this->branch, 'localized') ? $this->branch->localized('name') : $this->branch?->name,
            'service'          => $this->service ? [
                'id'              => $this->service->id,
                'name'            => method_exists($this->service, 'localized') ? $this->service->localized('title') : $this->service->title,
                'price'           => $this->service->price,
                'price_formatted' => number_format((float) $this->service->price, 2) . ' ج.م',
            ] : null,
            'service_id'       => $this->service_id,
            'service_name'     => $this->service && method_exists($this->service, 'localized') ? $this->service->localized('title') : $this->service?->title,
            'service_price'    => $this->service?->price,
            'appointment_date' => $dateStr,
            'date'             => $dateStr,
            'start_time'       => $this->start_time,
            'end_time'         => $this->end_time,
            'time_display'     => $this->start_time ? date('h:i A', strtotime($this->start_time)) : null,
            // Times above are clinic wall-clock times; these say which zone that is.
            'clinic_timezone'  => $timezone,
            'starts_at'        => \App\Support\ClinicTime::iso($dateStr, $this->start_time, $timezone),
            'ends_at'          => \App\Support\ClinicTime::iso($dateStr, $this->end_time, $timezone),
            'status'           => $this->status,
            'status_key'       => $this->status,
            'badge_class'      => $statusMeta['badge'],
            'badge_icon'       => $statusMeta['icon'],
            'status_label'     => $statusMeta['label'],
            'notes'                    => $this->notes,
            'preparation_instructions' => $preparationInstructions
                ? ($preparationInstructions->localized('preparation_instructions') ?? \Modules\Appointment\Models\ClinicAppointmentSetting::defaultPreparationInstructions())
                : \Modules\Appointment\Models\ClinicAppointmentSetting::defaultPreparationInstructions(),
            'rejection_reason'         => $this->rejection_reason,
        ];
    }

    private function resolveStatusMeta(?string $status): array
    {
        return match ($status) {
            'confirmed'   => [
                'label' => __('مؤكد'),
                'badge' => 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20',
                'icon'  => 'check_circle',
            ],
            'pending'     => [
                'label' => __('قيد الانتظار'),
                'badge' => 'bg-amber-500/10 text-amber-600 border-amber-500/20',
                'icon'  => 'schedule',
            ],
            'completed'   => [
                'label' => __('مكتمل'),
                'badge' => 'bg-blue-500/10 text-blue-600 border-blue-500/20',
                'icon'  => 'task_alt',
            ],
            'rescheduled' => [
                'label' => __('تم تعديل الموعد'),
                'badge' => 'bg-sky-500/10 text-sky-600 border-sky-500/20',
                'icon'  => 'update',
            ],
            'cancelled'   => [
                'label' => __('ملغي'),
                'badge' => 'bg-rose-500/10 text-rose-600 border-rose-500/20',
                'icon'  => 'cancel',
            ],
            'rejected'    => [
                'label' => __('مرفوض'),
                'badge' => 'bg-red-500/10 text-red-600 border-red-500/20',
                'icon'  => 'block',
            ],
            'no_show'     => [
                'label' => __('لم يحضر'),
                'badge' => 'bg-gray-500/10 text-gray-600 border-gray-500/20',
                'icon'  => 'person_off',
            ],
            default       => [
                'label' => $status ?? __('غير محدد'),
                'badge' => 'bg-gray-500/10 text-gray-500 border-gray-500/20',
                'icon'  => 'help_outline',
            ],
        };
    }
}
