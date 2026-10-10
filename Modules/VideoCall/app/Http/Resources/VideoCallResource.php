<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VideoCallResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        $callDateStr = $this->call_date
            ? (is_string($this->call_date) ? $this->call_date : $this->call_date->format('Y-m-d'))
            : null;

        $deadlineRemainingMinutes = null;
        if ($this->payment_deadline_at) {
            $deadline = Carbon::parse($this->payment_deadline_at);
            $deadlineRemainingMinutes = max(0, (int) Carbon::now()->diffInMinutes($deadline, false));
        }

        $statusMeta = $this->resolveCallStatusMeta($this->call_status);

        return [
            'id'                        => $this->id,
            'appointment_id'            => $this->appointment_id,
            'clinic_id'                 => $this->clinic_id,
            'clinic_staff_id'           => $this->clinic_staff_id,
            'doctor_name'               => $this->doctor?->name,
            'doctor_avatar'             => $this->doctor?->avatar_url ?? null,
            'patient_id'                => $this->patient_id,
            'patient_name'              => $this->patient_name ?? $this->patient?->name,
            'patient_phone'             => $this->patient_phone ?? $this->patient?->phone,
            'booked_by_type'            => $this->booked_by_type,
            'booked_by_id'              => $this->booked_by_id,
            'call_date'                 => $callDateStr,
            'start_time'                => $this->start_time,
            'end_time'                  => $this->end_time,
            'time_display'              => $this->start_time ? date('h:i A', strtotime($this->start_time)) : null,
            'room_id'                   => $this->room_id,
            'call_url' => $this->room_id
                ? url('/mobile/telehealth/video-call/room/' . rawurlencode((string) $this->room_id))
                : null,
            'status'                    => $this->status,
            'call_status'               => $this->call_status,
            'call_status_label'         => $statusMeta['label'],
            'call_status_badge'         => $statusMeta['badge'],
            'payment_status'            => $this->payment_status,
            'payment_reference'         => $this->payment_reference,
            'paid_amount'               => (float) $this->paid_amount,
            'payment_deadline_at'       => $this->payment_deadline_at?->format('Y-m-d H:i:s'),
            'payment_deadline_remaining_minutes' => $deadlineRemainingMinutes,
            'refund_status'             => $this->refund_status,
            'rejection_reason'          => $this->rejection_reason,
            'cancellation_reason'       => $this->cancellation_reason,
            'rescheduled_to_date'       => $this->rescheduled_to_date,
            'rescheduled_to_start_time' => $this->rescheduled_to_start_time,
            'rescheduled_to_end_time'   => $this->rescheduled_to_end_time,
            'rescheduled_by'            => $this->rescheduled_by,
            'started_at'                => $this->started_at?->format('Y-m-d H:i:s'),
            'ended_at'                  => $this->ended_at?->format('Y-m-d H:i:s'),
            'created_at'                => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at'                => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function resolveCallStatusMeta(?string $callStatus): array
    {
        return match ($callStatus) {
            'pending_approval' => [
                'label' => 'قيد الموافقة',
                'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
            ],
            'pending_payment'  => [
                'label' => 'بانتظار السداد',
                'badge' => 'bg-orange-50 text-orange-700 border-orange-200',
            ],
            'confirmed'        => [
                'label' => 'مؤكد ومفعل',
                'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            ],
            'rejected'         => [
                'label' => 'مرفوض',
                'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
            ],
            'rescheduled'      => [
                'label' => 'موعد بديل مقترح',
                'badge' => 'bg-sky-50 text-sky-700 border-sky-200',
            ],
            'cancelled'        => [
                'label' => 'ملغي',
                'badge' => 'bg-gray-100 text-gray-700 border-gray-300',
            ],
            'completed'        => [
                'label' => 'مكتمل',
                'badge' => 'bg-blue-50 text-blue-700 border-blue-200',
            ],
            default            => [
                'label' => $callStatus ?? 'غير محدد',
                'badge' => 'bg-gray-50 text-gray-700 border-gray-200',
            ],
        };
    }
}
