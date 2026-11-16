<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Modules\VideoCall\Models\ClinicVideoSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Http\Requests\UpdateClinicVideoSettingRequest;

class ClinicVideoSettingController extends Controller
{
    /**
     * استخراج كائن العيادة من الطلب الحالي عبر الهيدر أو الحساب أو الباراميتر.
     */
    protected function resolveClinic(Request $request): ?Clinic
    {
        $clinicId = $request->header('X-Clinic-ID')
            ?? $request->query('clinic_id')
            ?? $request->input('clinic_id');

        if ($clinicId) {
            return Clinic::find($clinicId);
        }

        $user = $request->user();
        if ($user && isset($user->clinic_id)) {
            return Clinic::find($user->clinic_id);
        }

        if (session('active_clinic_id')) {
            return Clinic::find(session('active_clinic_id'));
        }

        return Clinic::first();
    }

    /**
     * تجهيز بيانات إعدادات استشارات الفيديو بصيغة منظمة وسهلة الاستهلاك.
     */
    protected function formatSetting(ClinicVideoSetting $setting): array
    {
        $bookingModeLabel = $setting->booking_mode === 'auto_confirm'
            ? 'تأكيد فوري بعد الدفع'
            : 'تتطلب موافقة العيادة أولاً';

        return [
            'id'                   => $setting->id,
            'clinic_id'            => (int) $setting->clinic_id,
            'is_enabled'           => (bool) $setting->is_enabled,
            'booking_mode'         => (string) $setting->booking_mode,
            'booking_mode_label'   => $bookingModeLabel,
            'consultation_fee'     => (float) $setting->consultation_fee,
            'duration_minutes'     => (int) $setting->duration_minutes,
            'payment_window_hours' => (int) $setting->payment_window_hours,
            'created_at'           => $setting->created_at?->toISOString(),
            'updated_at'           => $setting->updated_at?->toISOString(),
        ];
    }

    /**
     * 1. جلب إعدادات استشارات الفيديو للعيادة.
     *
     * GET /api/v1/clinic/video-settings
     * Headers:
     *   X-Clinic-ID: {clinic_id}
     *   Accept: application/json
     */
    public function show(Request $request): JsonResponse
    {
        $clinic = $this->resolveClinic($request);

        if (!$clinic) {
            return response()->json([
                'success' => false,
                'message' => 'العيادة المطلوبة غير موجودة أو تعذر تحديدها.',
            ], 404);
        }

        $setting = ClinicVideoSetting::firstOrCreate(
            ['clinic_id' => $clinic->id],
            [
                'is_enabled'           => true,
                'booking_mode'         => 'require_approval',
                'consultation_fee'     => 300.00,
                'duration_minutes'     => 30,
                'payment_window_hours' => 3,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'تم جلب إعدادات استشارات الفيديو للعيادة بنجاح.',
            'data'    => $this->formatSetting($setting),
        ]);
    }

    /**
     * 2. تعديل وتحديث إعدادات استشارات الفيديو للعيادة.
     *
     * PUT/POST /api/v1/clinic/video-settings
     * Headers:
     *   X-Clinic-ID: {clinic_id}
     *   Accept: application/json
     *   Content-Type: application/json
     */
    public function update(UpdateClinicVideoSettingRequest $request): JsonResponse
    {
        $clinic = $this->resolveClinic($request);

        if (!$clinic) {
            return response()->json([
                'success' => false,
                'message' => 'العيادة المطلوبة غير موجودة أو تعذر تحديدها.',
            ], 404);
        }

        $setting = ClinicVideoSetting::firstOrCreate(
            ['clinic_id' => $clinic->id],
            [
                'is_enabled'           => true,
                'booking_mode'         => 'require_approval',
                'consultation_fee'     => 300.00,
                'duration_minutes'     => 30,
                'payment_window_hours' => 3,
            ]
        );

        $validated = $request->validated();
        $fieldsToUpdate = [];

        if (array_key_exists('is_enabled', $validated)) {
            $fieldsToUpdate['is_enabled'] = (bool) $validated['is_enabled'];
        }

        if (array_key_exists('booking_mode', $validated) && !empty($validated['booking_mode'])) {
            $fieldsToUpdate['booking_mode'] = (string) $validated['booking_mode'];
        }

        if (array_key_exists('consultation_fee', $validated)) {
            $fieldsToUpdate['consultation_fee'] = (float) $validated['consultation_fee'];
        }

        if (array_key_exists('duration_minutes', $validated)) {
            $fieldsToUpdate['duration_minutes'] = (int) $validated['duration_minutes'];
        }

        if (array_key_exists('payment_window_hours', $validated)) {
            $fieldsToUpdate['payment_window_hours'] = (int) $validated['payment_window_hours'];
        }

        if (!empty($fieldsToUpdate)) {
            $setting->update($fieldsToUpdate);
            $setting->refresh();
        }

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث إعدادات استشارات الفيديو بنجاح.',
            'data'    => $this->formatSetting($setting),
        ]);
    }
}
