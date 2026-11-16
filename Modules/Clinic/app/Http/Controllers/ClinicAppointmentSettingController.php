<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Appointment\Enums\DepositType;
use Modules\Clinic\Http\Requests\UpdateClinicAppointmentSettingRequest;

class ClinicAppointmentSettingController extends Controller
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
     * تجهيز بيانات إعدادات المواعيد مع استبعاد preparation_instructions تماماً.
     */
    protected function formatSetting(ClinicAppointmentSetting $setting): array
    {
        $depositType = $setting->deposit_type instanceof DepositType
            ? $setting->deposit_type
            : DepositType::tryFromOrDefault(is_string($setting->deposit_type) ? $setting->deposit_type : null);

        return [
            'id'                        => $setting->id,
            'clinic_id'                 => (int) $setting->clinic_id,
            'is_time_slot_enabled'      => (bool) $setting->is_time_slot_enabled,
            'booking_window_days'       => (int) $setting->booking_window_days,
            'requires_approval'         => (bool) $setting->requires_approval,
            'auto_confirm_booking'      => ! (bool) $setting->requires_approval,
            'payment_timeout_hours'     => (int) $setting->payment_timeout_hours,
            'followup_window_days'      => (int) $setting->followup_window_days,
            'followup_fee'              => (float) $setting->followup_fee,
            'deposit_type'              => $depositType->value,
            'deposit_type_label'        => $depositType->label(),
            'deposit_amount'            => (float) ($setting->deposit_amount ?? 0.00),
            'cancellation_refund_days'  => (int) ($setting->cancellation_refund_days ?? 0),
            'cancellation_refund_hours' => (int) ($setting->cancellation_refund_hours ?? 0),
            'created_at'                => $setting->created_at?->toISOString(),
            'updated_at'                => $setting->updated_at?->toISOString(),
        ];
    }

    /**
     * 1. جلب إعدادات المواعيد للعيادة (كل الحقول ما عدا preparation_instructions).
     *
     * GET /api/v1/clinic/appointment-settings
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

        $setting = ClinicAppointmentSetting::firstOrCreate(
            ['clinic_id' => $clinic->id],
            [
                'is_time_slot_enabled'      => true,
                'booking_window_days'       => 7,
                'requires_approval'         => false,
                'payment_timeout_hours'     => 10,
                'followup_window_days'      => 14,
                'followup_fee'              => 0.00,
                'deposit_type'              => DepositType::NONE,
                'deposit_amount'            => 0.00,
                'cancellation_refund_days'  => 0,
                'cancellation_refund_hours' => 0,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'تم استرجاع إعدادات المواعيد للعيادة بنجاح.',
            'data'    => $this->formatSetting($setting),
        ]);
    }

    /**
     * 2. تعديل وتحديث إعدادات المواعيد للعيادة.
     *
     * PUT/POST /api/v1/clinic/appointment-settings
     * Headers:
     *   X-Clinic-ID: {clinic_id}
     *   Accept: application/json
     */
    public function update(UpdateClinicAppointmentSettingRequest $request): JsonResponse
    {
        $clinic = $this->resolveClinic($request);

        if (!$clinic) {
            return response()->json([
                'success' => false,
                'message' => 'العيادة المطلوبة غير موجودة أو تعذر تحديدها.',
            ], 404);
        }

        $setting = ClinicAppointmentSetting::firstOrCreate(
            ['clinic_id' => $clinic->id],
            [
                'is_time_slot_enabled'      => true,
                'booking_window_days'       => 7,
                'requires_approval'         => false,
                'payment_timeout_hours'     => 10,
                'followup_window_days'      => 14,
                'followup_fee'              => 0.00,
                'deposit_type'              => DepositType::NONE,
                'deposit_amount'            => 0.00,
                'cancellation_refund_days'  => 0,
                'cancellation_refund_hours' => 0,
            ]
        );

        $validated = $request->validated();

        if (array_key_exists('auto_confirm_booking', $validated) && !array_key_exists('requires_approval', $validated)) {
            $validated['requires_approval'] = ! (bool) $validated['auto_confirm_booking'];
        }
        unset($validated['auto_confirm_booking']);

        if (isset($validated['deposit_type']) && is_string($validated['deposit_type'])) {
            $validated['deposit_type'] = DepositType::tryFromOrDefault($validated['deposit_type']);
        }

        // ضمان استبعاد أي حقول غير مسموح بتعديلها يدوياً
        unset($validated['id'], $validated['clinic_id'], $validated['preparation_instructions']);

        $setting->update($validated);
        $setting->refresh();

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث إعدادات المواعيد للعيادة بنجاح.',
            'data'    => $this->formatSetting($setting),
        ]);
    }
}
