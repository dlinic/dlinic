<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicVideoSettingResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'clinic_id'            => $this->clinic_id,
            'booking_mode'         => $this->booking_mode,
            'booking_mode_label'   => $this->booking_mode === 'auto_confirm' ? __('تأكيد تلقائي بعد الدفع') : __('تتطلب موافقة العيادة أولاً'),
            'consultation_fee'     => (float) $this->consultation_fee,
            'duration_minutes'     => (int) $this->duration_minutes,
            'payment_window_hours' => (int) $this->payment_window_hours,
            'change_window_days' => (int) ($this->change_window_days ?? 1),
            'on_time_up' => (string) ($this->on_time_up ?? 'continue'),
            'extension_minutes' => (int) ($this->extension_minutes ?? 10),
            'is_enabled'           => (bool) $this->is_enabled,
        ];
    }
}
