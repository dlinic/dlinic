<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VideoCallScheduleResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        $dayNames = [
            'saturday'  => 'السبت',
            'sunday'    => 'الأحد',
            'monday'    => 'الإثنين',
            'tuesday'   => 'الثلاثاء',
            'wednesday' => 'الأربعاء',
            'thursday'  => 'الخميس',
            'friday'    => 'الجمعة',
        ];

        return [
            'id'              => $this->id,
            'clinic_id'       => $this->clinic_id,
            'clinic_staff_id' => $this->clinic_staff_id,
            'day_of_week'     => $this->day_of_week,
            'day_name'        => __($dayNames[strtolower($this->day_of_week)] ?? $this->day_of_week),
            'start_time'      => $this->start_time,
            'end_time'        => $this->end_time,
            'slot_duration'   => (int) $this->slot_duration,
            'is_active'       => (bool) $this->is_active,
        ];
    }
}
