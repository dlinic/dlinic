<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use Modules\Clinic\Models\Branch;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Modules\Appointment\Http\Requests\UpdateAppointmentSettingRequest;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Modules\Appointment\Enums\DepositType;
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
        $isTimeSlotEnabled       = $setting ? (bool) $setting->is_time_slot_enabled : true;
        $bookingWindowDays       = $setting ? $setting->booking_window_days : 7;
        $requiresApproval        = $setting ? (bool) $setting->requires_approval : false;
        $paymentTimeoutHours     = $setting ? (int) ($setting->payment_timeout_hours ?? 10) : 10;
        $followupWindowDays      = $setting ? (int) ($setting->followup_window_days ?? 14) : 14;
        $followupFee             = $setting ? (float) ($setting->followup_fee ?? 0.00) : 0.00;
        $depositType             = $setting ? ($setting->deposit_type instanceof DepositType ? $setting->deposit_type->value : (string) ($setting->deposit_type ?? 'none')) : 'none';
        $depositAmount           = $setting ? (float) ($setting->deposit_amount ?? 0.00) : 0.00;
        $cancellationRefundDays  = $setting ? (int) ($setting->cancellation_refund_days ?? 0) : 0;
        $cancellationRefundHours = $setting ? (int) ($setting->cancellation_refund_hours ?? 0) : 0;
        $preparationInstructions = $setting?->preparation_instructions ?? ClinicAppointmentSetting::defaultPreparationInstructions();

        return response()->json([
            'success' => true,
            'data'    => [
                'clinic_id'                 => $clinicId,
                'is_time_slot_enabled'      => $isTimeSlotEnabled,
                'booking_mode'              => $isTimeSlotEnabled ? 'time_slots' : 'capacity',
                'booking_window_days'       => $bookingWindowDays,
                'requires_approval'         => $requiresApproval,
                'payment_timeout_hours'     => $paymentTimeoutHours,
                'followup_window_days'      => $followupWindowDays,
                'followup_fee'              => $followupFee,
                'deposit_type'              => $depositType,
                'deposit_amount'            => $depositAmount,
                'cancellation_refund_days'  => $cancellationRefundDays,
                'cancellation_refund_hours' => $cancellationRefundHours,
                'preparation_instructions'  => $preparationInstructions,
            ],
        ]);
    }

    /**
     * تحديث إعدادات الحجز للعيادة (سويتش نظام المواعيد / السعة / نافذة الحجز المسبق / شرط الموافقة المسبقة / مهلة السداد / الاستشارات والعربون / إرشادات التحضير).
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
        if ($request->has('requires_approval')) {
            $payload['requires_approval'] = (bool) $request->validated('requires_approval');
        }
        if ($request->has('payment_timeout_hours')) {
            $payload['payment_timeout_hours'] = (int) $request->validated('payment_timeout_hours');
        }
        if ($request->has('followup_window_days')) {
            $payload['followup_window_days'] = (int) $request->validated('followup_window_days');
        }
        if ($request->has('followup_fee')) {
            $payload['followup_fee'] = (float) $request->validated('followup_fee');
        }
        if ($request->has('deposit_type')) {
            $payload['deposit_type'] = is_string($request->validated('deposit_type'))
                ? DepositType::tryFromOrDefault($request->validated('deposit_type'))
                : $request->validated('deposit_type');
        }
        if ($request->has('deposit_amount')) {
            $payload['deposit_amount'] = (float) $request->validated('deposit_amount');
        }
        if ($request->has('cancellation_refund_days')) {
            $payload['cancellation_refund_days'] = (int) $request->validated('cancellation_refund_days');
        }
        if ($request->has('cancellation_refund_hours')) {
            $payload['cancellation_refund_hours'] = (int) $request->validated('cancellation_refund_hours');
        }
        if ($request->has('preparation_instructions')) {
            $instructions = $request->input('preparation_instructions');
            if (is_string($instructions)) {
                $decoded = json_decode($instructions, true);
                $payload['preparation_instructions'] = (json_last_error() === JSON_ERROR_NONE) ? $decoded : $instructions;
            } else {
                $payload['preparation_instructions'] = $instructions;
            }
        }

        $setting = ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $clinicId],
            $payload
        );

        return response()->json([
            'success' => true,
            'message' => 'تم حفظ إعدادات الحجز بنجاح.',
            'data'    => [
                'clinic_id'                 => $clinicId,
                'is_time_slot_enabled'      => (bool) $setting->is_time_slot_enabled,
                'booking_mode'              => $setting->is_time_slot_enabled ? 'time_slots' : 'capacity',
                'booking_window_days'       => $setting->booking_window_days,
                'requires_approval'         => (bool) $setting->requires_approval,
                'payment_timeout_hours'     => (int) ($setting->payment_timeout_hours ?? 10),
                'followup_window_days'      => (int) ($setting->followup_window_days ?? 14),
                'followup_fee'              => (float) ($setting->followup_fee ?? 0.00),
                'deposit_type'              => $setting->deposit_type instanceof DepositType ? $setting->deposit_type->value : (string) ($setting->deposit_type ?? 'none'),
                'deposit_amount'            => (float) ($setting->deposit_amount ?? 0.00),
                'cancellation_refund_days'  => (int) ($setting->cancellation_refund_days ?? 0),
                'cancellation_refund_hours' => (int) ($setting->cancellation_refund_hours ?? 0),
                'preparation_instructions'  => $setting->preparation_instructions ?? ClinicAppointmentSetting::defaultPreparationInstructions(),
            ],
        ]);
    }

    /**
     * جلب إرشادات التحضير للكشف الخاصة بالعيادة للمريض المصادق.
     * يعتمد على توكن المريض و هيدر X-Clinic-ID لتحديد العيادة.
     *
     * GET /api/v1/patient/preparation-instructions
     * GET /api/v1/patient/appointment-settings/preparation-instructions
     * GET /api/v1/preparation-instructions
     */
    public function preparationInstructions(Request $request): JsonResponse
    {
        $clinic = null;

        // 2. من المستخدم المصادق (مريض أو موظف)
        if (!$clinic) {
            $user = $request->user();
            if ($user) {
                if ($user instanceof Patient) {
                    $user = $this->resolveActingPatient($request, $user);
                }
                $clinicId = $this->resolveActingClinicId($request, $user);
                if ($clinicId > 0) {
                    $clinic = Clinic::find($clinicId);
                }
            }
        }

        // 3. من البارامترات في الـ Request (?clinic_id=X أو هيدر X-Clinic-ID)
        if (!$clinic) {
            $paramClinicId = $request->input('clinic_id') ?? $request->header('X-Clinic-ID');
            if ($paramClinicId) {
                $clinic = Clinic::find((int) $paramClinicId);
            }
        }

        // 4. من معرف الفرع (?branch_id=X)
        if (!$clinic && $request->has('branch_id')) {
            $branch = Branch::find($request->input('branch_id'));
            if ($branch && $branch->clinic_id) {
                $clinic = Clinic::find($branch->clinic_id);
            }
        }

        if (!$clinic) {
            return response()->json([
                'success' => false,
                'message' => 'العيادة غير موجودة أو لم يتم تحديدها.',
            ], 404);
        }

        $setting = ClinicAppointmentSetting::where('clinic_id', $clinic->id)->first();
        $instructions = $setting?->preparation_instructions ?? ClinicAppointmentSetting::defaultPreparationInstructions();

        return response()->json([
            'success' => true,
            'clinic'  => [
                'id'          => $clinic->id,
                'name'        => $clinic->name,
                'slug'        => $clinic->slug,
                'doctor_name' => $clinic->doctor_name,
            ],
            'data'    => $instructions,
        ]);
    }
}
