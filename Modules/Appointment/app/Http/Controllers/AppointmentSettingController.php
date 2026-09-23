<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Models\ClinicStaff;
use Modules\Appointment\Http\Requests\UpdateAppointmentSettingRequest;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentSettingController extends Controller
{
    use ResolvesActingClinicContext;

    /**
     * استخراج clinic_id من المستخدم الحالي.
     */
    protected function resolveClinicId(Request $request): ?int
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        if ($user instanceof ClinicStaff) {
            return (int) $user->clinic_id;
        }

        return $this->resolveActingClinicId($request, $user);
    }

    /**
     * جلب إعدادات الحجز الحالية للعيادة.
     *
     * GET /api/v1/appointment-settings
     */
    public function show(Request $request): JsonResponse
    {
        $clinicId = $this->resolveClinicId($request);
        if (!$clinicId) {
            return response()->json([
                'success' => false,
                'message' => 'تعذر تحديد معرف العيادة.',
            ], 403);
        }

        $setting = ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();
        $isTimeSlotEnabled = $setting ? (bool) $setting->is_time_slot_enabled : true;
        $bookingWindowDays = $setting ? $setting->booking_window_days : 7;

        return response()->json([
            'success' => true,
            'data'    => [
                'clinic_id'            => $clinicId,
                'is_time_slot_enabled' => $isTimeSlotEnabled,
                'booking_mode'         => $isTimeSlotEnabled ? 'time_slots' : 'capacity',
                'booking_window_days'  => $bookingWindowDays,
            ],
        ]);
    }

    /**
     * تحديث إعدادات الحجز للعيادة (سويتش نظام المواعيد / السعة / نافذة الحجز المسبق).
     *
     * POST /api/v1/appointment-settings
     * PUT  /api/v1/appointment-settings
     */
    public function update(UpdateAppointmentSettingRequest $request): JsonResponse
    {
        $clinicId = $this->resolveClinicId($request);
        if (!$clinicId) {
            return response()->json([
                'success' => false,
                'message' => 'تعذر تحديد معرف العيادة.',
            ], 403);
        }

        $payload = [];
        if ($request->has('is_time_slot_enabled')) {
            $payload['is_time_slot_enabled'] = (bool) $request->validated('is_time_slot_enabled');
        }
        if ($request->has('booking_window_days')) {
            $val = $request->validated('booking_window_days');
            $payload['booking_window_days'] = $val !== null ? (int) $val : null;
        }

        $setting = ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $clinicId],
            $payload
        );

        return response()->json([
            'success' => true,
            'message' => 'تم حفظ إعدادات الحجز بنجاح.',
            'data'    => [
                'clinic_id'            => $clinicId,
                'is_time_slot_enabled' => (bool) $setting->is_time_slot_enabled,
                'booking_mode'         => $setting->is_time_slot_enabled ? 'time_slots' : 'capacity',
                'booking_window_days'  => $setting->booking_window_days,
            ],
        ]);
    }
}
